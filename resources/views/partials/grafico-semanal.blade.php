{{--
    Gráfico de barras empilhadas: registros por período (sessão x casa).
    Feito só com HTML/CSS (sem biblioteca de gráficos nova).

    Parâmetros:
      $semanas  lista de ['sessoes', 'casa'] e, opcionalmente:
                'inicio' (Carbon, semana) ou 'rotulo'/'titulo' prontos,
                'link' (endereço do analítico daquela barra).
      $link     (opcional) closure que recebe a linha e devolve o endereço
                do analítico — usada quando a série não traz 'link'.
      $altura   (opcional) 'compacto' para o painel lateral.

    Acessibilidade: com barras clicáveis, cada barra é um link com o resumo
    falado (aria-label); sem clique, o desenho é decorativo e os números vão
    numa tabela visualmente oculta. Ao passar o mouse ou focar com o teclado,
    uma dica mostra os números da barra.
--}}
@php
    $fazerLink = $link ?? null;
    $linhas = collect($semanas)->map(function ($s) use ($fazerLink) {
        $s['rotulo'] ??= $s['inicio']->format('d/m');
        $s['titulo'] ??= 'Semana de '.$s['inicio']->format('d/m');
        $s['link'] ??= $fazerLink ? $fazerLink($s) : null;
        $s['total'] = $s['sessoes'] + $s['casa'];

        return $s;
    });
    $maximo = max(1, $linhas->max('total'));
    $total = $linhas->sum('total');
    $clicavel = $linhas->contains(fn ($s) => $s['link']);
    // Muitas barras (ex.: 26 semanas): mostra só um rótulo a cada N para não encavalar.
    $saltoRotulo = $linhas->count() > 14 ? 2 : 1;
@endphp
<figure @class(['grafico-semanal', 'compacto' => ($altura ?? null) === 'compacto', 'clicavel' => $clicavel]) @unless ($clicavel) aria-hidden="true" @endunless>
    <div class="grafico-barras">
        @foreach ($linhas as $linha)
            @php
                $resumo = $linha['titulo'].': '.$linha['sessoes'].' '.($linha['sessoes'] === 1 ? 'sessão' : 'sessões').', '.$linha['casa'].' '.($linha['casa'] === 1 ? 'prática' : 'práticas').' em casa';
                $tag = $linha['link'] ? 'a' : 'div';
            @endphp
            <{{ $tag }} class="grafico-coluna"
                @if ($linha['link']) href="{{ $linha['link'] }}" data-analitico aria-label="{{ $resumo }}. Abrir analítico." @endif>
                <span class="grafico-valor" aria-hidden="true">{{ $linha['total'] ?: '' }}</span>
                <span class="grafico-pilha" style="height: {{ round(100 * $linha['total'] / $maximo) }}%;" aria-hidden="true">
                    @if ($linha['casa']) <span class="casa" style="flex: {{ $linha['casa'] }};"></span> @endif
                    @if ($linha['sessoes']) <span class="sessao" style="flex: {{ $linha['sessoes'] }};"></span> @endif
                </span>
                <span class="grafico-rotulo" aria-hidden="true">{{ $loop->index % $saltoRotulo === 0 ? $linha['rotulo'] : '' }}</span>
                <span class="grafico-dica" role="presentation" aria-hidden="true">
                    <strong>{{ $linha['titulo'] }}</strong>
                    <span><i class="legenda sessao"></i> Sessões <b>{{ $linha['sessoes'] }}</b></span>
                    <span><i class="legenda casa"></i> Em casa <b>{{ $linha['casa'] }}</b></span>
                    @if ($linha['link']) <em><i class="bi bi-cursor" aria-hidden="true"></i> clique para detalhar</em> @endif
                </span>
            </{{ $tag }}>
        @endforeach
    </div>
    <figcaption aria-hidden="true"><span class="legenda sessao"></span> sessões <span class="legenda casa"></span> práticas em casa
        @if ($clicavel) · <i class="bi bi-hand-index" aria-hidden="true"></i> clique numa barra para ver o analítico @endif</figcaption>
</figure>
@if ($total === 0)
    <p class="dica-pequena" style="margin-top:0;">Nenhum registro nesse período.</p>
@endif
@unless ($clicavel)
    {{-- O div oculto (com overflow:hidden) recorta a tabela: uma tabela ignora width:1px e alargaria a página no celular. --}}
    <div class="visualmente-oculto">
        <table>
            <caption>Registros por período</caption>
            <thead><tr><th>Período</th><th>Sessões</th><th>Práticas em casa</th></tr></thead>
            <tbody>
                @foreach ($linhas as $linha)
                    <tr><td>{{ $linha['titulo'] }}</td><td>{{ $linha['sessoes'] }}</td><td>{{ $linha['casa'] }}</td></tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endunless
