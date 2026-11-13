{{--
    Página de UM plano terapêutico. O dia a dia acontece na ficha da criança
    (abas); esta página serve para consultar planos anteriores (pausados ou
    concluídos) com o histórico completo deles. Usa as mesmas partes da ficha
    (_lista, _discussao, _formulario, _diario), sem duplicar código.
--}}
@php $ehPlanoAtual = $plano->status === 'ativo'; @endphp
<x-layouts.app titulo="Plano terapêutico" :js="['resources/js/registro-evolucao/formulario.js']"
    :trilha="[['Minhas crianças', route('criancas.index')], [$plano->crianca->nome, route('criancas.show', $plano->crianca)], ['Plano: '.$plano->tipo_dificuldade]]">

    <div class="clinico-cabecalho">
        <div>
            <h1>{{ $plano->tipo_dificuldade }}</h1>
            <p>{{ $plano->crianca->nome }} · responsável: {{ $plano->fonoaudiologoResponsavel->usuario->name }}
               · criado em {{ $plano->data_criacao->format('d/m/Y') }}
               @if ($plano->data_atualizacao) · atualizado em {{ $plano->data_atualizacao->format('d/m/Y') }} @endif
            </p>
        </div>
        <div class="clinico-acoes">
            @include('plano-terapeutico._status', ['status' => $plano->status])
            <a href="{{ route('criancas.show', $plano->crianca) }}#aba-plano" class="clinico-btn secundario"><i class="bi bi-arrow-left" aria-hidden="true"></i> Ficha da criança</a>
            @can('update', $plano)
                <a href="{{ route('planos.edit', $plano) }}" class="clinico-btn secundario"><i class="bi bi-pencil" aria-hidden="true"></i> Editar plano</a>
            @endcan
        </div>
    </div>

    @unless ($ehPlanoAtual)
        <div class="clinico-aviso"><i class="bi bi-archive" aria-hidden="true"></i>
            Este plano está {{ $plano->status === 'pausado' ? 'pausado' : 'concluído' }}: é histórico e não recebe novos registros no diário.</div>
    @endunless

    <div class="clinico-grid lateral">
        <div class="clinico-coluna">
            <section class="clinico-card">
                <h2><span><i class="bi bi-journal-medical" aria-hidden="true"></i> Plano</span></h2>
                <dl class="clinico-dados" style="margin-bottom:12px;">
                    <dt>Fonemas-alvo</dt><dd><span class="clinico-fonema">{{ $plano->fonemas_alvo }}</span></dd>
                </dl>
                <h3 class="subtitulo">Metas</h3>
                @include('plano-terapeutico._metas', ['plano' => $plano])
            </section>

            <section class="clinico-card">
                <h2><span><i class="bi bi-collection-play" aria-hidden="true"></i> Exercícios do plano</span><small>{{ $plano->atribuicoes->count() }}</small></h2>
                @include('plano-exercicio._lista', ['plano' => $plano, 'disponiveis' => $disponiveis])
            </section>

            @if (auth()->user()->can('registrarSessao', $plano) || auth()->user()->can('registrarPraticaEmCasa', $plano))
                <section class="clinico-card">
                    <h2><span><i class="bi bi-journal-plus" aria-hidden="true"></i> Registrar no diário</span></h2>
                    @include('registro-evolucao._formulario', ['plano' => $plano])
                </section>
            @endif

            <section class="clinico-card">
                <h2><span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Histórico deste plano</span><small>últimos 20 registros</small></h2>
                @include('registro-evolucao._diario', ['evolucoes' => $evolucoes, 'mostrarPlano' => false])
            </section>
        </div>

        @if ($comentarios !== null)
            <section class="clinico-card" id="comentarios">
                <h2><span><i class="bi bi-chat-left-text" aria-hidden="true"></i> Discussão do caso</span><small>{{ $comentarios->count() }}</small></h2>
                @include('comentario-plano._discussao', ['plano' => $plano, 'comentarios' => $comentarios])
            </section>
        @endif
    </div>

</x-layouts.app>
