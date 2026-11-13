<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\ComentarioPlano;
use App\Models\Crianca;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Painel inicial depois do login. Cada perfil vê um painel próprio, com
 * apenas o que precisa para o seu trabalho (minimização de dados).
 */
class HomeController extends Controller
{
    /** Dias sem nenhum registro no diário até a criança aparecer como "sem acompanhamento recente". */
    private const DIAS_SEM_REGISTRO = 14;

    public function __invoke(Request $request): View
    {
        $usuario = $request->user();

        return match ($usuario->perfilEnum()) {
            Perfil::Fonoaudiologo => $this->painelFonoaudiologo($usuario),
            // Os demais perfis ganham painel próprio nas próximas etapas.
            default => view('home', [
                'usuario' => $usuario,
                'ultimoConsentimento' => $usuario->consentimentos()->latest('aceito_em')->first(),
            ]),
        };
    }

    private function painelFonoaudiologo(User $usuario): View
    {
        $fono = $usuario->fonoaudiologo;
        $idsCriancas = Crianca::visiveisPara($usuario)->pluck('id');

        $criancas = Crianca::whereIn('id', $idsCriancas)
            ->with(['planos' => fn ($q) => $q->where('status', 'ativo')])
            ->withMax('evolucoes', 'data_registro')
            ->orderBy('nome')
            ->get();

        $limite = now()->subDays(self::DIAS_SEM_REGISTRO);

        // "Novo" = depois do acesso ANTERIOR ao atual. O último login_sucesso
        // é o de agora; o penúltimo marca a visita anterior. Vem da própria
        // trilha de auditoria, sem precisar de tabela de "lido/não lido".
        $acessoAnterior = AuditoriaLog::where('evento', 'login_sucesso')
            ->where('user_id', $usuario->id)
            ->orderByDesc('id')
            ->skip(1)
            ->value('created_at');

        $comentarios = ComentarioPlano::whereHas('plano', fn ($q) => $q->whereIn('crianca_id', $idsCriancas))
            ->where('fonoaudiologo_id', '!=', $fono?->id)
            ->with(['autor.usuario', 'plano.crianca'])
            ->latest('data_hora')
            ->limit(6)
            ->get()
            ->each(fn ($c) => $c->novo = $acessoAnterior === null || $c->data_hora->gt($acessoAnterior));

        return view('painel.fonoaudiologo', [
            'usuario' => $usuario,
            'criancas' => $criancas,
            'totais' => [
                'criancas' => $criancas->count(),
                'planosAtivos' => PlanoTerapeutico::where('fonoaudiologo_responsavel_id', $fono?->id)->where('status', 'ativo')->count(),
                'sessoes30' => RegistroEvolucao::whereIn('crianca_id', $idsCriancas)->where('origem', RegistroEvolucao::ORIGEM_SESSAO)->where('data_registro', '>=', now()->subDays(30))->count(),
                'praticasCasa30' => RegistroEvolucao::whereIn('crianca_id', $idsCriancas)->where('origem', RegistroEvolucao::ORIGEM_CASA)->where('data_registro', '>=', now()->subDays(30))->count(),
            ],
            // Precisam de atenção: plano ativo sem registro recente, ou sem plano ativo.
            'semRegistro' => $criancas->filter(fn ($c) => $c->planos->isNotEmpty()
                && ($c->evolucoes_max_data_registro === null || $limite->gt($c->evolucoes_max_data_registro))),
            'semPlano' => $criancas->filter(fn ($c) => $c->planos->isEmpty()),
            'diasSemRegistro' => self::DIAS_SEM_REGISTRO,
            // Últimos registros no diário dos casos que ele acompanha (dele e dos colegas/famílias).
            'ultimasEvolucoes' => RegistroEvolucao::whereIn('crianca_id', $idsCriancas)
                ->with(['crianca', 'relator'])
                ->latest('data_registro')->latest('id')
                ->limit(6)
                ->get(),
            'comentarios' => $comentarios,
            'comentariosNovos' => $comentarios->where('novo', true)->count(),
        ]);
    }
}
