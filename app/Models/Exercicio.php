<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Exercício da biblioteca de estimulação da fala.
 * Não contém dado pessoal: é conteúdo reutilizável entre crianças.
 */
class Exercicio extends Model
{
    /** Níveis de dificuldade usados no filtro da biblioteca. */
    public const DIFICULDADES = ['iniciante', 'intermediario', 'avancado'];

    protected $fillable = [
        'nome',
        'fonema',
        'dificuldade',
        'instrucoes',
    ];

    public function atribuicoes(): HasMany
    {
        return $this->hasMany(PlanoExercicio::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(ArquivoVideo::class);
    }

    /** Rótulo legível da dificuldade (o banco guarda sem acento). */
    public function dificuldadeRotulo(): string
    {
        return match ($this->dificuldade) {
            'iniciante' => 'Iniciante',
            'intermediario' => 'Intermediário',
            'avancado' => 'Avançado',
            default => ucfirst((string) $this->dificuldade),
        };
    }
}
