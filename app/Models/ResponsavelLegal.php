<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Responsável legal pela criança (titular que consente pelo menor, LGPD art. 14). */
class ResponsavelLegal extends Model
{
    protected $fillable = [
        'usuario_id',
        'nome',
        'contato',
        'email',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function criancas(): HasMany
    {
        return $this->hasMany(Crianca::class);
    }
}
