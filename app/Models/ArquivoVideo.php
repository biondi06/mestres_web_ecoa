<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Vídeo de apoio anexado a um exercício. */
class ArquivoVideo extends Model
{
    protected $fillable = [
        'plano_exercicio_id',
        'titulo',
        'arquivo_url',
        'duracao_segundos',
        'data_upload',
    ];

    protected $casts = [
        'data_upload' => 'date',
    ];

    public function planoExercicio(): BelongsTo
    {
        return $this->belongsTo(PlanoExercicio::class);
    }
}
