<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Exercício marcado como feito dentro de um registro de evolução. */
class RegistroExercicioRealizado extends Model
{
    protected $fillable = [
        'registro_evolucao_id',
        'exercicio_id',
        'realizado_corretamente',
        'observacao',
    ];

    protected $casts = [
        'realizado_corretamente' => 'boolean',
        'observacao' => 'encrypted',
    ];

    public function registroEvolucao(): BelongsTo
    {
        return $this->belongsTo(RegistroEvolucao::class);
    }

    public function exercicio(): BelongsTo
    {
        return $this->belongsTo(Exercicio::class);
    }
}
