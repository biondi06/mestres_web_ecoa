<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * Avisa "sua sessão expirou" quem caiu no login porque a sessão acabou por
 * inatividade, sem avisar quem simplesmente ainda não tinha entrado.
 *
 * Como saber a diferença: ao entrar, o navegador recebe um cookie de
 * marcação, sem nenhum dado (valor "1", HttpOnly, SameSite=Lax e
 * criptografado pelo Laravel como os demais). A sessão expira pelo tempo de
 * inatividade (SESSION_LIFETIME), mas o cookie dura mais. Visitante sem
 * sessão e COM o cookie = sessão expirada. O logout apaga o cookie, para
 * quem saiu de propósito não ver o aviso.
 */
class SessaoExpirada
{
    public const COOKIE = 'ecoa_tinha_sessao';

    private const DURACAO_MINUTOS = 60 * 24 * 30;

    public static function marcar(): void
    {
        Cookie::queue(Cookie::make(self::COOKIE, '1', self::DURACAO_MINUTOS, null, null, null, true, false, 'lax'));
    }

    public static function esquecer(): void
    {
        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    /**
     * Destino do visitante barrado pelo middleware "auth" (bootstrap/app.php).
     * Se a sessão dele expirou, deixa o aviso na fila da próxima página.
     */
    public static function destinoDoVisitante(Request $request): string
    {
        if ($request->cookies->has(self::COOKIE)) {
            Notificacoes::adiar('aviso', MensagensDeAcesso::SESSAO_EXPIRADA, 'Sessão expirada');
            self::esquecer();
        }

        return route('login');
    }
}
