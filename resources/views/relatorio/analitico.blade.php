{{--
    Analítico em página inteira: o mesmo conteúdo do painel lateral, aberto
    por link direto, em nova aba ou sem JavaScript. Bom para compartilhar
    um recorte com a equipe ou imprimir.
--}}
<x-layouts.app :titulo="'Analítico · '.$a->titulo"
               :trilha="[['Relatórios', route('relatorios.index', array_filter(['periodo' => $a->dias, 'fonoaudiologo' => $a->fonoFiltro]))], [$a->titulo]]"
               :js="['resources/js/relatorio/relatorio.js']">

    <div class="clinico-cabecalho nao-imprimir">
        <div>
            <h1>Analítico</h1>
            <p>Gerado em {{ \App\Support\FusoHorario::formatar(now()) }}</p>
        </div>
        <div class="clinico-acoes">
            <a href="{{ $a->urlExportacao() }}" class="clinico-btn secundario" data-sem-carregamento><i class="bi bi-download" aria-hidden="true"></i> Exportar CSV</a>
            <button type="button" class="clinico-btn secundario" data-imprimir><i class="bi bi-printer" aria-hidden="true"></i> Imprimir</button>
        </div>
    </div>

    <section class="clinico-card">
        @include('relatorio._analitico')
    </section>

    @include('relatorio._gaveta')

</x-layouts.app>
