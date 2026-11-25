<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Conserta contas profissionais criadas por CONVITE antes da correção do
 * CreateNewUser: elas tinham o perfil (users.perfil), mas não o registro na
 * tabela do perfil (fonoaudiologos, coordenador_clinicos, administrador_tis).
 * O fonoaudiólogo nessa situação recebia erro 500 ao cadastrar criança.
 *
 * Só INSERE o que falta; não altera nem apaga nada. O CRFa fica vazio e é
 * pedido em "Meu perfil" (o formulário exige o CRFa ao salvar).
 */
return new class extends Migration
{
    private const TABELAS = [
        'fonoaudiologo' => 'fonoaudiologos',
        'coordenador_clinico' => 'coordenador_clinicos',
        'administrador_ti' => 'administrador_tis',
    ];

    public function up(): void
    {
        foreach (self::TABELAS as $perfil => $tabela) {
            $semRegistro = DB::table('users')
                ->where('perfil', $perfil)
                ->whereNotExists(fn ($q) => $q->select("{$tabela}.id")->from($tabela)->whereColumn("{$tabela}.usuario_id", 'users.id'))
                ->pluck('id');

            foreach ($semRegistro as $usuarioId) {
                $linha = ['usuario_id' => $usuarioId, 'created_at' => now(), 'updated_at' => now()];
                if ($tabela === 'fonoaudiologos') {
                    $linha['registro_profissional'] = '';
                }
                DB::table($tabela)->insert($linha);
            }
        }
    }

    public function down(): void
    {
        // Nada a desfazer: os registros criados são os que deveriam existir.
    }
};
