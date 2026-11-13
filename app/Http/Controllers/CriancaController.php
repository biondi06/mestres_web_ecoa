<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\ConviteAcesso;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\ResponsavelLegal;
use App\Models\User;
use App\Support\EnvioDeConvite;
use App\Support\IndicadoresClinicos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Módulo Criança: lista, cadastro, ficha e vínculo de colegas ao caso.
 *
 * A lista e a ficha usam Crianca::visiveisPara (via CriancaPolicy), então cada
 * perfil só enxerga as crianças que pode ver, mesmo digitando o id na URL.
 */
class CriancaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Crianca::class);

        $busca = trim((string) $request->query('busca'));
        // Filtro de apresentação: só reduz a lista que o perfil já pode ver
        // (visiveisPara continua sendo a única regra de visibilidade).
        $situacao = in_array($request->query('situacao'), ['com_plano', 'sem_plano'], true)
            ? $request->query('situacao')
            : '';

        $criancas = Crianca::visiveisPara($request->user())
            ->with(['planos' => fn ($q) => $q->where('status', 'ativo')])
            ->withMax('evolucoes', 'data_registro')
            ->when($busca !== '', fn ($q) => $q->where('nome', 'like', "%{$busca}%"))
            ->when($situacao === 'com_plano', fn ($q) => $q->whereHas('planos', fn ($p) => $p->where('status', 'ativo')))
            ->when($situacao === 'sem_plano', fn ($q) => $q->whereDoesntHave('planos', fn ($p) => $p->where('status', 'ativo')))
            ->orderBy('nome')
            ->paginate(15)
            ->withQueryString();

        return view('crianca.index', compact('criancas', 'busca', 'situacao'));
    }

    public function create(): View
    {
        Gate::authorize('create', Crianca::class);

        return view('crianca.create');
    }

    /**
     * Cadastra a criança e garante o responsável legal:
     * - e-mail de um responsável já conhecido: reaproveita (irmãos);
     * - e-mail de uma conta de responsável sem cadastro: liga direto;
     * - e-mail novo: cria o responsável SEM conta e envia um convite;
     * - e-mail de uma conta profissional: recusa (um perfil por pessoa).
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Crianca::class);

        $dados = $request->validate($this->regrasDaCrianca() + [
            'responsavel_nome' => ['required', 'string', 'max:120'],
            'responsavel_email' => ['required', 'email', 'max:255'],
            // Telefone brasileiro com DDD: 10 (fixo) ou 11 (celular) dígitos,
            // com ou sem formatação. A máscara do formulário ajuda a digitar,
            // mas quem garante o formato é esta regra.
            'responsavel_contato' => ['required', 'string', 'max:30', 'regex:/^\D*(?:\d\D*){10,11}$/'],
        ], $this->mensagens());

        $fonoaudiologo = $request->user()->fonoaudiologo;
        $email = Str::lower(trim($dados['responsavel_email']));

        $resultado = DB::transaction(function () use ($dados, $email, $fonoaudiologo, $request) {
            [$responsavel, $precisaConvite] = $this->localizarOuCriarResponsavel($dados, $email);

            $crianca = Crianca::create([
                'nome' => $dados['nome'],
                'data_nascimento' => $dados['data_nascimento'],
                'responsavel_legal_id' => $responsavel->id,
            ]);

            // Quem cadastra conduz o caso: vira o fonoaudiólogo responsável.
            $crianca->fonoaudiologos()->attach($fonoaudiologo->id, ['papel' => 'responsavel']);

            AuditoriaLog::registrar('crianca_cadastrada', [
                'user_id' => $request->user()->id,
                'detalhes' => ['crianca_id' => $crianca->id],
            ]);

            return [$crianca, $precisaConvite ? $this->emitirConvite($email, $request->user()) : null];
        });

        [$crianca, $convite] = $resultado;

        $redirect = redirect()->route('criancas.show', $crianca)
            ->with('status', 'Criança cadastrada. Você é o fonoaudiólogo responsável pelo caso.');

        if ($convite === null) {
            return $redirect;
        }

        [$conviteModel, $token] = $convite;

        if (EnvioDeConvite::enviar($conviteModel, $token, $request->user()->name)) {
            return $redirect->with('status', "Criança cadastrada. Enviamos um convite para {$email} criar a conta de responsável.");
        }

        return $redirect
            ->with('convite_link', route('register', ['convite' => $token]))
            ->with('convite_email', $email);
    }

    public function show(Request $request, Crianca $crianca): View
    {
        Gate::authorize('view', $crianca);

        $crianca->load([
            'responsavel',
            'fonoaudiologos.usuario',
            'planos' => fn ($q) => $q->with('fonoaudiologoResponsavel.usuario')->latest('data_criacao')->latest('id'),
        ]);

        // Diário de evolução: histórico completo da criança, do mais recente.
        // O "fragment" faz a paginação voltar para a aba Evolução.
        $evolucoes = $crianca->evolucoes()
            ->with(['relator', 'plano', 'exerciciosRealizados.exercicio'])
            ->latest('data_registro')
            ->latest('id')
            ->paginate(10, ['*'], 'pagina')
            ->fragment('aba-evolucao');

        // A ficha trabalha sempre sobre o PLANO ATUAL (o ativo; se não houver,
        // o mais recente). Assim plano, exercícios e evolução ficam em abas da
        // mesma página, sem voltar para listas separadas.
        $usuario = $request->user();
        $planoAtual = $crianca->planos->firstWhere('status', 'ativo') ?? $crianca->planos->first();

        if ($planoAtual) {
            $planoAtual->load(['atribuicoes.exercicio.videos', 'metasAcompanhadas']);
        }

        return view('crianca.show', [
            'crianca' => $crianca,
            'evolucoes' => $evolucoes,
            'papel' => $crianca->papelDoFonoaudiologo($usuario),
            'planoAtual' => $planoAtual,
            'outrosPlanos' => $crianca->planos->reject(fn ($p) => $p->is($planoAtual)),
            // Discussão interna: só para quem a Policy permite (o responsável legal não).
            'comentarios' => $planoAtual && $usuario->can('verComentarios', $planoAtual)
                ? $planoAtual->comentarios()->with('autor.usuario')->orderBy('data_hora')->get()
                : null,
            'disponiveis' => $planoAtual && $usuario->can('atribuirExercicio', $planoAtual)
                ? Exercicio::whereNotIn('id', $planoAtual->atribuicoes->pluck('exercicio_id'))->orderBy('fonema')->orderBy('nome')->get()
                : collect(),
            'ultimaEvolucao' => $crianca->evolucoes()->latest('data_registro')->latest('id')->first(),
            // Relatório simples: sessões e práticas em casa por semana (só contagens).
            'semanas' => IndicadoresClinicos::atividadeSemanal($crianca, 8),
        ]);
    }

    public function edit(Crianca $crianca): View
    {
        Gate::authorize('update', $crianca);

        return view('crianca.edit', compact('crianca'));
    }

    public function update(Request $request, Crianca $crianca): RedirectResponse
    {
        Gate::authorize('update', $crianca);

        $crianca->update($request->validate($this->regrasDaCrianca(), $this->mensagens()));

        AuditoriaLog::registrar('crianca_atualizada', [
            'user_id' => $request->user()->id,
            'detalhes' => ['crianca_id' => $crianca->id],
        ]);

        return redirect()->route('criancas.show', $crianca)->with('status', 'Dados da criança atualizados.');
    }

    /** Plano colaborativo: o responsável pelo caso adiciona um colega pelo e-mail. */
    public function vincularColega(Request $request, Crianca $crianca): RedirectResponse
    {
        Gate::authorize('vincularColega', $crianca);

        $dados = $request->validate(['email' => ['required', 'email']], [
            'email.required' => 'Informe o e-mail do colega.',
        ]);

        $colega = User::where('email', Str::lower(trim($dados['email'])))
            ->where('perfil', Perfil::Fonoaudiologo->value)
            ->first()?->fonoaudiologo;

        if ($colega === null) {
            throw ValidationException::withMessages(['email' => 'Não há fonoaudiólogo com conta ativa neste e-mail.']);
        }

        if ($crianca->fonoaudiologos()->whereKey($colega->id)->exists()) {
            throw ValidationException::withMessages(['email' => 'Este fonoaudiólogo já acompanha o caso.']);
        }

        $crianca->fonoaudiologos()->attach($colega->id, ['papel' => 'colaborador']);

        AuditoriaLog::registrar('vinculo_fonoaudiologo', [
            'user_id' => $request->user()->id,
            'detalhes' => ['crianca_id' => $crianca->id],
        ]);

        return back()->with('status', "{$colega->usuario->name} agora colabora neste caso.");
    }

    /** Remove um colaborador. O responsável pelo caso não pode ser removido por aqui. */
    public function desvincularColega(Request $request, Crianca $crianca, int $fonoaudiologo): RedirectResponse
    {
        Gate::authorize('vincularColega', $crianca);

        $removidos = $crianca->fonoaudiologos()
            ->wherePivot('papel', 'colaborador')
            ->detach($fonoaudiologo);

        abort_if($removidos === 0, 404);

        return back()->with('status', 'Colaborador removido do caso.');
    }

    // ------------------------------------------------------------------

    /** @return array<string, array<int, mixed>> */
    private function regrasDaCrianca(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            // Acompanhamento infantil: nascimento nos últimos 18 anos e não no futuro.
            'data_nascimento' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYears(18)->toDateString()],
        ];
    }

    /** @return array<string, string> */
    private function mensagens(): array
    {
        return [
            'nome.required' => 'Informe o nome da criança.',
            'data_nascimento.required' => 'Informe a data de nascimento.',
            'data_nascimento.before_or_equal' => 'A data de nascimento não pode estar no futuro.',
            'data_nascimento.after' => 'O Ecoa acompanha crianças e adolescentes de até 18 anos.',
            'responsavel_nome.required' => 'Informe o nome do responsável legal.',
            'responsavel_email.required' => 'Informe o e-mail do responsável legal.',
            'responsavel_email.email' => 'Informe um e-mail válido.',
            'responsavel_contato.required' => 'Informe um telefone de contato do responsável.',
            'responsavel_contato.regex' => 'Informe o telefone com DDD, por exemplo (11) 90000-0000.',
        ];
    }

    /** @return array{0: ResponsavelLegal, 1: bool} [responsável, precisa de convite?] */
    private function localizarOuCriarResponsavel(array $dados, string $email): array
    {
        // Mesmo responsável de outra criança (irmãos): reaproveita o cadastro.
        $existente = ResponsavelLegal::where('email', $email)->first();
        if ($existente) {
            return [$existente, $existente->usuario_id === null && ! $this->temConvitePendente($email)];
        }

        $conta = User::where('email', $email)->first();

        // Um perfil por pessoa: a conta profissional não vira responsável legal.
        if ($conta && ! $conta->temPerfil(Perfil::ResponsavelLegal)) {
            throw ValidationException::withMessages([
                'responsavel_email' => 'Este e-mail pertence a uma conta profissional. Use o e-mail pessoal do responsável.',
            ]);
        }

        $responsavel = ResponsavelLegal::create([
            'usuario_id' => $conta?->id,
            'nome' => $dados['responsavel_nome'],
            'contato' => $dados['responsavel_contato'],
            'email' => $email,
        ]);

        return [$responsavel, $conta === null];
    }

    private function temConvitePendente(string $email): bool
    {
        return ConviteAcesso::where('email', $email)
            ->where('perfil', Perfil::ResponsavelLegal->value)
            ->whereNull('usado_em')
            ->whereNull('revogado_em')
            ->where('expira_em', '>', now())
            ->exists();
    }

    /** @return array{0: ConviteAcesso, 1: string} */
    private function emitirConvite(string $email, User $fonoaudiologo): array
    {
        $par = ConviteAcesso::emitir(
            $email,
            Perfil::ResponsavelLegal,
            $fonoaudiologo,
            (int) config('ecoa.convite_validade_horas', 72),
        );

        AuditoriaLog::registrar('convite_criado', [
            'user_id' => $fonoaudiologo->id,
            'detalhes' => ['perfil' => Perfil::ResponsavelLegal->value],
        ]);

        return $par;
    }
}
