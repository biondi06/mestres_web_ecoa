<?php

namespace App\Http\Responses;

use App\Support\MensagensDeAcesso;
use App\Support\Notificacoes;
use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;

/**
 * Resposta ÚNICA do "Esqueci minha senha", com ou sem conta para o e-mail.
 *
 * O Fortify separa "link enviado" de "e-mail não encontrado" (e de "aguarde
 * para pedir de novo", que só acontece com conta existente). Responder
 * diferente nesses casos permitiria descobrir quem tem cadastro (enumeração
 * de usuários, OWASP Authentication / Forgot Password Cheat Sheets). Por isso
 * as duas respostas do Fortify apontam para esta classe.
 *
 * Erro de formato do e-mail continua aparecendo: ele não diz nada sobre contas.
 */
class PedidoDeRecuperacaoResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status = '')
    {
    }

    public function toResponse($request)
    {
        if ($request->wantsJson()) {
            return new JsonResponse(['message' => MensagensDeAcesso::RECUPERACAO_ENVIADA], 200);
        }

        Notificacoes::adiar('info', MensagensDeAcesso::RECUPERACAO_ENVIADA, 'Pedido recebido');

        return back();
    }
}
