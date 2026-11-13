<?php

namespace App\Http\Controllers;

use App\Models\Exercicio;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Biblioteca de exercícios de estimulação da fala.
 * Filtros por fonema, dificuldade e nome. Conteúdo sem dado pessoal.
 */
class ExercicioController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Exercicio::class);

        $filtros = [
            'fonema' => (string) $request->query('fonema', ''),
            'dificuldade' => (string) $request->query('dificuldade', ''),
            'busca' => trim((string) $request->query('busca', '')),
        ];

        $exercicios = Exercicio::query()
            ->withCount(['videos', 'atribuicoes'])
            ->when($filtros['fonema'] !== '', fn ($q) => $q->where('fonema', $filtros['fonema']))
            ->when(in_array($filtros['dificuldade'], Exercicio::DIFICULDADES, true), fn ($q) => $q->where('dificuldade', $filtros['dificuldade']))
            ->when($filtros['busca'] !== '', fn ($q) => $q->where('nome', 'like', "%{$filtros['busca']}%"))
            ->orderBy('fonema')
            ->orderBy('nome')
            ->paginate(12)
            ->withQueryString();

        return view('exercicio.index', [
            'exercicios' => $exercicios,
            'filtros' => $filtros,
            'fonemas' => Exercicio::query()->distinct()->orderBy('fonema')->pluck('fonema'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Exercicio::class);

        return view('exercicio.create', ['exercicio' => new Exercicio()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Exercicio::class);

        $exercicio = Exercicio::create($request->validate($this->regras(), $this->mensagens()));

        return redirect()->route('exercicios.show', $exercicio)
            ->with('status', 'Exercício adicionado à biblioteca. Você pode anexar um vídeo de demonstração.');
    }

    public function show(Exercicio $exercicio): View
    {
        Gate::authorize('view', $exercicio);

        $exercicio->load('videos')->loadCount('atribuicoes');

        return view('exercicio.show', compact('exercicio'));
    }

    public function edit(Exercicio $exercicio): View
    {
        Gate::authorize('update', $exercicio);

        return view('exercicio.edit', compact('exercicio'));
    }

    public function update(Request $request, Exercicio $exercicio): RedirectResponse
    {
        Gate::authorize('update', $exercicio);

        $exercicio->update($request->validate($this->regras(), $this->mensagens()));

        return redirect()->route('exercicios.show', $exercicio)->with('status', 'Exercício atualizado.');
    }

    public function destroy(Exercicio $exercicio): RedirectResponse
    {
        Gate::authorize('delete', $exercicio);

        // Apaga também os arquivos de vídeo, não só os registros.
        foreach ($exercicio->videos as $video) {
            Storage::disk('local')->delete($video->arquivo_url);
        }
        $exercicio->delete();

        return redirect()->route('exercicios.index')->with('status', 'Exercício removido da biblioteca.');
    }

    /** @return array<string, array<int, mixed>> */
    private function regras(): array
    {
        return [
            'nome' => ['required', 'string', 'max:120'],
            'fonema' => ['required', 'string', 'max:30'],
            'dificuldade' => ['required', Rule::in(Exercicio::DIFICULDADES)],
            'instrucoes' => ['required', 'string', 'max:3000'],
        ];
    }

    /** @return array<string, string> */
    private function mensagens(): array
    {
        return [
            'nome.required' => 'Dê um nome ao exercício.',
            'fonema.required' => 'Informe o fonema trabalhado (ex.: /r/).',
            'dificuldade.in' => 'Escolha uma dificuldade da lista.',
            'instrucoes.required' => 'Escreva as instruções do exercício.',
        ];
    }
}
