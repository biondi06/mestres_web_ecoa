<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Comentário de um fonoaudiólogo no plano colaborativo (texto criptografado). */
class ComentarioPlano extends Model
{
    protected $fillable = [
        'plano_id',
        'fonoaudiologo_id',
        'comentario',
        'data_hora',
    ];

    protected $casts = [
        'comentario' => 'encrypted',
        'data_hora' => 'datetime',
    ];

    public function plano(): BelongsTo
    {
        return $this->belongsTo(PlanoTerapeutico::class, 'plano_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Fonoaudiologo::class, 'fonoaudiologo_id');
    }
}
