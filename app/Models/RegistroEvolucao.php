<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Registro do diário de evolução da fala.
 *
 * A origem diz onde a prática aconteceu: na sessão com o fonoaudiólogo ou em
 * casa, relatada pelo responsável. As observações são criptografadas.
 */
class RegistroEvolucao extends Model
{
    public const ORIGEM_SESSAO = 'sessao';
    public const ORIGEM_CASA = 'casa';

    protected $fillable = [
        'crianca_id',
        'plano_id',
        'relator_id',
        'data_registro',
        'origem',
        'observacoes',
    ];

    protected $casts = [
        'observacoes' => 'encrypted',
        'data_registro' => 'date',
    ];

    public function crianca(): BelongsTo
    {
        return $this->belongsTo(Crianca::class);
    }

    public function plano(): BelongsTo
    {
        return $this->belongsTo(PlanoTerapeutico::class, 'plano_id');
    }

    /** Quem registrou: fonoaudiólogo (sessão) ou responsável legal (casa). */
    public function relator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'relator_id')->withTrashed();
    }

    public function exerciciosRealizados(): HasMany
    {
        return $this->hasMany(RegistroExercicioRealizado::class);
    }
}
