<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Agendamentos do Ecoa
|--------------------------------------------------------------------------
| Só rodam se o agendador estiver ligado na hospedagem (na Laravel Cloud,
| o "Scheduler" do ambiente; localmente, `php artisan schedule:work`).
*/

// Lembrete semanal da prática em casa: toda segunda às 9h (horário de
// Brasília), avaliando a semana anterior inteira. Ver App\Support\LembretePratica.
Schedule::command('ecoa:lembrar-pratica')
    ->weeklyOn(1, '9:00')
    ->timezone(config('ecoa.fuso_exibicao'))
    ->withoutOverlapping();
