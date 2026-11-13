<?php

namespace App\Http\Controllers;

use App\Models\ComentarioPlano;
use App\Models\PlanoTerapeutico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Comentários do plano colaborativo, entre os fonoaudiólogos vinculados ao
 * caso. O texto é criptografado no banco (cast "encrypted" do model).
 */
class ComentarioPlanoController extends Controller
{
    public function store(Request $request, PlanoTerapeutico $plano): RedirectResponse
    {
        Gate::authorize('comentar', $plano);

        $dados = $request->validate(
            ['comentario' => ['required', 'string', 'max:2000']],
            ['comentario.required' => 'Escreva o comentário.']
        );

        ComentarioPlano::create([
            'plano_id' => $plano->id,
            'fonoaudiologo_id' => $request->user()->fonoaudiologo->id,
            'comentario' => $dados['comentario'],
            'data_hora' => now(),
        ]);

        return redirect()->to(route('planos.show', $plano).'#comentarios')->with('status', 'Comentário publicado.');
    }
}
