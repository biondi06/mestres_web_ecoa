{{-- Paginação "anterior / próxima" no visual do Ecoa (usada com ->links('partials.paginacao')). --}}
@if ($paginator->hasPages())
    <nav aria-label="Paginação">
        <ul>
            <li>
                @if ($paginator->onFirstPage())
                    <span>&larr; Anterior</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev">&larr; Anterior</a>
                @endif
            </li>
            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next">Próxima &rarr;</a>
                @else
                    <span>Próxima &rarr;</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
