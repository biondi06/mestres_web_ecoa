<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Dados profissionais do usuário com perfil Fonoaudiólogo. */
class Fonoaudiologo extends Model
{
    protected $fillable = [
        'usuario_id',
        'registro_profissional',
        'especialidade',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** Crianças que este fonoaudiólogo atende (tabela crianca_fonoaudiologo). */
    public function criancas(): BelongsToMany
    {
        return $this->belongsToMany(Crianca::class, 'crianca_fonoaudiologo')
            ->withPivot('papel')
            ->withTimestamps();
    }

    /** Planos em que ele é o fonoaudiólogo responsável. */
    public function planosResponsavel(): HasMany
    {
        return $this->hasMany(PlanoTerapeutico::class, 'fonoaudiologo_responsavel_id');
    }

    public function comentarios(): HasMany
    {
        return $this->hasMany(ComentarioPlano::class);
    }
}
