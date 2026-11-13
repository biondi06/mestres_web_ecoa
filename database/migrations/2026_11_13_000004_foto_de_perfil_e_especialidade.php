<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Página "Meu perfil":
 * - users.foto_caminho: foto opcional, guardada no disco PRIVADO (só o
 *   caminho fica no banco). Opcional por minimização (LGPD art. 6º, III).
 * - fonoaudiologos.especialidade: área de atuação do fonoaudiólogo, ajuda
 *   colegas e coordenação a saber com quem colaborar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('foto_caminho')->nullable()->after('email');
        });

        Schema::table('fonoaudiologos', function (Blueprint $table) {
            $table->string('especialidade', 120)->nullable()->after('registro_profissional');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('foto_caminho'));
        Schema::table('fonoaudiologos', fn (Blueprint $table) => $table->dropColumn('especialidade'));
    }
};
