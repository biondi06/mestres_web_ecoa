{{--
    Conteúdo do analítico (drill-down) de um recorte do relatório.
    O mesmo partial vai no painel lateral (pedido AJAX) e na página inteira
    (relatorio/analitico.blade.php), para as duas versões nunca divergirem.

    Só números, datas e nomes: nenhuma meta ou observação clínica.
    Links com data-analitico abrem outro recorte no mesmo painel.
--}}
@php
    /** @var \App\Support\RelatorioAnalitico $a */
    $ind = $a->indicadores();
    $porExercicio = $a->porExercicio();
    $lista = $a->lista();
    $porDia = collect($a->porDiaDaSemana())->map(fn ($d) => $d + ['rotulo' => $d['dia'], 'titulo' => $d['dia'], 'link' => null])->all();
@endphp
<div class="analitico" data-analitico-conteudo
     data-titulo="{{ $a->titulo }}" data-csv="{{ $a->urlExportacao() }}" data-pagina="{{ $a->urlDe($a->tipo, $a->chave) }}">

    <header class="analitico-cabecalho">
        <span class="analitico-icone" aria-hidden="true"><i class="bi {{ $a->icone }}"></i></span>
        <div>
            <h2>{{ $a->titulo }}</h2>
            <p>{{ $a->descricao }} · {{ $a->inicio->format('d/m/Y') }} a {{ $a->fim->format('d/m/Y') }}</p>
        </div>
    </header>

    <dl class="analitico-kpis">
        <div><dt>Registros</dt><dd>{{ $ind['registros'] }}</dd></div>
        <div><dt><i class="legenda sessao" aria-hidden="true"></i>Sessões</dt><dd>{{ $ind['sessoes'] }}</dd></div>
        <div><dt><i class="legenda casa" aria-hidden="true"></i>Em casa</dt><dd>{{ $ind['casa'] }}</dd></div>
        @if ($a->tipo !== 'crianca')
            <div><dt>Crianças</dt><dd>{{ $ind['criancas'] }}</dd></div>
        @endif
        <div><dt>Exercícios feitos</dt><dd>{{ $ind['feitos'] }}</dd></div>
        <div title="Exercícios marcados como feitos corretamente, entre os praticados">
            <dt>Acerto</dt><dd>{{ $ind['acerto'] === null ? '—' : $ind['acerto'].'%' }}</dd></div>
    </dl>

    @if ($ind['registros'] === 0)
        <x-estado-vazio icone="bi-bar-chart" titulo="Nenhum registro nesse recorte"
                        texto="Tente um período maior no filtro do relatório." />
    @else
        <section class="analitico-bloco">
            <h3>{{ $a->tipo === 'semana' ? 'Dia a dia' : ($a->dias <= 90 ? 'Semana a semana' : 'Mês a mês') }}</h3>
            @include('partials.grafico-semanal', ['semanas' => $a->serie(), 'altura' => 'compacto'])
        </section>

        <div class="analitico-duplo">
            <section class="analitico-bloco">
                <h3>Exercícios e acerto</h3>
                @if ($porExercicio->isEmpty())
                    <p class="dica-pequena">Nenhum exercício marcado nos registros desse recorte.</p>
                @else
                    {{-- Barra horizontal = % de acerto (uma cor só: é magnitude, não categoria). --}}
                    <ul class="analitico-barras">
                        @foreach ($porExercicio->take(8) as $ex)
                            <li>
                                <span class="analitico-barras-nome"><code>{{ $ex['fonema'] }}</code> {{ $ex['nome'] }}</span>
                                <span class="analitico-barras-trilho" aria-hidden="true"><span style="width: {{ $ex['acerto'] ?? 0 }}%;"></span></span>
                                <span class="analitico-barras-valor">{{ $ex['acerto'] }}% <small>de {{ $ex['feitos'] }}</small></span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($porExercicio->count() > 8)
                        <p class="dica-pequena">+ {{ $porExercicio->count() - 8 }} exercício(s) com menos registros (todos estão no CSV por registro).</p>
                    @endif
                @endif
            </section>

            <section class="analitico-bloco">
                <h3>Por dia da semana</h3>
                @include('partials.grafico-semanal', ['semanas' => $porDia, 'altura' => 'compacto'])
            </section>
        </div>

        @if ($a->tipo !== 'crianca')
            @php $criancas = $a->porCrianca(); @endphp
            <section class="analitico-bloco">
                <h3>Crianças <small>{{ $criancas->count() }}</small></h3>
                <table class="clinico-tabela analitico-tabela">
                    <thead><tr><th>Criança</th><th>Sessões</th><th>Em casa</th><th>Acerto</th><th>Último</th><th><span class="visualmente-oculto">Detalhar</span></th></tr></thead>
                    <tbody>
                        @foreach ($criancas as $l)
                            <tr data-linha-analitico>
                                <td data-rotulo="Criança"><a href="{{ route('criancas.show', $l['crianca']) }}">{{ $l['crianca']->nome }}</a></td>
                                <td data-rotulo="Sessões">{{ $l['sessoes'] }}</td>
                                <td data-rotulo="Em casa">{{ $l['casa'] }}</td>
                                <td data-rotulo="Acerto">{{ $l['acerto'] === null ? '—' : $l['acerto'].'%' }}</td>
                                <td data-rotulo="Último">{{ $l['ultimo']->format('d/m') }}</td>
                                <td><a href="{{ $a->urlDe('crianca', $l['crianca']->id) }}" data-analitico class="analitico-detalhar"
                                       aria-label="Analítico de {{ $l['crianca']->nome }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        <section class="analitico-bloco">
            <h3>Quem registrou</h3>
            <table class="clinico-tabela analitico-tabela">
                <thead><tr><th>Pessoa</th><th>Perfil</th><th>Sessões</th><th>Em casa</th><th><span class="visualmente-oculto">Detalhar</span></th></tr></thead>
                <tbody>
                    @foreach ($a->porRelator() as $l)
                        <tr @if ($l['fonoaudiologoId']) data-linha-analitico @endif>
                            <td data-rotulo="Pessoa">{{ $l['nome'] }}</td>
                            <td data-rotulo="Perfil">{{ $l['perfil'] }}</td>
                            <td data-rotulo="Sessões">{{ $l['sessoes'] }}</td>
                            <td data-rotulo="Em casa">{{ $l['casa'] }}</td>
                            <td>@if ($l['fonoaudiologoId'] && ! ($a->tipo === 'fonoaudiologo' && (int) $a->chave === $l['fonoaudiologoId']))
                                    <a href="{{ $a->urlDe('fonoaudiologo', $l['fonoaudiologoId']) }}" data-analitico class="analitico-detalhar"
                                       aria-label="Analítico de {{ $l['nome'] }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                                @endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="analitico-bloco">
            <h3>Registros <small>{{ $lista->count() < $ind['registros'] ? 'os '.$lista->count().' mais recentes de '.$ind['registros'] : $ind['registros'] }}</small></h3>
            <table class="clinico-tabela analitico-tabela">
                <thead><tr><th>Data</th><th>Criança</th><th>Registrado por</th><th>Origem</th><th>Exercícios</th></tr></thead>
                <tbody>
                    @foreach ($lista as $r)
                        <tr>
                            <td data-rotulo="Data">{{ $r->data_registro->format('d/m/Y') }}</td>
                            <td data-rotulo="Criança">{{ $r->crianca?->nome ?? '—' }}</td>
                            <td data-rotulo="Por">{{ $r->relator?->name ?? 'Conta removida' }}</td>
                            <td data-rotulo="Origem">
                                @if ($r->origem === \App\Models\RegistroEvolucao::ORIGEM_CASA)
                                    <span class="analitico-origem casa"><i class="legenda casa" aria-hidden="true"></i>em casa</span>
                                @else
                                    <span class="analitico-origem"><i class="legenda sessao" aria-hidden="true"></i>sessão</span>
                                @endif
                            </td>
                            <td data-rotulo="Exercícios">{{ $r->feitos ? $r->corretos.' de '.$r->feitos.' certos' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($lista->count() < $ind['registros'])
                <p class="dica-pequena"><i class="bi bi-download" aria-hidden="true"></i> A exportação em CSV traz todos os {{ $ind['registros'] }} registros.</p>
            @endif
        </section>
    @endif

    <p class="dica-pequena analitico-rodape"><i class="bi bi-shield-lock" aria-hidden="true"></i>
        Analítico com números e datas apenas. Metas e observações clínicas ficam na ficha de cada criança, criptografadas.
        A exportação fica registrada na auditoria.</p>
</div>
