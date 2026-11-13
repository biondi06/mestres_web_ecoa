{{--
    Ficha da criança: o centro do trabalho do fonoaudiólogo.

    Tudo do caso fica em ABAS na mesma página (Visão geral, Plano, Exercícios,
    Evolução), em vez de listas separadas: abrir a criança e registrar uma
    sessão leva 2 cliques, e depois de cada ação a pessoa volta para a mesma aba.

    Sem JavaScript, as abas aparecem empilhadas (todas visíveis), então nada
    fica inacessível. Cada bloco de escrita aparece só se a Policy permitir.
--}}
@php
    $podeRegistrar = $planoAtual && (auth()->user()->can('registrarSessao', $planoAtual) || auth()->user()->can('registrarPraticaEmCasa', $planoAtual));
    $iniciais = collect(explode(' ', $crianca->nome))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    $diasSemRegistro = $ultimaEvolucao ? (int) $ultimaEvolucao->data_registro->diffInDays(now()) : null;
    $abaInicial = old('_aba', request('aba', 'visao'));
@endphp
<x-layouts.app :titulo="$crianca->nome" :js="['resources/js/crianca/ficha.js', 'resources/js/registro-evolucao/formulario.js']"
    :trilha="[[auth()->user()->temPerfil(App\Enums\Perfil::CoordenadorClinico) ? 'Pacientes' : 'Minhas crianças', route('criancas.index')], [$crianca->nome]]">

    {{-- Cabeçalho da ficha --}}
    <div class="ficha-cabecalho">
        <span class="ficha-avatar" aria-hidden="true">{{ mb_strtoupper($iniciais) }}</span>
        <div class="ficha-identificacao">
            <h1>{{ $crianca->nome }}</h1>
            <p>
                <span><i class="bi bi-cake2" aria-hidden="true"></i> {{ $crianca->idade() }} anos ({{ $crianca->data_nascimento->format('d/m/Y') }})</span>
                @if ($planoAtual)
                    <span>@include('plano-terapeutico._status', ['status' => $planoAtual->status]) {{ $planoAtual->tipo_dificuldade }}</span>
                @endif
                @if ($papel)
                    <span><i class="bi bi-person-check" aria-hidden="true"></i> Você é {{ $papel === 'responsavel' ? 'responsável pelo caso' : 'colaborador(a)' }}</span>
                @endif
            </p>
        </div>
        <div class="clinico-acoes">
            @if ($podeRegistrar)
                <a href="#aba-evolucao" class="clinico-btn ambar" data-ir-para-aba="evolucao" data-focar="#data_registro">
                    <i class="bi bi-journal-plus" aria-hidden="true"></i> Registrar {{ auth()->user()->can('registrarSessao', $planoAtual) ? 'sessão' : 'prática em casa' }}
                </a>
            @endif
            @can('update', $crianca)
                <a href="{{ route('criancas.edit', $crianca) }}" class="clinico-btn secundario"><i class="bi bi-pencil" aria-hidden="true"></i> Editar dados</a>
            @endcan
        </div>
    </div>

    {{-- Abas (padrão WAI-ARIA "tabs": setas trocam de aba, Home/End vão às pontas) --}}
    <div class="abas" data-aba-inicial="{{ $abaInicial }}">
        <div class="abas-lista" role="tablist" aria-label="Seções da ficha">
            <button type="button" role="tab" id="tab-visao" aria-controls="aba-visao" data-aba="visao">
                <i class="bi bi-grid" aria-hidden="true"></i> Visão geral</button>
            <button type="button" role="tab" id="tab-plano" aria-controls="aba-plano" data-aba="plano">
                <i class="bi bi-journal-medical" aria-hidden="true"></i> Plano</button>
            <button type="button" role="tab" id="tab-exercicios" aria-controls="aba-exercicios" data-aba="exercicios">
                <i class="bi bi-collection-play" aria-hidden="true"></i> Exercícios
                <span class="abas-contador">{{ $planoAtual?->atribuicoes->count() ?? 0 }}</span></button>
            <button type="button" role="tab" id="tab-evolucao" aria-controls="aba-evolucao" data-aba="evolucao">
                <i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Evolução
                <span class="abas-contador">{{ $evolucoes->total() }}</span></button>
        </div>

        {{-- ======================= VISÃO GERAL ======================= --}}
        <section class="aba-painel" role="tabpanel" id="aba-visao" aria-labelledby="tab-visao" tabindex="0">
            @if ($planoAtual && $planoAtual->status === 'ativo' && ($diasSemRegistro === null || $diasSemRegistro > 14))
                <div class="clinico-aviso atencao"><i class="bi bi-clock-history" aria-hidden="true"></i>
                    {{ $diasSemRegistro === null ? 'Nenhum registro no diário ainda.' : "Sem registro no diário há {$diasSemRegistro} dias." }}
                    @if ($podeRegistrar) <a href="#aba-evolucao" data-ir-para-aba="evolucao" data-focar="#data_registro">Registrar agora</a>@endif
                </div>
            @endif

            <div class="resumo-ficha">
                <a href="#aba-plano" data-ir-para-aba="plano" class="resumo-item">
                    <span class="resumo-rotulo"><i class="bi bi-journal-medical" aria-hidden="true"></i> Plano atual</span>
                    <strong>{{ $planoAtual?->tipo_dificuldade ?? 'Sem plano' }}</strong>
                    <span class="resumo-detalhe">{{ $planoAtual ? 'Fonemas: '.$planoAtual->fonemas_alvo : 'Crie o primeiro plano' }}</span>
                </a>
                <a href="#aba-exercicios" data-ir-para-aba="exercicios" class="resumo-item">
                    <span class="resumo-rotulo"><i class="bi bi-collection-play" aria-hidden="true"></i> Exercícios</span>
                    <strong>{{ $planoAtual?->atribuicoes->count() ?? 0 }}</strong>
                    <span class="resumo-detalhe">atribuídos no plano atual</span>
                </a>
                <a href="#aba-evolucao" data-ir-para-aba="evolucao" class="resumo-item">
                    <span class="resumo-rotulo"><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Último registro</span>
                    <strong>{{ $ultimaEvolucao?->data_registro->format('d/m/Y') ?? '—' }}</strong>
                    <span class="resumo-detalhe">{{ $ultimaEvolucao ? ($ultimaEvolucao->origem === 'casa' ? 'prática em casa' : 'sessão clínica') : 'nenhum registro' }}</span>
                </a>
            </div>

            <section class="clinico-card">
                <h2><span><i class="bi bi-bar-chart" aria-hidden="true"></i> Atividade nas últimas 8 semanas</span></h2>
                @include('partials.grafico-semanal', ['semanas' => $semanas])
            </section>

            <div class="clinico-grid">
                <section class="clinico-card">
                    <h2><span><i class="bi bi-people" aria-hidden="true"></i> Equipe do caso</span></h2>
                    <ul class="clinico-lista">
                        @foreach ($crianca->fonoaudiologos as $fono)
                            <li>
                                <div>
                                    {{ $fono->usuario->name }}
                                    <div class="meta">{{ $fono->pivot->papel === 'responsavel' ? 'Responsável pelo caso' : 'Colaborador(a)' }}
                                        @if ($fono->especialidade) · {{ $fono->especialidade }} @endif</div>
                                </div>
                                @can('vincularColega', $crianca)
                                    @if ($fono->pivot->papel === 'colaborador')
                                        <form method="POST" action="{{ route('criancas.desvincular', [$crianca, $fono->id]) }}"
                                              data-confirmar="{{ $fono->usuario->name }} deixará de ver este caso e de comentar no plano."
                                              data-confirmar-titulo="Remover da equipe?" data-confirmar-botao="Remover da equipe">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="clinico-btn perigo pequeno" aria-label="Remover {{ $fono->usuario->name }} da equipe"><i class="bi bi-person-dash" aria-hidden="true"></i></button>
                                        </form>
                                    @endif
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                    @can('vincularColega', $crianca)
                        <form method="POST" action="{{ route('criancas.vincular', $crianca) }}" class="clinico-form linha-unica" style="margin-top:12px;">
                            @csrf
                            <div class="clinico-campo">
                                <label for="email">Adicionar colega fonoaudiólogo</label>
                                <input type="email" id="email" name="email" placeholder="e-mail da conta do colega" required>
                                @error('email') <div class="campo-erro">{{ $message }}</div> @enderror
                            </div>
                            <button type="submit" class="clinico-btn secundario"><i class="bi bi-person-plus" aria-hidden="true"></i> Adicionar</button>
                        </form>
                    @endcan
                </section>

                <section class="clinico-card">
                    <h2><span><i class="bi bi-person-heart" aria-hidden="true"></i> Responsável legal</span>
                        @if ($crianca->responsavel->usuario_id)
                            <span class="internal-badge success">conta ativa</span>
                        @else
                            <span class="internal-badge warning">convite pendente</span>
                        @endif
                    </h2>
                    <dl class="clinico-dados">
                        <dt>Nome</dt><dd>{{ $crianca->responsavel->nome }}</dd>
                        <dt>E-mail</dt><dd style="overflow-wrap:anywhere;">{{ $crianca->responsavel->email }}</dd>
                        <dt>Telefone</dt><dd>{{ $crianca->responsavel->contato }}</dd>
                    </dl>
                </section>
            </div>
        </section>

        {{-- ========================== PLANO ========================== --}}
        <section class="aba-painel" role="tabpanel" id="aba-plano" aria-labelledby="tab-plano" tabindex="0">
            @if (! $planoAtual)
                <x-estado-vazio icone="bi-journal-medical" titulo="Esta criança ainda não tem plano terapêutico"
                    texto="O plano define a dificuldade, os fonemas-alvo e as metas. Com ele criado, você atribui exercícios e registra a evolução.">
                    @can('create', [App\Models\PlanoTerapeutico::class, $crianca])
                        <a href="{{ route('planos.create', $crianca) }}" class="clinico-btn ambar"><i class="bi bi-journal-plus" aria-hidden="true"></i> Criar o primeiro plano</a>
                    @endcan
                </x-estado-vazio>
            @else
                <div class="clinico-grid lateral">
                    <div class="clinico-coluna">
                        <section class="clinico-card">
                            <h2>
                                <span><i class="bi bi-journal-medical" aria-hidden="true"></i> {{ $planoAtual->tipo_dificuldade }}</span>
                                @include('plano-terapeutico._status', ['status' => $planoAtual->status])
                            </h2>
                            <dl class="clinico-dados" style="margin-bottom:12px;">
                                <dt>Fonemas-alvo</dt><dd><span class="clinico-fonema">{{ $planoAtual->fonemas_alvo }}</span></dd>
                                <dt>Responsável</dt><dd>{{ $planoAtual->fonoaudiologoResponsavel->usuario->name }}</dd>
                                <dt>Criado em</dt><dd>{{ $planoAtual->data_criacao->format('d/m/Y') }}
                                    @if ($planoAtual->data_atualizacao) · atualizado em {{ $planoAtual->data_atualizacao->format('d/m/Y') }} @endif</dd>
                            </dl>
                            <h3 class="subtitulo">Metas</h3>
                            @include('plano-terapeutico._metas', ['plano' => $planoAtual, 'aba' => 'plano'])
                            <div class="clinico-acoes" style="margin-top:14px;">
                                @can('update', $planoAtual)
                                    <a href="{{ route('planos.edit', $planoAtual) }}" class="clinico-btn secundario"><i class="bi bi-pencil" aria-hidden="true"></i> Editar plano</a>
                                @endcan
                                @if ($planoAtual->status !== 'ativo')
                                    @can('create', [App\Models\PlanoTerapeutico::class, $crianca])
                                        <a href="{{ route('planos.create', $crianca) }}" class="clinico-btn secundario"><i class="bi bi-journal-plus" aria-hidden="true"></i> Novo plano</a>
                                    @endcan
                                @endif
                            </div>
                        </section>

                        @if ($outrosPlanos->isNotEmpty())
                            <section class="clinico-card">
                                <h2><span><i class="bi bi-archive" aria-hidden="true"></i> Planos anteriores</span></h2>
                                <ul class="clinico-lista">
                                    @foreach ($outrosPlanos as $plano)
                                        <li>
                                            <div><a href="{{ route('planos.show', $plano) }}">{{ $plano->tipo_dificuldade }}</a>
                                                <div class="meta">desde {{ $plano->data_criacao->format('d/m/Y') }}</div></div>
                                            @include('plano-terapeutico._status', ['status' => $plano->status])
                                        </li>
                                    @endforeach
                                </ul>
                            </section>
                        @endif
                    </div>

                    @if ($comentarios !== null)
                        <section class="clinico-card" id="comentarios">
                            <h2><span><i class="bi bi-chat-left-text" aria-hidden="true"></i> Discussão do caso</span><small>{{ $comentarios->count() }}</small></h2>
                            @include('comentario-plano._discussao', ['plano' => $planoAtual, 'comentarios' => $comentarios, 'aba' => 'plano'])
                        </section>
                    @endif
                </div>
            @endif
        </section>

        {{-- ======================== EXERCÍCIOS ======================== --}}
        <section class="aba-painel" role="tabpanel" id="aba-exercicios" aria-labelledby="tab-exercicios" tabindex="0">
            @if (! $planoAtual)
                <x-estado-vazio icone="bi-collection-play" titulo="Crie um plano para atribuir exercícios"
                    texto="Os exercícios ficam ligados ao plano terapêutico da criança." />
            @else
                <section class="clinico-card">
                    <h2><span><i class="bi bi-collection-play" aria-hidden="true"></i> Exercícios do plano</span><small>{{ $planoAtual->tipo_dificuldade }}</small></h2>
                    @include('plano-exercicio._lista', ['plano' => $planoAtual, 'disponiveis' => $disponiveis, 'aba' => 'exercicios'])
                </section>
            @endif
        </section>

        {{-- ========================= EVOLUÇÃO ========================= --}}
        <section class="aba-painel" role="tabpanel" id="aba-evolucao" aria-labelledby="tab-evolucao" tabindex="0">
            <div @class(['clinico-grid lateral' => $podeRegistrar])>
                <section class="clinico-card">
                    <h2><span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Diário de evolução</span>
                        <small><span class="legenda sessao"></span> sessão <span class="legenda casa"></span> casa</small></h2>
                    @if ($evolucoes->isEmpty())
                        <x-estado-vazio icone="bi-journal" titulo="Nenhum registro no diário ainda"
                            :texto="$podeRegistrar ? 'Registre a primeira sessão ao lado. O histórico ajuda a ajustar o plano com base em dados, não em memória.' : 'Os registros de sessão e de prática em casa aparecem aqui.'" />
                    @else
                        @include('registro-evolucao._diario', ['evolucoes' => $evolucoes, 'mostrarPlano' => true])
                        <div class="clinico-paginacao">{{ $evolucoes->links('partials.paginacao') }}</div>
                    @endif
                </section>

                @if ($podeRegistrar)
                    <section class="clinico-card">
                        <h2><span><i class="bi bi-journal-plus" aria-hidden="true"></i> Novo registro</span></h2>
                        @include('registro-evolucao._formulario', ['plano' => $planoAtual, 'aba' => 'evolucao'])
                    </section>
                @endif
            </div>
        </section>
    </div>

</x-layouts.app>
