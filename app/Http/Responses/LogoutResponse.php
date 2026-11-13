<?php

namespace App\Http\Responses;

use App\Support\MensagensDeAcesso;
use App\Support\Notificacoes;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;

/**
 * Logout: confirma que a sessão foi encerrada. Vai para a tela de login
 * (que mostra os toasts) em vez da página inicial pública.
 */
class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 204);
        }

        // A sessão antiga já foi invalidada pelo Fortify; esta é a nova.
        Notificacoes::adiar('sucesso', MensagensDeAcesso::LOGOUT, 'Sessão encerrada');

        return redirect()->route('login');
    }
}
