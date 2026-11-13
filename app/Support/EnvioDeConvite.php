<?php

namespace App\Support;

use App\Models\ConviteAcesso;
use App\Notifications\ConviteAcessoNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Envio do convite por e-mail, usado tanto pelo Administrador de TI (convites
 * profissionais) quanto pelo fonoaudiólogo (convite ao responsável legal ao
 * cadastrar uma criança). Ter um só lugar evita que as duas telas divirjam.
 */
class EnvioDeConvite
{
    /**
     * Tenta enviar e devolve true só se a mensagem saiu de verdade.
     *
     * Com o driver "log" ou "array" (desenvolvimento e testes) a mensagem só é
     * gravada, então não conta como entregue: quem emitiu recebe o link na
     * tela para entregar por outro canal. Uma falha de envio também não
     * derruba a tela; ela vai para o log do Laravel.
     */
    public static function enviar(ConviteAcesso $convite, string $token, string $nomeDeQuemConvidou): bool
    {
        try {
            Notification::route('mail', $convite->email)
                ->notify(new ConviteAcessoNotification($convite, $token, $nomeDeQuemConvidou));
        } catch (Throwable $erro) {
            report($erro);

            return false;
        }

        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }
}
