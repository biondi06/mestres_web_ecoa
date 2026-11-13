<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uma meta terapêutica do plano, com acompanhamento: em andamento
 * (atingida_em nulo) ou atingida (com a data).
 *
 * As metas nascem do campo "Metas terapêuticas" do plano, uma por linha
 * (PlanoTerapeutico::sincronizarMetas). O fonoaudiólogo continua escrevendo
 * as metas do mesmo jeito; o sistema só passa a acompanhar cada uma.
 *
 * A descrição é dado clínico: criptografada em repouso (AES-256), como o
 * texto de origem (LGPD, art. 11).
 */
class MetaPlano extends Model
{
    protected $table = 'metas_plano';

    /** Limite de metas acompanhadas por plano (o texto do plano tem até 2.000 caracteres). */
    public const MAXIMO = 30;

    protected $fillable = ['plano_id', 'descricao', 'ordem', 'atingida_em'];

    protected $casts = [
        'descricao' => 'encrypted',
        'atingida_em' => 'date',
    ];

    public function plano(): BelongsTo
    {
        return $this->belongsTo(PlanoTerapeutico::class, 'plano_id');
    }

    public function atingida(): bool
    {
        return $this->atingida_em !== null;
    }

    /**
     * Separa o texto das metas em uma meta por linha, sem marcadores de
     * lista ("- ", "• ", "1. ", "2) ") e sem linhas vazias.
     *
     * @return array<int, string>
     */
    public static function separar(?string $texto): array
    {
        return collect(preg_split('/\R/u', (string) $texto))
            ->map(fn (string $linha) => trim(preg_replace('/^\s*(?:[-*•–]|\d+[.)])\s*/u', '', $linha)))
            ->filter(fn (string $linha) => $linha !== '')
            ->take(self::MAXIMO)
            ->values()
            ->all();
    }
}
