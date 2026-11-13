<?php

namespace App\Models;

use App\Enums\Perfil;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Criança em acompanhamento fonoaudiológico.
 *
 * Minimização de dados (LGPD, art. 6º, III): guardamos só nome e data de
 * nascimento, o mínimo para identificar o paciente e calcular a idade. Não há
 * CPF, endereço ou histórico médico geral.
 */
class Crianca extends Model
{
    protected $fillable = [
        'nome',
        'data_nascimento',
        'responsavel_legal_id',
    ];

    protected $casts = [
        'data_nascimento' => 'date',
    ];

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(ResponsavelLegal::class, 'responsavel_legal_id');
    }

    /** Fonoaudiólogos que atendem a criança (com o papel de cada um no caso). */
    public function fonoaudiologos(): BelongsToMany
    {
        return $this->belongsToMany(Fonoaudiologo::class, 'crianca_fonoaudiologo')
            ->withPivot('papel')
            ->withTimestamps();
    }

    public function planos(): HasMany
    {
        return $this->hasMany(PlanoTerapeutico::class);
    }

    public function evolucoes(): HasMany
    {
        return $this->hasMany(RegistroEvolucao::class);
    }

    /**
     * Crianças que um usuário pode ver. É a ÚNICA regra de visibilidade do
     * sistema: as listagens usam este escopo e a CriancaPolicy também, então
     * o que aparece na lista e o que pode ser aberto nunca divergem.
     *
     * - Coordenador Clínico: todas (visão geral, somente leitura).
     * - Fonoaudiólogo: só as vinculadas a ele (crianca_fonoaudiologo).
     * - Responsável Legal: só as próprias.
     * - Administrador de TI (ou sem perfil): nenhuma — nunca vê dado clínico.
     */
    public function scopeVisiveisPara(Builder $consulta, User $usuario): Builder
    {
        return match ($usuario->perfilEnum()) {
            Perfil::CoordenadorClinico => $consulta,
            Perfil::Fonoaudiologo => $consulta->whereHas(
                'fonoaudiologos',
                fn (Builder $f) => $f->where('fonoaudiologos.usuario_id', $usuario->id)
            ),
            Perfil::ResponsavelLegal => $consulta->whereHas(
                'responsavel',
                fn (Builder $r) => $r->where('usuario_id', $usuario->id)
            ),
            default => $consulta->whereRaw('1 = 0'),
        };
    }

    /** Papel do usuário (fonoaudiólogo) neste caso: 'responsavel', 'colaborador' ou null. */
    public function papelDoFonoaudiologo(User $usuario): ?string
    {
        return $this->fonoaudiologos()
            ->where('fonoaudiologos.usuario_id', $usuario->id)
            ->value('crianca_fonoaudiologo.papel');
    }

    /** Idade em anos completos, calculada na hora (não é gravada). */
    public function idade(): int
    {
        return (int) $this->data_nascimento->diffInYears(now());
    }
}
