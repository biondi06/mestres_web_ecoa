{{--
    Paginação no visual do Ecoa (usada com ->links('partials.paginacao')).
    - Com total conhecido (paginate): "Mostrando 16–30 de 42", números de
      página com reticências e a página atual marcada (aria-current).
    - No celular os números somem e fica "Página 2 de 3" entre Anterior e
      Próxima, com alvos de toque grandes.
    - simplePaginate (sem total): só Anterior e Próxima.
--}}
@php
    $comTotal = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
@endphp
@if ($paginator->hasPages() || ($comTotal && $paginator->total() > 0))
    <nav class="paginacao" aria-label="Paginação">
        @if ($comTotal)
            <p class="paginacao-resumo">
                Mostrando <strong>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</strong> de <strong>{{ $paginator->total() }}</strong>
            </p>
        @endif

        @if ($paginator->hasPages())
            <ul class="paginacao-lista">
                <li>
                    @if ($paginator->onFirstPage())
                        <span class="paginacao-seta" aria-disabled="true"><i class="bi bi-chevron-left" aria-hidden="true"></i> Anterior</span>
                    @else
                        <a class="paginacao-seta" href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="bi bi-chevron-left" aria-hidden="true"></i> Anterior</a>
                    @endif
                </li>

                @if ($comTotal)
                    @php
                        $atual = $paginator->currentPage();
                        $ultima = $paginator->lastPage();
                        // Primeira, última e as vizinhas da atual; o resto vira "…".
                        $paginas = collect([1, $ultima, $atual - 1, $atual, $atual + 1])
                            ->filter(fn ($p) => $p >= 1 && $p <= $ultima)->unique()->sort()->values();
                    @endphp
                    <li class="paginacao-posicao" aria-hidden="true">Página {{ $atual }} de {{ $ultima }}</li>
                    @foreach ($paginas as $i => $pagina)
                        @if ($i > 0 && $pagina - $paginas[$i - 1] > 1)
                            <li class="paginacao-numero"><span class="paginacao-reticencias" aria-hidden="true">…</span></li>
                        @endif
                        <li class="paginacao-numero">
                            @if ($pagina === $atual)
                                <span class="paginacao-atual" aria-current="page"><span class="visualmente-oculto">Página </span>{{ $pagina }}</span>
                            @else
                                <a href="{{ $paginator->url($pagina) }}"><span class="visualmente-oculto">Página </span>{{ $pagina }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif

                <li>
                    @if ($paginator->hasMorePages())
                        <a class="paginacao-seta" href="{{ $paginator->nextPageUrl() }}" rel="next">Próxima <i class="bi bi-chevron-right" aria-hidden="true"></i></a>
                    @else
                        <span class="paginacao-seta" aria-disabled="true">Próxima <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
                    @endif
                </li>
            </ul>
        @endif
    </nav>
@endif
