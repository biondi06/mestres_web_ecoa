{{--
    Relatórios da coordenação clínica (somente leitura).
    Filtros por período e fonoaudiólogo; botão Imprimir usa uma folha de
    estilo de impressão (sem menu, sem botões).
    Só contagens: nenhum texto clínico criptografado é exibido aqui.

    Analítico (drill-down): barras do gráfico, os indicadores de sessões e
    práticas em casa e as linhas das tabelas abrem o recorte detalhado no
    painel lateral (relatorio/_gaveta + resources/js/relatorio/relatorio.js).
    Os links funcionam também sem JavaScript (abrem a página do analítico).
--}}
@php $analitico = fn (string $tipo, $chave) => \App\Support\RelatorioAnalitico::url($tipo, $chave, $dias, $fonoId); @endphp
<x-layouts.app titulo="Relatórios" :trilha="[['Relatórios']]" :js="['resources/js/relatorio/relatorio.js']">

    <div class="clinico-cabecalho">
        <div>
            <h1>Relatórios da clínica</h1>
            <p>Últimos {{ $dias }} dias{{ $fonoId ? ' · '.$fonoaudiologos->firstWhere('id', $fonoId)?->usuario->name : '' }} · gerado em {{ \App\Support\FusoHorario::formatar(now()) }}</p>
        </div>
        <div class="clinico-acoes nao-imprimir">
            <button type="button" class="clinico-btn secundario" data-imprimir><i class="bi bi-printer" aria-hidden="true"></i> Imprimir</button>
        </div>
    </div>

    <form method="GET" class="clinico-filtros nao-imprimir" id="filtrosRelatorio">
        <div class="clinico-campo">
            <label for="periodo">Período</label>
            <select id="periodo" name="periodo">
                @foreach ($periodos as $p)
                    <option value="{{ $p }}" @selected($p === $dias)>Últimos {{ $p }} dias</option>
                @endforeach
            </select>
        </div>
        <div class="clinico-campo">
            <label for="fonoaudiologo">Fonoaudiólogo</label>
            <select id="fonoaudiologo" name="fonoaudiologo">
                <option value="">Todos</option>
                @foreach ($fonoaudiologos as $f)
                    <option value="{{ $f->id }}" @selected($f->id === $fonoId)>{{ $f->usuario->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="clinico-btn secundario" data-sem-carregamento>Aplicar</button>
    </form>

    <div class="clinico-numeros">
        <div class="clinico-numero"><strong>{{ $totais['pacientes'] }}</strong><span>pacientes</span></div>
        <div class="clinico-numero"><strong>{{ $totais['planosAtivos'] }}</strong><span>planos ativos</span></div>
        <a class="clinico-numero clinico-numero-link" href="{{ $analitico('origem', 'sessao') }}" data-analitico>
            <strong>{{ $totais['sessoes'] }}</strong><span><i class="legenda sessao" aria-hidden="true"></i>sessões no período</span>
            <i class="bi bi-arrow-up-right clinico-numero-seta" aria-hidden="true"></i></a>
        <a class="clinico-numero clinico-numero-link" href="{{ $analitico('origem', 'casa') }}" data-analitico>
            <strong>{{ $totais['praticasCasa'] }}</strong><span><i class="legenda casa" aria-hidden="true"></i>práticas em casa no período</span>
            <i class="bi bi-arrow-up-right clinico-numero-seta" aria-hidden="true"></i></a>
    </div>

    <section class="clinico-card">
        <h2><span><i class="bi bi-bar-chart" aria-hidden="true"></i> Atividade por semana</span><small>últimas 12 semanas</small></h2>
        @include('partials.grafico-semanal', ['semanas' => $semanas, 'link' => fn ($s) => $analitico('semana', $s['inicio']->toDateString())])
    </section>

    <section class="clinico-card">
        <h2><span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Evolução por criança</span><small>{{ $porCrianca->count() }} criança(s)</small></h2>
        @if ($porCrianca->isEmpty())
            <x-estado-vazio icone="bi-people" titulo="Nenhuma criança nesse filtro" />
        @else
            <table class="clinico-tabela">
                <thead>
                    <tr><th>Criança</th><th>Fonoaudiólogo responsável</th><th>Plano ativo</th><th>Sessões</th><th>Em casa</th>
                        <th title="Exercícios marcados como feitos corretamente, entre os praticados">Acerto</th><th>Último registro</th><th><span class="visualmente-oculto">Analítico</span></th></tr>
                </thead>
                <tbody>
                    @foreach ($porCrianca as $linha)
                        <tr data-linha-analitico>
                            <td data-rotulo="Criança"><a href="{{ route('criancas.show', $linha['crianca']) }}">{{ $linha['crianca']->nome }}</a></td>
                            <td data-rotulo="Fonoaudiólogo">{{ $linha['fonoaudiologo'] ?? '—' }}</td>
                            <td data-rotulo="Plano ativo">{!! $linha['plano'] ? '<span class="internal-badge success">sim</span>' : '<span class="internal-badge neutral">não</span>' !!}</td>
                            <td data-rotulo="Sessões">{{ $linha['sessoes'] }}</td>
                            <td data-rotulo="Em casa">{{ $linha['praticasCasa'] }}</td>
                            <td data-rotulo="Acerto">{{ $linha['acerto'] === null ? '—' : $linha['acerto'].'%' }}
                                @if ($linha['exerciciosFeitos']) <span class="meta-tabela">de {{ $linha['exerciciosFeitos'] }}</span> @endif</td>
                            <td data-rotulo="Último registro">{{ $linha['ultimoRegistro']?->format('d/m/Y') ?? '—' }}</td>
                            <td><a href="{{ $analitico('crianca', $linha['crianca']->id) }}" data-analitico class="analitico-detalhar"
                                   aria-label="Analítico de {{ $linha['crianca']->nome }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="clinico-card" id="carga">
        <h2><span><i class="bi bi-person-badge" aria-hidden="true"></i> Carga da equipe</span></h2>
        @if ($carga->isEmpty())
            <x-estado-vazio icone="bi-person-badge" titulo="Nenhum fonoaudiólogo ativo" />
        @else
            <table class="clinico-tabela">
                <thead><tr><th>Fonoaudiólogo</th><th>Especialidade</th><th>Crianças</th><th>Responsável por</th><th>Planos ativos</th><th>Sessões no período</th><th><span class="visualmente-oculto">Analítico</span></th></tr></thead>
                <tbody>
                    @foreach ($carga as $linha)
                        <tr data-linha-analitico>
                            <td data-rotulo="Fonoaudiólogo">{{ $linha['fonoaudiologo']->usuario->name }}</td>
                            <td data-rotulo="Especialidade">{{ $linha['fonoaudiologo']->especialidade ?? '—' }}</td>
                            <td data-rotulo="Crianças">{{ $linha['criancas'] }}</td>
                            <td data-rotulo="Responsável por">{{ $linha['casosResponsavel'] }}</td>
                            <td data-rotulo="Planos ativos">{{ $linha['planosAtivos'] }}</td>
                            <td data-rotulo="Sessões">{{ $linha['sessoes'] }}</td>
                            <td><a href="{{ $analitico('fonoaudiologo', $linha['fonoaudiologo']->id) }}" data-analitico class="analitico-detalhar"
                                   aria-label="Analítico de {{ $linha['fonoaudiologo']->usuario->name }}"><i class="bi bi-chevron-right" aria-hidden="true"></i></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <p class="dica-pequena"><i class="bi bi-shield-lock" aria-hidden="true"></i> Relatório com contagens apenas. Metas e observações clínicas
        ficam na ficha de cada criança, criptografadas.</p>

    @include('relatorio._gaveta')

</x-layouts.app>
