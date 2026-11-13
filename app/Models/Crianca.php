<?php

namespace App\Models;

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

    /** Idade em anos completos, calculada na hora (não é gravada). */
    public function idade(): int
    {
        return (int) $this->data_nascimento->diffInYears(now());
    }
}
