<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de um lembrete semanal de prática em casa já enviado (um por
 * responsável e semana). Não guarda o conteúdo do e-mail, só o fato.
 */
class LembreteEnviado extends Model
{
    protected $table = 'lembretes_enviados';

    public $timestamps = false;

    protected $fillable = ['responsavel_legal_id', 'semana', 'criancas', 'enviado_em'];

    protected $casts = [
        'semana' => 'date',
        'enviado_em' => 'datetime',
    ];

    public function responsavel(): BelongsTo
    {
        return $this->belongsTo(ResponsavelLegal::class, 'responsavel_legal_id');
    }
}
