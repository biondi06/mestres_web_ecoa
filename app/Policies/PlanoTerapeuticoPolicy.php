<?php

namespace App\Policies;

use App\Enums\Perfil;
use App\Models\Crianca;
use App\Models\PlanoTerapeutico;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Regras do plano terapêutico, dos comentários colaborativos e do diário de
 * evolução (que sempre pertence a um plano).
 *
 * Resumo:
 * - Ver o plano: quem pode ver a criança.
 * - Criar/editar plano, atribuir exercícios e marcar metas: fonoaudiólogo responsável.
 * - Comentar e registrar sessão: qualquer fonoaudiólogo vinculado (inclusive colaborador).
 * - Ver comentários: fonoaudiólogos vinculados e coordenação. O responsável
 *   legal não vê a discussão interna entre profissionais (minimização).
 * - Registrar prática em casa: responsável legal da criança, com o plano ativo.
 * - Coordenador: só leitura em tudo.
 */
class PlanoTerapeuticoPolicy
{
    public function view(User $usuario, PlanoTerapeutico $plano): bool
    {
        return Gate::forUser($usuario)->allows('view', $plano->crianca);
    }

    /** Criar plano para uma criança: fonoaudiólogo responsável pelo caso. */
    public function create(User $usuario, Crianca $crianca): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo)
            && $crianca->papelDoFonoaudiologo($usuario) === 'responsavel';
    }

    /** Editar o plano: o fonoaudiólogo que consta como responsável no próprio plano. */
    public function update(User $usuario, PlanoTerapeutico $plano): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo)
            && $plano->fonoaudiologoResponsavel?->usuario_id === $usuario->id;
    }

    public function atribuirExercicio(User $usuario, PlanoTerapeutico $plano): bool
    {
        return $this->update($usuario, $plano);
    }

    /**
     * Marcar meta como atingida ou em andamento: decisão clínica de quem
     * responde pelo plano (o mesmo que o edita). Colaborador e família veem
     * o andamento, mas não o alteram.
     */
    public function acompanharMetas(User $usuario, PlanoTerapeutico $plano): bool
    {
        return $this->update($usuario, $plano);
    }

    public function verComentarios(User $usuario, PlanoTerapeutico $plano): bool
    {
        if ($usuario->temPerfil(Perfil::CoordenadorClinico)) {
            return true;
        }

        return $this->ehFonoaudiologoVinculado($usuario, $plano);
    }

    public function comentar(User $usuario, PlanoTerapeutico $plano): bool
    {
        return $this->ehFonoaudiologoVinculado($usuario, $plano);
    }

    /** Registro de sessão no diário de evolução. */
    public function registrarSessao(User $usuario, PlanoTerapeutico $plano): bool
    {
        return $this->ehFonoaudiologoVinculado($usuario, $plano) && $plano->status === 'ativo';
    }

    /** Registro de exercício feito em casa, pelo responsável legal. */
    public function registrarPraticaEmCasa(User $usuario, PlanoTerapeutico $plano): bool
    {
        return $usuario->temPerfil(Perfil::ResponsavelLegal)
            && $plano->crianca->responsavel?->usuario_id === $usuario->id
            && $plano->status === 'ativo';
    }

    public function delete(User $usuario, PlanoTerapeutico $plano): bool
    {
        return false; // o plano é histórico clínico: encerra-se (status), não se apaga
    }

    private function ehFonoaudiologoVinculado(User $usuario, PlanoTerapeutico $plano): bool
    {
        return $usuario->temPerfil(Perfil::Fonoaudiologo)
            && $plano->crianca->papelDoFonoaudiologo($usuario) !== null;
    }
}
