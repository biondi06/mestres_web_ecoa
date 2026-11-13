{{--
    Painel da coordenação clínica: visão da clínica inteira, SOMENTE LEITURA.
    Só contagens e datas (IndicadoresClinicos): nenhum texto clínico aparece aqui.
--}}
<x-layouts.app titulo="Painel" :js="['resources/js/relatorio/relatorio.js']">

    <div class="clinico-cabecalho">
        <div>
            <h1>Olá, {{ \Illuminate\Support\Str::of($usuario->name)->before(' ') }}.</h1>
            <p>Visão geral da clínica nos últimos 30 dias.</p>
        </div>
        <div class="clinico-acoes">
            <a href="{{ route('criancas.index') }}" class="clinico-btn secundario"><i class="bi bi-people" aria-hidden="true"></i> Pacientes</a>
            <a href="{{ route('relatorios.index') }}" class="clinico-btn"><i class="bi bi-bar-chart-line" aria-hidden="true"></i> Relatórios</a>
        </div>
    </div>

    <div class="clinico-numeros">
        <a class="clinico-numero" href="{{ route('criancas.index') }}"><strong>{{ $totais['pacientes'] }}</strong><span><i class="bi bi-people" aria-hidden="true"></i> pacientes</span></a>
        <div class="clinico-numero"><strong>{{ $totais['planosAtivos'] }}</strong><span><i class="bi bi-journal-medical" aria-hidden="true"></i> planos ativos</span></div>
        <div class="clinico-numero"><strong>{{ $totais['sessoes'] }} <small class="numero-secundario">+ {{ $totais['praticasCasa'] }}</small></strong><span><i class="bi bi-person-video3" aria-hidden="true"></i> sessões + práticas em casa (30 dias)</span></div>
        <div class="clinico-numero" title="Das crianças com plano ativo, quantas tiveram registro no diário nos últimos {{ $diasAcompanhamento }} dias">
            <strong>{{ $totais['cobertura'] === null ? '—' : $totais['cobertura'].'%' }}</strong>
            <span><i class="bi bi-activity" aria-hidden="true"></i> cobertura de acompanhamento ({{ $diasAcompanhamento }} dias)</span>
            @if ($totais['cobertura'] !== null)
                <span class="barra-progresso" role="progressbar" aria-valuenow="{{ $totais['cobertura'] }}" aria-valuemin="0" aria-valuemax="100" aria-label="Cobertura de acompanhamento">
                    <span style="width: {{ $totais['cobertura'] }}%;"></span></span>
            @endif
        </div>
    </div>

    <div class="clinico-grid lateral">
        <div class="clinico-coluna">
            <section class="clinico-card">
                <h2><span><i class="bi bi-bar-chart" aria-hidden="true"></i> Atividade da clínica</span><small>últimas 8 semanas</small></h2>
                @include('partials.grafico-semanal', ['semanas' => $semanas, 'link' => fn ($s) => \App\Support\RelatorioAnalitico::url('semana', $s['inicio']->toDateString(), 30, null)])
            </section>

            <section class="clinico-card">
                <h2><span><i class="bi bi-person-badge" aria-hidden="true"></i> Equipe</span><small><a href="{{ route('relatorios.index') }}#carga">ver relatório</a></small></h2>
                @if ($carga->isEmpty())
                    <x-estado-vazio icone="bi-person-badge" titulo="Nenhum fonoaudiólogo ativo"
                        texto="Fonoaudiólogos entram no Ecoa por convite do Administrador de TI." />
                @else
                    <table class="clinico-tabela">
                        <thead><tr><th>Fonoaudiólogo</th><th>Crianças</th><th>Planos ativos</th><th>Sessões (30 dias)</th></tr></thead>
                        <tbody>
                            @foreach ($carga as $linha)
                                <tr>
                                    <td data-rotulo="Fonoaudiólogo">{{ $linha['fonoaudiologo']->usuario->name }}
                                        @if ($linha['fonoaudiologo']->especialidade)<div class="meta-tabela">{{ $linha['fonoaudiologo']->especialidade }}</div>@endif</td>
                                    <td data-rotulo="Crianças">{{ $linha['criancas'] }}</td>
                                    <td data-rotulo="Planos ativos">{{ $linha['planosAtivos'] }}</td>
                                    <td data-rotulo="Sessões (30 dias)">{{ $linha['sessoes'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>

        <div class="clinico-coluna">
            <section @class(['clinico-card', 'atencao-card' => $semAcompanhamento->isNotEmpty()])>
                <h2><span><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Sem acompanhamento recente</span></h2>
                @if ($semAcompanhamento->isEmpty())
                    <x-estado-vazio icone="bi-check2-circle" titulo="Todos acompanhados"
                        texto="Toda criança com plano ativo teve registro no diário nos últimos {{ $diasAcompanhamento }} dias." />
                @else
                    <ul class="clinico-lista">
                        @foreach ($semAcompanhamento as $linha)
                            <li>
                                <div><a href="{{ route('criancas.show', $linha['crianca']) }}">{{ $linha['crianca']->nome }}</a>
                                    <div class="meta">{{ $linha['fonoaudiologo'] ?? 'sem fonoaudiólogo' }} ·
                                        {{ $linha['crianca']->dias_sem_registro }} dias sem registro ·
                                        {{ $linha['ultimoRegistro'] ? 'último em '.$linha['ultimoRegistro']->format('d/m/Y') : 'nenhum registro desde o início do plano' }}</div></div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="clinico-card">
                <h2><span><i class="bi bi-graph-up-arrow" aria-hidden="true"></i> Últimos registros</span></h2>
                @forelse ($ultimasEvolucoes as $registro)
                    @if ($loop->first) <ul class="clinico-lista"> @endif
                    <li>
                        <div><a href="{{ route('criancas.show', $registro->crianca) }}#aba-evolucao">{{ $registro->crianca->nome }}</a>
                            <div class="meta">{{ $registro->data_registro->format('d/m/Y') }} · {{ $registro->relator?->name ?? 'conta removida' }}</div></div>
                        <span class="internal-badge {{ $registro->origem === 'casa' ? 'warning' : 'success' }}">{{ $registro->origem === 'casa' ? 'em casa' : 'sessão' }}</span>
                    </li>
                    @if ($loop->last) </ul> @endif
                @empty
                    <x-estado-vazio icone="bi-journal" titulo="Nenhum registro ainda" />
                @endforelse
            </section>
        </div>
    </div>

    @include('relatorio._gaveta')

</x-layouts.app>
