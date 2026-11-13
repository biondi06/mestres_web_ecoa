<?php

namespace App\Support;

use App\Models\AuditoriaLog;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Textos das notificações do fluxo de autenticação, num lugar só.
 *
 * Regras (docs/notificacoes-de-autenticacao.md):
 * - nunca dizer se um e-mail existe no sistema (login e recuperação de senha
 *   têm resposta única, OWASP Authentication Cheat Sheet);
 * - nada de dado sensível ou detalhe técnico do erro;
 * - português cordial e direto, sem jargão; saudação sem marcar gênero.
 */
class MensagensDeAcesso
{
    /** Resposta ÚNICA da recuperação de senha, exista a conta ou não. */
    public const RECUPERACAO_ENVIADA = 'Se o e-mail estiver cadastrado, você vai receber as instruções para criar uma nova senha em alguns minutos. Confira também a caixa de spam.';

    /** Resposta ÚNICA do login recusado, exista o e-mail ou não (resources/lang/en/auth.php). */
    public const LOGIN_INVALIDO = 'E-mail ou senha incorretos.';

    public const LOGOUT = 'Você saiu da sua conta. Até a próxima!';

    public const SESSAO_EXPIRADA = 'Sua sessão foi encerrada por inatividade, para proteger seus dados. Entre de novo para continuar.';

    public const PAGINA_EXPIRADA = 'Esta página ficou aberta por muito tempo e expirou por segurança. Tente de novo.';

    /** Perfis que são obrigados a ter o 2FA (mesma lista do EnsureTwoFactorIsEnabled). */
    private const PERFIS_COM_2FA_OBRIGATORIO = ['fonoaudiologo', 'coordenador_clinico', 'administrador_ti'];

    public static function primeiroNome(User $usuario): string
    {
        return (string) Str::of($usuario->name)->trim()->before(' ');
    }

    /**
     * É o primeiro acesso? Conta os logins bem-sucedidos da trilha de
     * auditoria (o evento do login atual já foi gravado quando isto roda).
     */
    public static function ehPrimeiroAcesso(User $usuario): bool
    {
        return AuditoriaLog::where('evento', 'login_sucesso')->where('user_id', $usuario->id)->count() <= 1;
    }

    public static function precisaAtivar2fa(User $usuario): bool
    {
        return in_array($usuario->perfil, self::PERFIS_COM_2FA_OBRIGATORIO, true)
            && is_null($usuario->two_factor_confirmed_at);
    }

    /**
     * Notificação de quem acabou de entrar (login, login com 2FA ou cadastro).
     *
     * @return array{tipo: string, titulo: string, mensagem: string}
     */
    public static function aoEntrar(User $usuario, bool $primeiroAcesso): array
    {
        $nome = self::primeiroNome($usuario);

        if ($primeiroAcesso) {
            return [
                'tipo' => 'sucesso',
                'titulo' => "Boas-vindas ao Ecoa, {$nome}!",
                'mensagem' => match (true) {
                    self::precisaAtivar2fa($usuario) => 'Este é o seu primeiro acesso. O próximo passo é ativar a verificação em duas etapas: leva 2 minutos e protege os dados das crianças.',
                    $usuario->perfil === 'responsavel_legal' => 'Aqui você encontra os exercícios para praticar em casa. Dica: ative a verificação em duas etapas em "Segurança" para proteger a sua conta.',
                    default => 'Este é o seu primeiro acesso. Seu menu já mostra o que o seu perfil pode fazer.',
                },
            ];
        }

        if (self::precisaAtivar2fa($usuario)) {
            return [
                'tipo' => 'aviso',
                'titulo' => "Olá de novo, {$nome}!",
                'mensagem' => 'Antes de continuar, ative a verificação em duas etapas. Ela é obrigatória para o seu perfil.',
            ];
        }

        return [
            'tipo' => 'sucesso',
            'titulo' => "Olá de novo, {$nome}!",
            'mensagem' => 'Que bom ter você por aqui.',
        ];
    }

    /** "Tente de novo em 45 segundos" / "em 2 minutos". */
    public static function tempoParaTentarDeNovo(int $segundos): string
    {
        $segundos = max(1, $segundos);
        if ($segundos < 60) {
            return $segundos === 1 ? '1 segundo' : "{$segundos} segundos";
        }
        $minutos = (int) ceil($segundos / 60);

        return $minutos === 1 ? '1 minuto' : "{$minutos} minutos";
    }

    /** Bloqueio por excesso de tentativas (mesmo texto para e-mail existente ou não). */
    public static function bloqueio(int $segundos, string $contexto = 'login'): string
    {
        $tempo = self::tempoParaTentarDeNovo($segundos);

        return match ($contexto) {
            'login' => "Muitas tentativas de entrar em seguida. Por segurança, novas tentativas estão pausadas. Tente de novo em {$tempo}.",
            'codigo' => "Muitas tentativas com o código. Por segurança, aguarde {$tempo} para tentar de novo.",
            default => "Muitas tentativas em seguida. Aguarde {$tempo} e tente de novo.",
        };
    }
}
