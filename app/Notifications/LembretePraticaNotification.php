<?php

namespace App\Notifications;

use App\Models\Crianca;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Lembrete semanal para a família que ficou a semana sem registrar prática
 * em casa.
 *
 * Minimização (LGPD arts. 6º, III e 14): o e-mail pode ser lido por outras
 * pessoas ou cair em outra caixa, então leva só o PRIMEIRO nome da criança e
 * nada clínico (nem dificuldade, nem fonemas, nem metas, nem exercícios). O
 * conteúdo fica atrás do login, no painel.
 *
 * O tom é de incentivo, não de cobrança: o objetivo é retomar a prática.
 */
class LembretePraticaNotification extends Notification
{
    /**
     * @param  Collection<int, Crianca>  $criancas
     */
    public function __construct(
        private readonly Collection $criancas,
        private readonly Carbon $inicio,
        private readonly Carbon $fim,
    ) {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $nomes = $this->criancas
            ->map(fn (Crianca $c) => Str::of($c->nome)->trim()->before(' ')->toString())
            ->unique()
            ->values();
        $quem = $nomes->count() > 1 ? $nomes->slice(0, -1)->implode(', ').' e '.$nomes->last() : $nomes->first();
        $semana = $this->inicio->format('d/m').' a '.$this->fim->format('d/m');

        return (new MailMessage)
            ->subject('Lembrete da semana: exercícios de fala em casa')
            ->greeting('Olá, '.Str::of($notifiable->name)->trim()->before(' ').'!')
            ->line("Na semana de {$semana}, não encontramos registro de prática em casa para {$quem}.")
            ->line('Alguns minutos por dia, de preferência brincando, fazem diferença no tratamento. Os exercícios, com os vídeos de demonstração, estão no seu painel.')
            ->action('Ver os exercícios', route('home'))
            ->line('Se vocês praticaram e só não registraram, dá para registrar a prática com a data do dia em que foi feita.')
            ->line('Não quer receber este lembrete? Desligue em "Meu perfil": '.route('perfil.show'))
            ->salutation('Um abraço, Equipe Ecoa')
            ->theme('ecoa')
            ->withSymfonyMessage(function ($message) {
                $message->replyTo('fonoaudiologiaecoa@gmail.com');
            });
    }
}
