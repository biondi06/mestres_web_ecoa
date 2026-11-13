<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Dados do usuário com perfil Administrador de TI.
 * Esse perfil gerencia contas, mas nunca acessa dado clínico.
 */
class AdministradorTi extends Model
{
    protected $fillable = [
        'usuario_id',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
