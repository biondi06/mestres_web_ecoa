<?php

namespace App\Http\Controllers;

use App\Enums\Perfil;
use App\Models\AdministradorTi;
use App\Models\AuditoriaLog;
use App\Models\CoordenadorClinico;
use App\Models\Fonoaudiologo;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Contas de usuário — exclusivo do Administrador de TI (UserPolicy).
 *
 * Mostra só dados de ACESSO (nome, e-mail, perfil, 2FA, situação, último
 * acesso). Nenhum dado clínico: o administrador não vê crianças, planos nem
 * evoluções de ninguém (LGPD, arts. 11 e 14).
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $filtros = [
            'perfil' => (string) $request->query('perfil', ''),
            'situacao' => (string) $request->query('situacao', 'ativas'),
            'busca' => trim((string) $request->query('busca', '')),
        ];

        $usuarios = User::query()
            ->when($filtros['situacao'] === 'desativadas', fn ($q) => $q->onlyTrashed())
            ->when($filtros['situacao'] === 'todas', fn ($q) => $q->withTrashed())
            ->when(Perfil::tryFrom($filtros['perfil']), fn ($q, $perfil) => $q->where('perfil', $perfil->value))
            ->when($filtros['busca'] !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$filtros['busca']}%")
                ->orWhere('email', 'like', "%{$filtros['busca']}%")))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        // Último acesso de cada conta, a partir da trilha de auditoria.
        $ultimosAcessos = AuditoriaLog::where('evento', 'login_sucesso')
            ->whereIn('user_id', $usuarios->pluck('id'))
            ->groupBy('user_id')
            ->selectRaw('user_id, max(created_at) as ultimo')
            ->pluck('ultimo', 'user_id');

        return view('usuario.index', [
            'usuarios' => $usuarios,
            'filtros' => $filtros,
            'ultimosAcessos' => $ultimosAcessos,
            'perfisProfissionais' => Perfil::profissionais(),
        ]);
    }

    /** Troca de perfil entre perfis profissionais (ver UserPolicy::alterarPerfil). */
    public function alterarPerfil(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('alterarPerfil', $usuario);

        $dados = $request->validate([
            'perfil' => ['required', Rule::enum(Perfil::class)->only(Perfil::profissionais())],
            // Quem passa a ser fonoaudiólogo precisa do registro no CRFa.
            'registro_profissional' => [
                Rule::requiredIf(fn () => $request->input('perfil') === Perfil::Fonoaudiologo->value && ! $usuario->fonoaudiologo),
                'nullable', 'string', 'max:30',
            ],
        ], [
            'perfil.enum' => 'Escolha um perfil profissional da lista.',
            'registro_profissional.required' => 'Para o perfil de fonoaudiólogo, informe o registro no CRFa.',
        ]);

        $novo = Perfil::from($dados['perfil']);
        if ($usuario->perfilEnum() === $novo) {
            return back()->with('notificacao', ['tipo' => 'info', 'mensagem' => "{$usuario->name} já tem esse perfil."]);
        }

        DB::transaction(function () use ($usuario, $novo, $dados, $request) {
            // forceFill: o perfil nunca é preenchido por atribuição em massa.
            $usuario->forceFill(['perfil' => $novo->value])->save();

            // Cada perfil tem sua tabela de dados próprios; cria se faltar.
            match ($novo) {
                Perfil::Fonoaudiologo => Fonoaudiologo::firstOrCreate(['usuario_id' => $usuario->id], ['registro_profissional' => $dados['registro_profissional']]),
                Perfil::CoordenadorClinico => CoordenadorClinico::firstOrCreate(['usuario_id' => $usuario->id]),
                Perfil::AdministradorTi => AdministradorTi::firstOrCreate(['usuario_id' => $usuario->id]),
                default => null,
            };

            AuditoriaLog::registrar('usuario_perfil_alterado', [
                'user_id' => $request->user()->id,
                'email' => $usuario->email,
                'detalhes' => ['perfil' => $novo->value],
            ]);
        });

        return back()->with('status', "Perfil de {$usuario->name} alterado para {$novo->rotulo()}. Os acessos mudam no próximo clique dessa pessoa.");
    }

    /**
     * Desativa a conta (exclusão lógica): a pessoa não entra mais, as sessões
     * abertas são encerradas na hora, e o histórico clínico que ela registrou
     * continua íntegro (nada é apagado).
     */
    public function desativar(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('desativar', $usuario);

        DB::transaction(function () use ($usuario, $request) {
            DB::table('sessions')->where('user_id', $usuario->id)->delete();
            $usuario->delete();

            AuditoriaLog::registrar('usuario_desativado', [
                'user_id' => $request->user()->id,
                'email' => $usuario->email,
            ]);
        });

        return back()->with('status', "Conta de {$usuario->name} desativada. Ela não consegue mais entrar.");
    }

    public function reativar(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('reativar', $usuario);

        $usuario->restore();
        AuditoriaLog::registrar('usuario_reativado', [
            'user_id' => $request->user()->id,
            'email' => $usuario->email,
        ]);

        return back()->with('status', "Conta de {$usuario->name} reativada.");
    }

    /**
     * Zera o 2FA de quem perdeu o celular E os códigos de recuperação.
     * No próximo login, perfis profissionais são obrigados a ativar de novo.
     */
    public function reiniciarDoisFatores(Request $request, User $usuario): RedirectResponse
    {
        Gate::authorize('reiniciarDoisFatores', $usuario);

        $usuario->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        DB::table('sessions')->where('user_id', $usuario->id)->delete();

        AuditoriaLog::registrar('2fa_reiniciado_admin', [
            'user_id' => $request->user()->id,
            'email' => $usuario->email,
        ]);

        return back()->with('status', "Verificação em duas etapas de {$usuario->name} reiniciada. No próximo login, ela ativa de novo.");
    }
}
