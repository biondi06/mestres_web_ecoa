<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vídeo de demonstração de um exercício da biblioteca.
 *
 * O arquivo fica no disco privado ("local"): arquivo_url guarda o caminho
 * dentro do disco, e o vídeo só é entregue pela rota videos.show, que confere
 * a permissão antes. Não existe link público para o arquivo.
 */
class ArquivoVideo extends Model
{
    protected $fillable = [
        'exercicio_id',
        'plano_exercicio_id',
        'titulo',
        'arquivo_url',
        'duracao_segundos',
        'data_upload',
    ];

    protected $casts = [
        'data_upload' => 'date',
    ];

    public function exercicio(): BelongsTo
    {
        return $this->belongsTo(Exercicio::class);
    }

    public function planoExercicio(): BelongsTo
    {
        return $this->belongsTo(PlanoExercicio::class);
    }
}
