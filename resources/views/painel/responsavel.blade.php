{{--
    Painel do Responsável Legal — pensado PRIMEIRO para o celular, que é onde a
    família pratica com a criança. Para cada criança:
    1. os exercícios do plano, com instruções e vídeo, sem sair da página;
    2. "Registrar a prática de hoje" em poucos toques (alvos de toque grandes);
    3. quantas práticas foram feitas na semana e o link para a evolução completa.
    Linguagem simples, sem termos técnicos (ex.: "diário de evolução" vira
    "como a criança está indo").
--}}
<x-layouts.app titulo="Painel" :js="['resources/js/registro-evolucao/formulario.js']">

    <div class="clinico-cabecalho">
        <div>
            <h1>Olá, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}.</h1>
            <p>{{ $criancas->count() > 1 ? 'Os exercícios de cada criança para praticar em casa.' : 'Os exercícios para praticar em casa.' }}</p>
        </div>
    </div>

    @if ($criancas->isEmpty())
        <section class="clinico-card">
            <x-estado-vazio icone="bi-person-heart" titulo="Nenhuma criança ligada à sua conta ainda"
                texto="Quando o fonoaudiólogo cadastrar a criança com o seu e-mail, você recebe um convite e os exercícios aparecem aqui." />
        </section>
    @endif

    @foreach ($criancas as $crianca)
        @php
            $plano = $crianca->planos->first();
            $iniciais = collect(explode(' ', $crianca->nome))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
        @endphp
        <section class="clinico-card familia-crianca" aria-labelledby="crianca-{{ $crianca->id }}">
            <header class="familia-cabecalho">
                <span class="ficha-avatar" aria-hidden="true">{{ mb_strtoupper($iniciais) }}</span>
                <div>
                    <h2 id="crianca-{{ $crianca->id }}">{{ $crianca->nome }}</h2>
                    <p>{{ $crianca->idade() }} anos
                        @if ($plano) · com {{ $plano->fonoaudiologoResponsavel->usuario->name }} @endif</p>
                </div>
                <div class="familia-semana" title="Práticas em casa registradas nesta semana">
                    <strong>{{ $crianca->praticas_semana }}</strong>
                    <span>{{ $crianca->praticas_semana === 1 ? 'prática' : 'práticas' }}<br>nesta semana</span>
                </div>
            </header>

            @if ($plano && $plano->metasAcompanhadas->isNotEmpty())
                {{-- Progresso das metas: ver o avanço motiva a continuar praticando. Só leitura para a família. --}}
                @php $metasAtingidas = $plano->metasAcompanhadas->filter->atingida()->count(); @endphp
                <details class="familia-metas">
                    <summary><i class="bi bi-flag" aria-hidden="true"></i>
                        <span>Metas do tratamento: <strong>{{ $metasAtingidas }} de {{ $plano->metasAcompanhadas->count() }}</strong> {{ $metasAtingidas === 1 ? 'atingida' : 'atingidas' }}</span>
                        <i class="bi bi-chevron-down familia-seta" aria-hidden="true"></i></summary>
                    @include('plano-terapeutico._metas', ['plano' => $plano])
                </details>
            @endif

            @if (! $plano)
                <x-estado-vazio icone="bi-hourglass-split" titulo="O plano ainda está sendo preparado"
                    texto="Assim que o fonoaudiólogo definir os exercícios, eles aparecem aqui." />
            @elseif ($plano->atribuicoes->isEmpty())
                <x-estado-vazio icone="bi-collection-play" titulo="Ainda não há exercícios para casa"
                    texto="O fonoaudiólogo vai incluir os exercícios no plano. Volte em breve." />
            @else
                <h3 class="familia-titulo"><i class="bi bi-collection-play" aria-hidden="true"></i> Exercícios para praticar</h3>
                <div class="familia-exercicios">
                    @foreach ($plano->atribuicoes as $atribuicao)
                        @php $exercicio = $atribuicao->exercicio; $video = $exercicio->videos->first(); @endphp
                        <details class="familia-exercicio">
                            <summary>
                                <span class="clinico-fonema">{{ $exercicio->fonema }}</span>
                                <strong>{{ $exercicio->nome }}</strong>
                                @if ($video) <i class="bi bi-play-circle-fill familia-tem-video" aria-label="tem vídeo"></i> @endif
                                <i class="bi bi-chevron-down familia-seta" aria-hidden="true"></i>
                            </summary>
                            @if ($atribuicao->observacao_profissional)
                                <p class="exercicio-orientacao"><i class="bi bi-chat-square-quote" aria-hidden="true"></i> {{ $atribuicao->observacao_profissional }}</p>
                            @endif
                            <p class="exercicio-instrucoes">{{ $exercicio->instrucoes }}</p>
                            @if ($video)
                                <video controls preload="none" playsinline src="{{ route('videos.show', $video) }}" aria-label="Vídeo: {{ $video->titulo }}"></video>
                            @endif
                        </details>
                    @endforeach
                </div>

                <h3 class="familia-titulo"><i class="bi bi-house-heart" aria-hidden="true"></i> Prática de hoje</h3>
                @if ($crianca->registrouHoje)
                    <div class="clinico-aviso sucesso familia-feito"><i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                        Prática de hoje registrada. Obrigado! Se fizerem de novo, dá para registrar outra vez abaixo.</div>
                @endif
                <form method="POST" action="{{ route('planos.evolucoes.store', $plano) }}" class="clinico-form familia-form">
                    @csrf
                    <input type="hidden" name="data_registro" value="{{ now()->toDateString() }}">
                    <fieldset class="familia-checklist">
                        <legend>O que vocês praticaram hoje?</legend>
                        @foreach ($plano->atribuicoes as $atribuicao)
                            @php $id = $atribuicao->exercicio_id; $campo = "c{$crianca->id}-e{$id}"; @endphp
                            <div class="item">
                                <label for="{{ $campo }}-feito">
                                    <input type="checkbox" id="{{ $campo }}-feito" name="exercicios[{{ $id }}][feito]" value="1" data-feito>
                                    {{ $atribuicao->exercicio->nome }}
                                </label>
                                <label for="{{ $campo }}-correto" class="correto">
                                    <input type="checkbox" id="{{ $campo }}-correto" name="exercicios[{{ $id }}][correto]" value="1" data-correto>
                                    <span>Conseguiu fazer certinho</span>
                                </label>
                            </div>
                        @endforeach
                    </fieldset>
                    <div class="clinico-campo">
                        <label for="obs-{{ $crianca->id }}">Como foi? <span class="opcional">(opcional)</span></label>
                        <textarea id="obs-{{ $crianca->id }}" name="observacoes" maxlength="2000" rows="2"
                                  placeholder="Ex.: fez brincando, cansou depois de 5 minutos."></textarea>
                    </div>
                    <button type="submit" class="clinico-btn ambar familia-salvar" data-carregando="Salvando…">
                        <i class="bi bi-check2-circle" aria-hidden="true"></i> Salvar a prática de hoje</button>
                </form>
            @endif

            <a href="{{ route('criancas.show', $crianca) }}#aba-evolucao" class="familia-link">
                <i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Ver como {{ \Illuminate\Support\Str::of($crianca->nome)->before(' ') }} está indo
                <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
        </section>
    @endforeach

</x-layouts.app>
