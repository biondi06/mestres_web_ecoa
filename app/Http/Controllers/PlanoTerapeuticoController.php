<?php

namespace App\Http\Controllers;

use App\Models\AuditoriaLog;
use App\Models\Crianca;
use App\Models\Exercicio;
use App\Models\PlanoTerapeutico;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Módulo Plano Terapêutico.
 *
 * Regra de negócio: cada criança tem no máximo UM plano ativo por vez. Assim
 * fica claro qual plano vale hoje; os anteriores ficam como histórico
 * (pausado ou concluído) e nunca são apagados.
 */
class PlanoTerapeuticoController extends Controller
{
    public function create(Crianca $crianca): View
    {
        Gate::authorize('create', [PlanoTerapeutico::class, $crianca]);

        return view('plano-terapeutico.create', [
            'crianca' => $crianca,
            'plano' => new PlanoTerapeutico(['status' => 'ativo']),
        ]);
    }

    public function store(Request $request, Crianca $crianca): RedirectResponse
    {
        Gate::authorize('create', [PlanoTerapeutico::class, $crianca]);

        $dados = $request->validate($this->regras(), $this->mensagens());
        $this->garantirUmPlanoAtivo($crianca, $dados['status']);

        $plano = PlanoTerapeutico::create($dados + [
            'crianca_id' => $crianca->id,
            'fonoaudiologo_responsavel_id' => $request->user()->fonoaudiologo->id,
            'data_criacao' => now()->toDateString(),
        ]);
        $plano->sincronizarMetas();

        AuditoriaLog::registrar('plano_criado', [
            'user_id' => $request->user()->id,
            'detalhes' => ['plano_id' => $plano->id],
        ]);

        return redirect()->route('planos.show', $plano)
            ->with('status', 'Plano criado. Agora atribua exercícios da biblioteca.');
    }

    public function show(Request $request, PlanoTerapeutico $plano): View
    {
        Gate::authorize('view', $plano);

        $usuario = $request->user();
        $plano->load(['crianca', 'fonoaudiologoResponsavel.usuario', 'atribuicoes.exercicio.videos', 'metasAcompanhadas']);

        // Comentários internos só para quem pode vê-los (o responsável legal não).
        $comentarios = $usuario->can('verComentarios', $plano)
            ? $plano->comentarios()->with('autor.usuario')->orderBy('data_hora')->get()
            : null;

        // Exercícios ainda não atribuídos, para o formulário de atribuição.
        $disponiveis = $usuario->can('atribuirExercicio', $plano)
            ? Exercicio::whereNotIn('id', $plano->atribuicoes->pluck('exercicio_id'))->orderBy('fonema')->orderBy('nome')->get()
            : collect();

        return view('plano-terapeutico.show', [
            'plano' => $plano,
            'comentarios' => $comentarios,
            'disponiveis' => $disponiveis,
            'evolucoes' => $plano->evolucoes()->with(['relator', 'exerciciosRealizados.exercicio'])->latest('data_registro')->latest('id')->limit(20)->get(),
        ]);
    }

    public function edit(PlanoTerapeutico $plano): View
    {
        Gate::authorize('update', $plano);

        return view('plano-terapeutico.edit', ['plano' => $plano, 'crianca' => $plano->crianca]);
    }

    public function update(Request $request, PlanoTerapeutico $plano): RedirectResponse
    {
        Gate::authorize('update', $plano);

        $dados = $request->validate($this->regras(), $this->mensagens());
        $this->garantirUmPlanoAtivo($plano->crianca, $dados['status'], $plano);

        $plano->update($dados + ['data_atualizacao' => now()->toDateString()]);
        $plano->sincronizarMetas();

        AuditoriaLog::registrar('plano_atualizado', [
            'user_id' => $request->user()->id,
            'detalhes' => ['plano_id' => $plano->id],
        ]);

        return redirect()->route('planos.show', $plano)->with('status', 'Plano atualizado.');
    }

    // ------------------------------------------------------------------

    /** @return array<string, array<int, mixed>> */
    private function regras(): array
    {
        return [
            'tipo_dificuldade' => ['required', 'string', 'max:255'],
            'fonemas_alvo' => ['required', 'string', 'max:255'],
            'metas' => ['required', 'string', 'max:2000'],
            'status' => ['required', Rule::in(PlanoTerapeutico::STATUS)],
        ];
    }

    /** @return array<string, string> */
    private function mensagens(): array
    {
        return [
            'tipo_dificuldade.required' => 'Descreva o tipo de dificuldade.',
            'fonemas_alvo.required' => 'Informe os fonemas-alvo.',
            'metas.required' => 'Descreva as metas terapêuticas.',
            'status.in' => 'Escolha uma situação válida.',
        ];
    }

    private function garantirUmPlanoAtivo(Crianca $crianca, string $status, ?PlanoTerapeutico $ignorar = null): void
    {
        if ($status !== 'ativo') {
            return;
        }

        $outroAtivo = $crianca->planos()
            ->where('status', 'ativo')
            ->when($ignorar, fn ($q) => $q->whereKeyNot($ignorar->id))
            ->exists();

        if ($outroAtivo) {
            throw ValidationException::withMessages([
                'status' => 'Esta criança já tem um plano ativo. Pause ou conclua o plano atual antes.',
            ]);
        }
    }
}
