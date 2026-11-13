<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\User;

/**
 * Gestão de contas, exclusiva do Administrador de TI.
 *
 * O administrador gerencia acesso (perfil, ativação), nunca conteúdo clínico.
 * Ele também não pode alterar nem desativar a própria conta por esta via, para
 * não ficar um sistema sem administrador por engano.
 */
class UserPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::AdministradorTi);
    }

    public function alterarPerfil(User $usuario, User $alvo): bool
    {
        return $usuario->temPerfil(Perfil::AdministradorTi) && $usuario->isNot($alvo);
    }

    public function desativar(User $usuario, User $alvo): bool
    {
        return $usuario->temPerfil(Perfil::AdministradorTi) && $usuario->isNot($alvo);
    }
}
