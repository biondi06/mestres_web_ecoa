<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Quem pode o quê sobre uma criança.
 *
 * Toda leitura passa pelo Gate "acessar-dados-clinicos" (que nega o
 * Administrador de TI) e pelo escopo Crianca::visiveisPara (que restringe o
 * fonoaudiólogo às crianças vinculadas e o responsável às próprias).
 */
class CriancaPolicy
{
    /** Abrir a lista de crianças (o conteúdo é filtrado por visiveisPara). */
    public function viewAny(User $usuario): bool
    {
        return Gate::forUser($usuario)->allows('acessar-dados-clinicos');
    }

    public function view(User $usuario, Crianca $crianca): bool
    {
        return Gate::forUser($usuario)->allows('acessar-dados-clinicos')
            && Crianca::visiveisPara($usuario)->whereKey($crianca->id)->exists();
    }

    /** Só fonoaudiólogo cadastra criança (quem cadastra vira o responsável pelo caso). */
    public function create(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo);
    }

    /** Editar dados da criança: só o fonoaudiólogo responsável pelo caso. */
    public function update(User $usuario, Crianca $crianca): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo)
            && $crianca->papelDoFonoaudiologo($usuario) === 'responsavel';
    }

    /** Vincular um colega ao caso (plano colaborativo): idem. */
    public function vincularColega(User $usuario, Crianca $crianca): bool
    {
        return $this->update($usuario, $crianca);
    }

    /**
     * Ninguém apaga criança pela tela clínica. A exclusão de dados pessoais
     * segue o fluxo LGPD (anonimização), não um "delete" solto.
     */
    public function delete(User $usuario, Crianca $crianca): bool
    {
        return false;
    }
}
