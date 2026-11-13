<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Vídeos passam a pertencer ao exercício da biblioteca.
 *
 * No ER original, o vídeo ficava ligado ao exercício JÁ atribuído a um plano
 * (plano_exercicio_id). Assim, o mesmo vídeo de demonstração teria de ser
 * enviado de novo para cada criança. Como o vídeo mostra como fazer o
 * exercício (conteúdo genérico, sem dado pessoal), ele pertence à biblioteca e
 * é reaproveitado por todos os planos que usam aquele exercício.
 *
 * plano_exercicio_id continua existindo (opcional) para não perder a
 * possibilidade prevista no ER.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arquivo_videos', function (Blueprint $table) {
            $table->foreignId('exercicio_id')->nullable()->after('id')
                ->constrained('exercicios')->cascadeOnDelete();
            $table->foreignId('plano_exercicio_id')->nullable()->change();
            // A duração só seria conhecida analisando o arquivo; fica opcional.
            $table->integer('duracao_segundos')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('arquivo_videos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('exercicio_id');
        });
    }
};
