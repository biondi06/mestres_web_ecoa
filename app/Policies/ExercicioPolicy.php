<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\User;

/**
 * Biblioteca de exercícios.
 *
 * O exercício em si não é dado pessoal (é conteúdo reutilizável). Mesmo
 * assim, o responsável legal não navega pela biblioteca inteira: ele vê só os
 * exercícios atribuídos à própria criança, que é o que precisa para praticar.
 */
class ExercicioPolicy
{
    /** Navegar pela biblioteca completa. */
    public function viewAny(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo)
            || $usuario->temPerfil(Perfil::CoordenadorClinico);
    }

    public function view(User $usuario, Exercicio $exercicio): bool
    {
        if ($this->viewAny($usuario)) {
            return true;
        }

        // Responsável: só se o exercício foi atribuído a um plano de uma criança dele.
        return $usuario->temPerfil(Perfil::ResponsavelLegal)
            && $exercicio->atribuicoes()
                ->whereHas('plano.crianca', fn ($c) => $c->whereIn(
                    'criancas.id',
                    Crianca::visiveisPara($usuario)->select('criancas.id')
                ))
                ->exists();
    }

    public function create(User $usuario): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo);
    }

    public function update(User $usuario, Exercicio $exercicio): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo);
    }

    /** Só apaga exercício que nunca foi atribuído (senão quebraria o histórico dos planos). */
    public function delete(User $usuario, Exercicio $exercicio): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo)
            && ! $exercicio->atribuicoes()->exists();
    }
}
