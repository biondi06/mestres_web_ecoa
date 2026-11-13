{{-- Biblioteca de exercícios, filtrável por fonema, dificuldade e nome. --}}
<x-layouts.app titulo="Biblioteca de exercícios" :js="['resources/js/exercicio/biblioteca.js']" :trilha="[['Biblioteca de exercícios']]">

    <div class="clinico-cabecalho">
        <div>
            <h1>Biblioteca de exercícios</h1>
            <p>Exercícios de estimulação da fala, reaproveitados entre os planos. Cadastre uma vez e atribua a quantas crianças precisar.</p>
        </div>
        @can('create', App\Models\Exercicio::class)
            <a href="{{ route('exercicios.create') }}" class="clinico-btn ambar"><i class="bi bi-plus-lg" aria-hidden="true"></i> Novo exercício</a>
        @endcan
    </div>

    <form method="GET" id="filtrosBiblioteca" class="clinico-filtros" role="search">
        <div class="clinico-campo">
            <label for="fonema">Fonema</label>
            <select id="fonema" name="fonema">
                <option value="">Todos</option>
                @foreach ($fonemas as $fonema)
                    <option value="{{ $fonema }}" @selected($filtros['fonema'] === $fonema)>{{ $fonema }}</option>
                @endforeach
            </select>
        </div>
        <div class="clinico-campo">
            <label for="dificuldade">Dificuldade</label>
            <select id="dificuldade" name="dificuldade">
                <option value="">Todas</option>
                @foreach (['iniciante' => 'Iniciante', 'intermediario' => 'Intermediário', 'avancado' => 'Avançado'] as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected($filtros['dificuldade'] === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>
        </div>
        <div class="clinico-campo">
            <label for="busca">Nome</label>
            <input type="search" id="busca" name="busca" value="{{ $filtros['busca'] }}">
        </div>
        <button type="submit" class="clinico-btn secundario">Filtrar</button>
        @if (array_filter($filtros))
            <a href="{{ route('exercicios.index') }}" class="clinico-btn secundario">Limpar</a>
        @endif
    </form>

    @if ($exercicios->isEmpty())
        <section class="clinico-card">
            @if (array_filter($filtros))
                <x-estado-vazio icone="bi-funnel" titulo="Nenhum exercício com esses filtros"
                    texto="Tente outro fonema ou dificuldade, ou cadastre um exercício novo para esse caso.">
                    <a href="{{ route('exercicios.index') }}" class="clinico-btn secundario">Limpar filtros</a>
                    @can('create', App\Models\Exercicio::class)
                        <a href="{{ route('exercicios.create') }}" class="clinico-btn ambar"><i class="bi bi-plus-lg" aria-hidden="true"></i> Novo exercício</a>
                    @endcan
                </x-estado-vazio>
            @else
                <x-estado-vazio icone="bi-collection-play" titulo="A biblioteca está vazia"
                    texto="Cadastre um exercício uma vez e reaproveite em todos os planos que precisarem dele.">
                    @can('create', App\Models\Exercicio::class)
                        <a href="{{ route('exercicios.create') }}" class="clinico-btn ambar"><i class="bi bi-plus-lg" aria-hidden="true"></i> Cadastrar o primeiro exercício</a>
                    @endcan
                </x-estado-vazio>
            @endif
        </section>
    @else
        <div class="clinico-exercicios">
            @foreach ($exercicios as $exercicio)
                <a href="{{ route('exercicios.show', $exercicio) }}" class="clinico-exercicio">
                    <div><span class="clinico-fonema">{{ $exercicio->fonema }}</span></div>
                    <h3>{{ $exercicio->nome }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($exercicio->instrucoes, 110) }}</p>
                    <div class="clinico-rodape-cartao">
                        <span class="internal-badge neutral">{{ $exercicio->dificuldadeRotulo() }}</span>
                        @if ($exercicio->videos_count) <span><i class="bi bi-play-circle" aria-hidden="true"></i> {{ $exercicio->videos_count }} vídeo(s)</span> @endif
                        <span>usado em {{ $exercicio->atribuicoes_count }} plano(s)</span>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="clinico-paginacao">{{ $exercicios->links('partials.paginacao') }}</div>
    @endif

</x-layouts.app>
