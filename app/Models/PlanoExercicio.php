<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Exercício da biblioteca atribuído a um plano terapêutico.
 * A orientação do profissional é específica da criança, por isso é criptografada.
 */
class PlanoExercicio extends Model
{
    protected $fillable = [
        'plano_id',
        'exercicio_id',
        'data_atribuicao',
        'observacao_profissional',
    ];

    protected $casts = [
        'data_atribuicao' => 'date',
        'observacao_profissional' => 'encrypted',
    ];

    public function plano(): BelongsTo
    {
        return $this->belongsTo(PlanoTerapeutico::class, 'plano_id');
    }

    public function exercicio(): BelongsTo
    {
        return $this->belongsTo(Exercicio::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(ArquivoVideo::class);
    }
}
