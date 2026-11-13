<?php

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Metas com acompanhamento: cada meta do plano vira uma linha que pode ser
 * marcada como atingida (data) ou em andamento (sem data).
 *
 * O texto das metas continua no plano (plano_terapeuticos.metas), sem
 * nenhuma alteração: esta migration só CRIA a tabela nova e a preenche a
 * partir desse texto (uma meta por linha), todas "em andamento". Nada
 * existente é alterado ou apagado.
 *
 * A descrição é dado clínico: fica criptografada (AES-256), como o texto
 * de origem. A migration é autocontida (não usa o model), para continuar
 * funcionando mesmo que o model mude no futuro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('metas_plano', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plano_id')->constrained('plano_terapeuticos')->cascadeOnDelete();
            $table->text('descricao');                       // criptografada
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->date('atingida_em')->nullable();          // null = em andamento
            $table->timestamps();

            $table->index(['plano_id', 'ordem']);
        });

        DB::table('plano_terapeuticos')->select(['id', 'metas'])->orderBy('id')->lazy()->each(function ($plano) {
            if (blank($plano->metas)) {
                return;
            }

            try {
                $texto = Crypt::decryptString($plano->metas);
            } catch (DecryptException) {
                return; // texto ilegível: o plano fica sem metas acompanhadas, e o texto original é mostrado como antes
            }

            $agora = now();
            // Mesma regra de MetaPlano::separar(), repetida aqui de propósito.
            $linhas = array_values(array_filter(array_map(
                fn ($l) => trim(preg_replace('/^\s*(?:[-*•–]|\d+[.)])\s*/u', '', $l)),
                preg_split('/\R/u', $texto)
            ), fn ($l) => $l !== ''));

            foreach (array_slice($linhas, 0, 30) as $ordem => $descricao) {
                DB::table('metas_plano')->insert([
                    'plano_id' => $plano->id,
                    'descricao' => Crypt::encryptString($descricao),
                    'ordem' => $ordem,
                    'atingida_em' => null,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metas_plano');
    }
};
