<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Plano terapêutico fonoaudiológico de uma criança.
 *
 * Os campos clínicos são criptografados em repouso (AES-256, cast "encrypted"),
 * por serem dado sensível de saúde (LGPD, art. 11).
 */
class PlanoTerapeutico extends Model
{
    /** Situações possíveis do plano. */
    public const STATUS = ['ativo', 'pausado', 'concluido'];

    protected $fillable = [
        'crianca_id',
        'fonoaudiologo_responsavel_id',
        'tipo_dificuldade',
        'fonemas_alvo',
        'metas',
        'status',
        'data_criacao',
        'data_atualizacao',
    ];

    protected $casts = [
        'tipo_dificuldade' => 'encrypted',
        'fonemas_alvo' => 'encrypted',
        'metas' => 'encrypted',
        'data_criacao' => 'date',
        'data_atualizacao' => 'date',
    ];

    public function crianca(): BelongsTo
    {
        return $this->belongsTo(Crianca::class);
    }

    public function fonoaudiologoResponsavel(): BelongsTo
    {
        return $this->belongsTo(Fonoaudiologo::class, 'fonoaudiologo_responsavel_id');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(ComentarioPlano::class, 'plano_id');
    }

    /** Atribuições de exercício (com data e orientação do profissional). */
    public function atribuicoes(): HasMany
    {
        return $this->hasMany(PlanoExercicio::class, 'plano_id');
    }

    public function exercicios(): BelongsToMany
    {
        return $this->belongsToMany(Exercicio::class, 'plano_exercicios', 'plano_id', 'exercicio_id')
            ->withPivot('id', 'data_atribuicao', 'observacao_profissional')
            ->withTimestamps();
    }

    public function evolucoes(): HasMany
    {
        return $this->hasMany(RegistroEvolucao::class, 'plano_id');
    }
}
