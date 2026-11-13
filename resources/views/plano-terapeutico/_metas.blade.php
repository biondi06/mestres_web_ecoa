{{--
    Metas do plano com acompanhamento (atingida / em andamento).
    Usado na ficha da criança (aba Plano) e na página do plano.

    Parâmetros: $plano (com metasAcompanhadas carregadas) e, opcional, $aba
    (para voltar à aba certa da ficha depois de marcar).

    Todos que veem o plano veem o andamento; só o fonoaudiólogo responsável
    (Policy "acompanharMetas") vê os botões de marcar.
--}}
@php
    $metas = $plano->metasAcompanhadas;
    $atingidas = $metas->filter->atingida()->count();
    $podeMarcar = auth()->user()->can('acompanharMetas', $plano);
@endphp

@if ($metas->isEmpty())
    {{-- Plano sem metas separadas (ex.: texto que não pôde ser lido na migração): mostra o texto como antes. --}}
    <p class="clinico-texto">{{ $plano->metas }}</p>
@else
    <div class="metas-progresso">
        <span><strong>{{ $atingidas }} de {{ $metas->count() }}</strong> {{ $metas->count() === 1 ? 'meta atingida' : 'metas atingidas' }}</span>
        <progress max="{{ $metas->count() }}" value="{{ $atingidas }}" aria-label="Metas atingidas: {{ $atingidas }} de {{ $metas->count() }}">{{ $atingidas }} de {{ $metas->count() }}</progress>
    </div>

    <ul class="metas-lista">
        @foreach ($metas as $meta)
            <li @class(['atingida' => $meta->atingida()])>
                <i @class(['bi', 'bi-check-circle-fill' => $meta->atingida(), 'bi-circle' => ! $meta->atingida()]) aria-hidden="true"></i>
                <div>
                    <span class="texto">{{ $meta->descricao }}</span>
                    <span class="situacao">{{ $meta->atingida() ? 'Atingida em '.$meta->atingida_em->format('d/m/Y') : 'Em andamento' }}</span>
                </div>
                @if ($podeMarcar)
                    <form method="POST" action="{{ route('planos.metas.update', [$plano, $meta]) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="atingida" value="{{ $meta->atingida() ? 0 : 1 }}">
                        @isset($aba) <input type="hidden" name="_aba" value="{{ $aba }}"> @endisset
                        <button type="submit" class="clinico-btn secundario pequeno"
                            aria-label="{{ $meta->atingida() ? 'Voltar para em andamento' : 'Marcar como atingida' }}: {{ $meta->descricao }}">
                            {{ $meta->atingida() ? 'Desfazer' : 'Marcar como atingida' }}
                        </button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
@endif
