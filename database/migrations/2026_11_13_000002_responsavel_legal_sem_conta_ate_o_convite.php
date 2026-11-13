<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * O responsável legal passa a poder existir antes de ter conta.
 *
 * Fluxo: o fonoaudiólogo cadastra a criança e informa nome e e-mail do
 * responsável. O Ecoa guarda o responsável SEM conta (usuario_id nulo) e envia
 * um convite. Quando a pessoa cria a conta pelo convite, usuario_id é
 * preenchido. Sem esta mudança, seria preciso que o responsável já tivesse
 * conta antes do primeiro atendimento.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('responsavel_legals', function (Blueprint $table) {
            $table->foreignId('usuario_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('responsavel_legals', function (Blueprint $table) {
            $table->foreignId('usuario_id')->nullable(false)->change();
        });
    }
};
