{{--
    Gráfico de barras empilhadas: registros por semana (sessão x casa).
    Feito só com HTML/CSS (sem biblioteca de gráficos nova). Para leitores de
    tela, os mesmos números vão numa tabela (visualmente oculta).
    Parâmetro: $semanas = IndicadoresClinicos::atividadeSemanal(...).
--}}
@php
    $maximo = max(1, collect($semanas)->max(fn ($s) => $s['sessoes'] + $s['casa']));
    $total = collect($semanas)->sum(fn ($s) => $s['sessoes'] + $s['casa']);
@endphp
<figure class="grafico-semanal" aria-hidden="true">
    <div class="grafico-barras">
        @foreach ($semanas as $semana)
            @php $soma = $semana['sessoes'] + $semana['casa']; @endphp
            <div class="grafico-coluna" title="Semana de {{ $semana['inicio']->format('d/m') }}: {{ $semana['sessoes'] }} sessão(ões), {{ $semana['casa'] }} prática(s) em casa">
                <span class="grafico-valor">{{ $soma ?: '' }}</span>
                <div class="grafico-pilha" style="height: {{ round(100 * $soma / $maximo) }}%;">
                    @if ($semana['casa']) <span class="casa" style="flex: {{ $semana['casa'] }};"></span> @endif
                    @if ($semana['sessoes']) <span class="sessao" style="flex: {{ $semana['sessoes'] }};"></span> @endif
                </div>
                <span class="grafico-rotulo">{{ $semana['inicio']->format('d/m') }}</span>
            </div>
        @endforeach
    </div>
    <figcaption><span class="legenda sessao"></span> sessões <span class="legenda casa"></span> práticas em casa · semanas iniciadas em</figcaption>
</figure>
@if ($total === 0)
    <p class="dica-pequena" style="margin-top:0;">Nenhum registro nesse período.</p>
@endif
<table class="visualmente-oculto">
    <caption>Registros por semana</caption>
    <thead><tr><th>Semana de</th><th>Sessões</th><th>Práticas em casa</th></tr></thead>
    <tbody>
        @foreach ($semanas as $semana)
            <tr><td>{{ $semana['inicio']->format('d/m/Y') }}</td><td>{{ $semana['sessoes'] }}</td><td>{{ $semana['casa'] }}</td></tr>
        @endforeach
    </tbody>
</table>
