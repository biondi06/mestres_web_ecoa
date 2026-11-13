<?php

namespace App\Http\Controllers;

use App\Models\PlanoExercicio;
use App\Models\PlanoTerapeutico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Atribuição de exercícios da biblioteca a um plano (submódulo do plano).
 * Só o fonoaudiólogo responsável pelo plano atribui ou remove.
 */
class PlanoExercicioController extends Controller
{
    public function store(Request $request, PlanoTerapeutico $plano): RedirectResponse
    {
        Gate::authorize('atribuirExercicio', $plano);

        $dados = $request->validate([
            'exercicio_id' => [
                'required',
                'integer',
                Rule::exists('exercicios', 'id'),
                // O mesmo exercício não entra duas vezes no mesmo plano.
                Rule::unique('plano_exercicios', 'exercicio_id')->where('plano_id', $plano->id),
            ],
            'observacao_profissional' => ['nullable', 'string', 'max:1000'],
        ], [
            'exercicio_id.required' => 'Escolha um exercício da biblioteca.',
            'exercicio_id.unique' => 'Este exercício já está no plano.',
        ]);

        PlanoExercicio::create($dados + [
            'plano_id' => $plano->id,
            'data_atribuicao' => now()->toDateString(),
        ]);

        return redirect()->route('planos.show', $plano)->with('status', 'Exercício atribuído ao plano.');
    }

    public function destroy(PlanoTerapeutico $plano, PlanoExercicio $atribuicao): RedirectResponse
    {
        Gate::authorize('atribuirExercicio', $plano);

        // A atribuição tem que ser deste plano (evita apagar a de outro plano pela URL).
        abort_unless($atribuicao->plano_id === $plano->id, 404);

        $atribuicao->delete();

        return redirect()->route('planos.show', $plano)->with('status', 'Exercício removido do plano.');
    }
}
