<?php

namespace App\Console\Commands;

use App\Support\LembretePratica;
use Illuminate\Console\Command;

/**
 * Envia o lembrete semanal às famílias que passaram a semana anterior sem
 * registrar prática em casa. Agendado em routes/console.php (segunda, 9h).
 *
 *   php artisan ecoa:lembrar-pratica            envia
 *   php artisan ecoa:lembrar-pratica --simular  só conta quem receberia
 */
class LembrarPraticaEmCasa extends Command
{
    protected $signature = 'ecoa:lembrar-pratica {--simular : Só mostra quantas famílias receberiam, sem enviar}';

    protected $description = 'Envia o lembrete semanal de prática em casa às famílias sem registro na semana anterior';

    public function handle(): int
    {
        if (! config('ecoa.lembrete_semanal') && ! $this->option('simular')) {
            $this->info('Lembrete semanal desligado (ECOA_LEMBRETE_SEMANAL=false). Nada foi enviado.');

            return self::SUCCESS;
        }

        $resultado = LembretePratica::enviar(simular: (bool) $this->option('simular'));
        $semana = $resultado['semana']->format('d/m/Y');

        // Só números na saída: o log do agendador não deve guardar nomes nem e-mails.
        $this->info($this->option('simular')
            ? "Semana de {$semana}: {$resultado['enviados']} família(s) receberiam o lembrete."
            : "Semana de {$semana}: {$resultado['enviados']} lembrete(s) enviado(s), {$resultado['falhas']} falha(s).");

        return $resultado['falhas'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
