<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lembrete semanal por e-mail para a família que ficou sem prática em casa.
 *
 * - responsavel_legals.lembrete_semanal: a família pode desligar o lembrete
 *   em "Meu perfil" (ligado por padrão, para todos, inclusive os atuais).
 * - lembretes_enviados: um registro por responsável e semana avaliada. Evita
 *   mandar o mesmo lembrete duas vezes se o agendador rodar de novo e serve
 *   de histórico do que foi enviado (sem o conteúdo do e-mail).
 *
 * Só ADICIONA uma coluna (com valor padrão) e uma tabela: nenhum dado
 * existente é alterado ou apagado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('responsavel_legals', function (Blueprint $table) {
            $table->boolean('lembrete_semanal')->default(true)->after('email');
        });

        Schema::create('lembretes_enviados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('responsavel_legal_id')->constrained('responsavel_legals')->cascadeOnDelete();
            $table->date('semana');                          // segunda-feira da semana avaliada
            $table->unsignedTinyInteger('criancas');         // quantas crianças o lembrete citou
            $table->timestamp('enviado_em');

            $table->unique(['responsavel_legal_id', 'semana']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lembretes_enviados');
        Schema::table('responsavel_legals', fn (Blueprint $table) => $table->dropColumn('lembrete_semanal'));
    }
};
