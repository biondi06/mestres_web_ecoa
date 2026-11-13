<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vínculo entre fonoaudiólogo e criança atendida.
 *
 * O ER original não ligava fonoaudiólogo a criança: a criança aponta só para o
 * responsável legal, e o plano aponta para um único fonoaudiólogo. Sem esta
 * tabela não haveria como responder "quais crianças este fonoaudiólogo
 * atende?", que é a base do controle de acesso por paciente (um fonoaudiólogo
 * só vê as crianças vinculadas a ele) e do plano colaborativo (colegas
 * vinculados à mesma criança podem comentar no plano).
 *
 * - papel 'responsavel': quem cadastrou a criança e conduz o caso; pode editar
 *   o plano e vincular colegas.
 * - papel 'colaborador': colega convidado para o caso; vê o plano, comenta e
 *   registra evolução, mas não altera o plano.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crianca_fonoaudiologo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('crianca_id')->constrained('criancas')->cascadeOnDelete();
            $table->foreignId('fonoaudiologo_id')->constrained('fonoaudiologos')->cascadeOnDelete();
            $table->string('papel', 20)->default('colaborador');
            $table->timestamps();

            // Um fonoaudiólogo aparece uma única vez por criança.
            $table->unique(['crianca_id', 'fonoaudiologo_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crianca_fonoaudiologo');
    }
};
