{{--
    Painel do fonoaudiólogo: o que importa no dia a dia, em ordem de prioridade.
    1. Números do momento (clicáveis); 2. o que precisa de atenção hoje;
    3. últimas evoluções e comentários novos; 4. atalho para cada criança.
    Tudo filtrado por Crianca::visiveisPara (só os casos dele).
--}}
<x-layouts.app titulo="Painel">

    <div class="clinico-cabecalho">
        <div>
            <h1>Olá, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}.</h1>
            <p>{{ ucfirst(now()->timezone(config('ecoa.fuso_exibicao'))->locale('pt_BR')->translatedFormat('l, d \d\e F')) }}
               @if ($comentariosNovos) · <strong>{{ $comentariosNovos }} {{ $comentariosNovos === 1 ? 'comentário novo' : 'comentários novos' }}</strong> desde o seu último acesso @endif
            </p>
            @if ($semRegistro->isNotEmpty())
                {{-- Alerta de acompanhamento: aparece logo no topo, antes dos números. --}}
                <p class="alerta-sem-registro" role="status">
                    <i class="bi bi-alarm" aria-hidden="true"></i>
                    <strong>{{ $semRegistro->count() }} {{ $semRegistro->count() === 1 ? 'criança está' : 'crianças estão' }} há mais de {{ $diasSemRegistro }} dias sem registro no diário.</strong>
                    <a href="#precisam-de-atencao">Ver quais</a>
                </p>
            @endif
        </div>
        <div class="clinico-acoes">
            <a href="{{ route('exercicios.index') }}" class="clinico-btn secundario"><i class="bi bi-collection-play" aria-hidden="true"></i> Biblioteca</a>
            <a href="{{ route('criancas.create') }}" class="clinico-btn ambar"><i class="bi bi-person-plus" aria-hidden="true"></i> Cadastrar criança</a>
        </div>
    </div>

    @if ($criancas->isEmpty())
        <section class="clinico-card">
            <x-estado-vazio icone="bi-people" titulo="Nenhuma criança cadastrada ainda"
                texto="Comece cadastrando uma criança. Você se torna o fonoaudiólogo responsável pelo caso e o responsável legal recebe um convite para acompanhar os exercícios em casa.">
                <a href="{{ route('criancas.create') }}" class="clinico-btn ambar"><i class="bi bi-person-plus" aria-hidden="true"></i> Cadastrar a primeira criança</a>
                <a href="{{ route('exercicios.index') }}" class="clinico-btn secundario">Conhecer a biblioteca</a>
            </x-estado-vazio>
        </section>
    @else
        <div class="clinico-numeros">
            <a class="clinico-numero" href="{{ route('criancas.index') }}"><strong>{{ $totais['criancas'] }}</strong><span><i class="bi bi-people" aria-hidden="true"></i> crianças atendidas</span></a>
            <a class="clinico-numero" href="{{ route('criancas.index') }}"><strong>{{ $totais['planosAtivos'] }}</strong><span><i class="bi bi-journal-medical" aria-hidden="true"></i> planos ativos sob sua responsabilidade</span></a>
            <div class="clinico-numero"><strong>{{ $totais['sessoes30'] }}</strong><span><i class="bi bi-person-video3" aria-hidden="true"></i> sessões registradas (30 dias)</span></div>
            <div class="clinico-numero"><strong>{{ $totais['praticasCasa30'] }}</strong><span><i class="bi bi-house-heart" aria-hidden="true"></i> práticas em casa relatadas (30 dias)</span></div>
        </div>

        @if ($semRegistro->isNotEmpty() || $semPlano->isNotEmpty())
            <section class="clinico-card atencao-card" id="precisam-de-atencao">
                <h2><span><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Precisam de atenção</span></h2>
                <ul class="clinico-lista">
                    @foreach ($semRegistro as $crianca)
                        <li>
                            <div><a href="{{ route('criancas.show', $crianca) }}">{{ $crianca->nome }}</a>
                                <div class="meta">
                                    <span class="internal-badge warning">{{ $crianca->dias_sem_registro }} dias</span>
                                    {{ $crianca->evolucoes_max_data_registro
                                        ? 'sem registro no diário (último em '.\Illuminate\Support\Carbon::parse($crianca->evolucoes_max_data_registro)->format('d/m/Y').')'
                                        : 'de plano ativo sem nenhum registro no diário' }}
                                </div></div>
                            <a href="{{ route('criancas.show', $crianca) }}#aba-evolucao" class="clinico-btn secundario pequeno"><i class="bi bi-journal-plus" aria-hidden="true"></i> Registrar</a>
                        </li>
                    @endforeach
                    @foreach ($semPlano as $crianca)
                        <li>
                            <div><a href="{{ route('criancas.show', $crianca) }}">{{ $crianca->nome }}</a>
                                <div class="meta">Sem plano terapêutico ativo</div></div>
                            <a href="{{ route('criancas.show', $crianca) }}#aba-plano" class="clinico-btn secundario pequeno"><i class="bi bi-journal-plus" aria-hidden="true"></i> Ver plano</a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="clinico-grid">
            <section class="clinico-card">
                <h2><span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Últimas evoluções registradas</span></h2>
                @if ($ultimasEvolucoes->isEmpty())
                    <x-estado-vazio icone="bi-journal" titulo="Nenhum registro ainda" texto="Abra a ficha de uma criança e registre a primeira sessão." />
                @else
                    <ul class="clinico-lista">
                        @foreach ($ultimasEvolucoes as $registro)
                            <li>
                                <div>
                                    <a href="{{ route('criancas.show', $registro->crianca) }}#aba-evolucao">{{ $registro->crianca->nome }}</a>
                                    <div class="meta">{{ $registro->data_registro->format('d/m/Y') }} · por {{ $registro->relator_id === $usuario->id ? 'você' : ($registro->relator?->name ?? 'conta removida') }}</div>
                                </div>
                                @if ($registro->origem === App\Models\RegistroEvolucao::ORIGEM_CASA)
                                    <span class="internal-badge warning">em casa</span>
                                @else
                                    <span class="internal-badge success">sessão</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="clinico-card">
                <h2><span><i class="bi bi-chat-left-text" aria-hidden="true"></i> Comentários nos planos</span>
                    @if ($comentariosNovos) <span class="internal-badge warning">{{ $comentariosNovos }} novo(s)</span> @endif</h2>
                @forelse ($comentarios as $comentario)
                    <div @class(['clinico-comentario', 'novo' => $comentario->novo])>
                        <div class="autor">
                            @if ($comentario->novo) <span class="ponto-novo" title="Novo desde o seu último acesso"></span><span class="visualmente-oculto">Novo:</span> @endif
                            <strong>{{ $comentario->autor->usuario->name }}</strong> em
                            <a href="{{ route('criancas.show', $comentario->plano->crianca) }}#aba-plano">{{ $comentario->plano->crianca->nome }}</a>
                            · {{ \App\Support\FusoHorario::formatar($comentario->data_hora) }}
                        </div>
                        <p>{{ \Illuminate\Support\Str::limit($comentario->comentario, 140) }}</p>
                    </div>
                @empty
                    <x-estado-vazio icone="bi-chat-left-text" titulo="Nenhum comentário de colegas"
                        texto="Quando um colega comentar em um plano que você acompanha, ele aparece aqui." />
                @endforelse
            </section>
        </div>

        <section class="clinico-card">
            <h2><span><i class="bi bi-people" aria-hidden="true"></i> Minhas crianças</span><small><a href="{{ route('criancas.index') }}">ver todas</a></small></h2>
            <div class="criancas-atalhos">
                @foreach ($criancas as $crianca)
                    <a href="{{ route('criancas.show', $crianca) }}" class="crianca-atalho">
                        <span class="ficha-avatar pequeno" aria-hidden="true">{{ mb_strtoupper(collect(explode(' ', $crianca->nome))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('')) }}</span>
                        <span><strong>{{ $crianca->nome }}</strong>
                            <small>{{ $crianca->idade() }} anos · {{ $crianca->planos->first()?->tipo_dificuldade ?? 'sem plano ativo' }}</small></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

</x-layouts.app>
