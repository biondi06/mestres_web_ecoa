<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\User;

/**
 * Gestão de contas, exclusiva do Administrador de TI.
 *
 * O administrador gerencia ACESSO (perfil, ativação, 2FA), nunca conteúdo
 * clínico. E nunca age sobre a própria conta por aqui: assim ele não se
 * desativa nem se rebaixa por engano, e o sistema não fica sem administrador.
 */
class UserPolicy
{
    public function viewAny(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::AdministradorTi);
    }

    /**
     * Trocar o perfil só entre perfis PROFISSIONAIS. Conta de responsável
     * legal nasce do convite ligado a uma criança e não vira profissional
     * (nem o contrário): misturaria acesso clínico com acesso de família.
     */
    public function alterarPerfil(User $usuario, User $alvo): bool
    {
        return $this->administraOutraConta($usuario, $alvo)
            && $alvo->perfilEnum()?->ehProfissional() === true
            && ! $alvo->trashed();
    }

    public function desativar(User $usuario, User $alvo): bool
    {
        return $this->administraOutraConta($usuario, $alvo) && ! $alvo->trashed();
    }

    public function reativar(User $usuario, User $alvo): bool
    {
        return $this->administraOutraConta($usuario, $alvo) && $alvo->trashed();
    }

    /** Para quem perdeu o celular e os códigos de recuperação. */
    public function reiniciarDoisFatores(User $usuario, User $alvo): bool
    {
        return $this->administraOutraConta($usuario, $alvo)
            && $alvo->two_factor_secret !== null
            && ! $alvo->trashed();
    }

    private function administraOutraConta(User $usuario, User $alvo): bool
    {
        return $usuario->temPerfil(Perfil::AdministradorTi) && $usuario->isNot($alvo);
    }
}
