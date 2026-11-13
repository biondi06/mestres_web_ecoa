<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * "php artisan db:seed" (ou "migrate:fresh --seed").
     *
     * Em produção, só o administrador inicial é criado. Os dados fictícios
     * de demonstração ficam restritos ao ambiente local e de testes.
     */
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            $this->call(DadosDemonstracaoSeeder::class);

            return;
        }

        $this->call(AdministradorInicialSeeder::class);
    }
}
