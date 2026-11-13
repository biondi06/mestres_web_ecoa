<?php

namespace App\Http\Responses;

use App\Support\MensagensDeAcesso;
use App\Support\Notificacoes;
use Illuminate\Http\Request;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comum às respostas de "acabou de entrar" (login, login com 2FA, cadastro):
 * deixa a notificação de boas-vindas na fila e escolhe o destino.
 *
 * Profissional que ainda precisa ativar o 2FA vai direto para a tela de
 * segurança. Sem isso, o painel o redirecionaria para lá de qualquer forma
 * (EnsureTwoFactorIsEnabled) e ele veria dois avisos dizendo a mesma coisa.
 */
trait AoEntrar
{
    protected function responderAoEntrar(Request $request, string $redirecionamentoPadrao, bool $primeiroAcesso): Response
    {
        $usuario = $request->user();

        if ($usuario) {
            $n = MensagensDeAcesso::aoEntrar($usuario, $primeiroAcesso);
            Notificacoes::adiar($n['tipo'], $n['mensagem'], $n['titulo']);

            if (MensagensDeAcesso::precisaAtivar2fa($usuario)) {
                return redirect()->route('security.index');
            }
        }

        return redirect()->intended(Fortify::redirects($redirecionamentoPadrao));
    }
}
