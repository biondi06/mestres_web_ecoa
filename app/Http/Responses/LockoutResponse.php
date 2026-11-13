<?php

namespace App\Http\Responses;

use App\Support\MensagensDeAcesso;
use App\Support\Notificacoes;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LockoutResponse as LockoutResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\LoginRateLimiter;

/**
 * Login bloqueado por excesso de tentativas (limite do FortifyServiceProvider:
 * 5 por minuto por e-mail + IP).
 *
 * Mostra quanto falta num toast que NÃO fecha sozinho. O texto é o mesmo
 * para e-mail cadastrado ou não: o limite conta tentativas, não contas, e
 * não pode virar um jeito de descobrir quem tem cadastro.
 */
class LockoutResponse implements LockoutResponseContract
{
    public function __construct(protected LoginRateLimiter $limiter)
    {
    }

    public function toResponse($request)
    {
        $mensagem = MensagensDeAcesso::bloqueio($this->limiter->availableIn($request), 'login');

        if ($request->wantsJson()) {
            throw ValidationException::withMessages([Fortify::username() => [$mensagem]])->status(429);
        }

        Notificacoes::adiar('erro', $mensagem, 'Acesso pausado', fixa: true);

        return redirect()->route('login')->withInput($request->only(Fortify::username()));
    }
}
