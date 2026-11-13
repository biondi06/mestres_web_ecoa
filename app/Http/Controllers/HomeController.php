<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\AuditoriaLog;
use App\Models\ComentarioPlano;
use App\Models\ConviteAcesso;
use App\Models\Crianca;
use App\Models\PlanoTerapeutico;
use App\Models\RegistroEvolucao;
use App\Models\User;
use App\Support\IndicadoresClinicos;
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

        // Sem consentimento ativo, nenhum painel com dado clínico é montado
        // (mesma regra do middleware consent_active, requisito 4.6): a pessoa
        // vê a home simples, que explica como conceder o consentimento.
        $temConsentimento = $usuario->consentimentos()->whereNull('revogado_em')->exists();

        return match (true) {
            ! $temConsentimento => $this->homeSemConsentimento($usuario),
            $usuario->temPerfil(Perfil::Fonoaudiologo) => $this->painelFonoaudiologo($usuario),
            $usuario->temPerfil(Perfil::CoordenadorClinico) => $this->painelCoordenador($usuario),
            $usuario->temPerfil(Perfil::AdministradorTi) => $this->painelAdministrador($usuario),
            $usuario->temPerfil(Perfil::ResponsavelLegal) => $this->painelResponsavel($usuario),
            default => $this->homeSemConsentimento($usuario), // conta sem perfil válido
        };
    }

    private function homeSemConsentimento(User $usuario): View
    {
        return view('home', [
            'usuario' => $usuario,
            'ultimoConsentimento' => $usuario->consentimentos()->latest('aceito_em')->first(),
        ]);
    }

    /** Coordenação: visão da clínica inteira, só leitura e só contagens. */
    private function painelCoordenador(User $usuario): View
    {
        $porCrianca = IndicadoresClinicos::evolucaoPorCrianca(30);
        $limite = now()->subDays(IndicadoresClinicos::DIAS_ACOMPANHAMENTO);

        return view('painel.coordenador', [
            'usuario' => $usuario,
            'totais' => IndicadoresClinicos::totais(30),
            'semanas' => IndicadoresClinicos::atividadeSemanal(null, 8),
            'carga' => IndicadoresClinicos::cargaPorFonoaudiologo(30),
            // Crianças com plano ativo e sem registro recente: onde a coordenação deve olhar.
            'semAcompanhamento' => $porCrianca->filter(fn ($l) => $l['plano'] && ($l['ultimoRegistro'] === null || $l['ultimoRegistro']->lt($limite))),
            'ultimasEvolucoes' => RegistroEvolucao::with(['crianca', 'relator'])->latest('data_registro')->latest('id')->limit(6)->get(),
            'diasAcompanhamento' => IndicadoresClinicos::DIAS_ACOMPANHAMENTO,
        ]);
    }

    /** Administração: só dados de ACESSO; nenhum número ou nome clínico. */
    private function painelAdministrador(User $usuario): View
    {
        $profissionais = array_map(fn (Perfil $p) => $p->value, Perfil::profissionais());

        return view('painel.administrador', [
            'usuario' => $usuario,
            'porPerfil' => User::query()->selectRaw('perfil, count(*) as total')->groupBy('perfil')->pluck('total', 'perfil'),
            'desativadas' => User::onlyTrashed()->count(),
            'semDoisFatores' => User::whereIn('perfil', $profissionais)->whereNull('two_factor_confirmed_at')->orderBy('name')->get(),
            'convitesPendentes' => ConviteAcesso::whereNull('usado_em')->whereNull('revogado_em')->where('expira_em', '>', now())->count(),
            'falhas24h' => AuditoriaLog::whereIn('evento', ['login_falha', '2fa_falha'])->where('created_at', '>=', now()->subDay())->count(),
            // Só eventos de segurança e de contas (os clínicos ficam fora deste painel).
            'eventos' => AuditoriaLog::whereIn('evento', ['login_falha', '2fa_falha', 'convite_criado', 'convite_usado', 'usuario_perfil_alterado', 'usuario_desativado', 'usuario_reativado', '2fa_reiniciado_admin'])
                ->latest('id')->limit(8)->get(),
        ]);
    }

    /**
     * Responsável legal: pensado para o celular. Para cada criança, os
     * exercícios do plano ativo (com vídeo) e o registro rápido do dia.
     */
    private function painelResponsavel(User $usuario): View
    {
        $inicioSemana = now()->startOfWeek()->toDateString();

        $criancas = Crianca::visiveisPara($usuario)
            ->with(['planos' => fn ($q) => $q->where('status', 'ativo')->with('atribuicoes.exercicio.videos', 'fonoaudiologoResponsavel.usuario')])
            ->withCount(['evolucoes as praticas_semana' => fn ($q) => $q->where('origem', RegistroEvolucao::ORIGEM_CASA)->where('data_registro', '>=', $inicioSemana)])
            ->orderBy('nome')
            ->get()
            ->each(function (Crianca $c) use ($usuario) {
                // Já registrou a prática de hoje? (evita registro duplicado sem querer)
                $c->registrouHoje = $c->evolucoes()->where('relator_id', $usuario->id)->whereDate('data_registro', today())->exists();
            });

        return view('painel.responsavel', ['usuario' => $usuario, 'criancas' => $criancas]);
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
