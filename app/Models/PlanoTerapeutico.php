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

    /** Metas com acompanhamento (atingida / em andamento), na ordem do texto. */
    public function metasAcompanhadas(): HasMany
    {
        return $this->hasMany(MetaPlano::class, 'plano_id')->orderBy('ordem')->orderBy('id');
    }

    /**
     * Mantém as metas acompanhadas iguais ao texto "metas" do plano, uma por
     * linha, preservando o andamento das que continuam no texto.
     *
     * - linha que já era meta: mantém a situação (atingida ou não) e só ajusta a ordem;
     * - linha nova: entra como "em andamento";
     * - meta que saiu do texto: deixa de ser acompanhada.
     *
     * A comparação é feita aqui no PHP (a descrição é criptografada, o banco
     * não consegue comparar). Alterar o texto de uma meta conta como meta nova.
     */
    public function sincronizarMetas(): void
    {
        $existentes = $this->metasAcompanhadas()->get();
        $mantidas = [];

        foreach (MetaPlano::separar($this->metas) as $ordem => $descricao) {
            $igual = $existentes->first(fn (MetaPlano $m) => ! in_array($m->id, $mantidas, true)
                && mb_strtolower($m->descricao) === mb_strtolower($descricao));

            if ($igual) {
                $igual->update(['ordem' => $ordem, 'descricao' => $descricao]);
                $mantidas[] = $igual->id;
            } else {
                $mantidas[] = $this->metasAcompanhadas()->create(['descricao' => $descricao, 'ordem' => $ordem])->id;
            }
        }

        $this->metasAcompanhadas()->whereKeyNot($mantidas)->delete();
    }
}
