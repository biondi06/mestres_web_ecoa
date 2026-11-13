{{-- Painel do fonoaudiólogo: só as crianças que ele atende (Crianca::visiveisPara). --}}
<x-layouts.app titulo="Painel">

    <div class="clinico-cabecalho">
        <div>
            <h1>Olá, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}.</h1>
            <p>Resumo dos casos que você acompanha.</p>
        </div>
        <div class="clinico-acoes">
            <a href="{{ route('exercicios.index') }}" class="clinico-btn secundario">Biblioteca</a>
            <a href="{{ route('criancas.create') }}" class="clinico-btn ambar"><i class="bi bi-person-plus" aria-hidden="true"></i> Cadastrar criança</a>
        </div>
    </div>

    <div class="clinico-numeros">
        <div class="clinico-numero"><strong>{{ $totais['criancas'] }}</strong><span>crianças acompanhadas</span></div>
        <div class="clinico-numero"><strong>{{ $totais['planosAtivos'] }}</strong><span>planos ativos sob sua responsabilidade</span></div>
        <div class="clinico-numero"><strong>{{ $totais['registros30'] }}</strong><span>registros no diário (30 dias)</span></div>
        <div class="clinico-numero"><strong>{{ $totais['praticasCasa30'] }}</strong><span>práticas em casa relatadas (30 dias)</span></div>
    </div>

    @if ($semRegistro->isNotEmpty())
        <div class="clinico-aviso atencao">
            <strong>Sem registro há mais de {{ $diasSemRegistro }} dias:</strong>
            @foreach ($semRegistro as $crianca)
                <a href="{{ route('criancas.show', $crianca) }}">{{ $crianca->nome }}</a>@if (! $loop->last), @endif
            @endforeach
        </div>
    @endif

    <div class="clinico-grid lateral">
        <section class="clinico-card">
            <h2>Minhas crianças <small><a href="{{ route('criancas.index') }}">ver todas</a></small></h2>

            @if ($criancas->isEmpty())
                <p class="clinico-vazio">Você ainda não acompanha nenhuma criança.
                    <a href="{{ route('criancas.create') }}">Cadastrar a primeira</a>.</p>
            @else
                <table class="clinico-tabela">
                    <thead><tr><th>Criança</th><th>Plano ativo</th><th>Último registro</th></tr></thead>
                    <tbody>
                        @foreach ($criancas as $crianca)
                            <tr>
                                <td data-rotulo="Criança"><a href="{{ route('criancas.show', $crianca) }}">{{ $crianca->nome }}</a>
                                    <div class="meta" style="font-size:12px;color:var(--muted);">{{ $crianca->idade() }} anos</div></td>
                                <td data-rotulo="Plano ativo">
                                    @if ($plano = $crianca->planos->first())
                                        <a href="{{ route('planos.show', $plano) }}">{{ $plano->tipo_dificuldade }}</a>
                                    @else
                                        <span class="internal-badge neutral">sem plano ativo</span>
                                    @endif
                                </td>
                                <td data-rotulo="Último registro">
                                    {{ $crianca->evolucoes_max_data_registro ? \Illuminate\Support\Carbon::parse($crianca->evolucoes_max_data_registro)->format('d/m/Y') : '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="clinico-card">
            <h2>Comentários de colegas</h2>
            @forelse ($comentarios as $comentario)
                <div class="clinico-comentario">
                    <div class="autor"><strong>{{ $comentario->autor->usuario->name }}</strong> em
                        <a href="{{ route('planos.show', $comentario->plano) }}#comentarios">{{ $comentario->plano->crianca->nome }}</a>
                        · {{ \App\Support\FusoHorario::formatar($comentario->data_hora) }}</div>
                    <p>{{ \Illuminate\Support\Str::limit($comentario->comentario, 140) }}</p>
                </div>
            @empty
                <p class="clinico-vazio">Nenhum comentário de colegas ainda.</p>
            @endforelse
        </section>
    </div>

</x-layouts.app>
