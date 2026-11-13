{{--
    Linha do tempo do diário de evolução. Bolinha verde = sessão clínica;
    âmbar = prática em casa relatada pelo responsável.
    Parâmetros: $evolucoes (coleção ou paginação), $mostrarPlano (bool).
--}}
@if ($evolucoes->isEmpty())
    <x-estado-vazio icone="bi-journal" titulo="Nenhum registro no diário ainda"
        texto="Sessões clínicas e práticas em casa aparecem aqui, da mais recente para a mais antiga." />
@else
    <ul class="clinico-diario">
        @foreach ($evolucoes as $registro)
            <li @class(['casa' => $registro->origem === App\Models\RegistroEvolucao::ORIGEM_CASA])>
                <div class="cabeca">
                    <strong>{{ $registro->data_registro->format('d/m/Y') }}</strong>
                    @if ($registro->origem === App\Models\RegistroEvolucao::ORIGEM_CASA)
                        <span class="internal-badge warning">Em casa</span>
                    @else
                        <span class="internal-badge success">Sessão</span>
                    @endif
                    <span>por {{ $registro->relator?->name ?? 'conta removida' }}</span>
                    @if (! empty($mostrarPlano) && $registro->plano)
                        <span>· <a href="{{ route('planos.show', $registro->plano) }}">{{ $registro->plano->tipo_dificuldade }}</a></span>
                    @endif
                </div>
                @if ($registro->observacoes)
                    <div class="corpo">{{ $registro->observacoes }}</div>
                @endif
                @if ($registro->exerciciosRealizados->isNotEmpty())
                    <div class="feitos">
                        @foreach ($registro->exerciciosRealizados as $feito)
                            <span class="internal-badge {{ $feito->realizado_corretamente ? 'success' : 'neutral' }}"
                                  title="{{ $feito->realizado_corretamente ? 'Feito corretamente' : 'Praticado, ainda com dificuldade' }}">
                                {{ $feito->realizado_corretamente ? '✓' : '○' }} {{ $feito->exercicio->nome }}
                            </span>
                        @endforeach
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
@endif
