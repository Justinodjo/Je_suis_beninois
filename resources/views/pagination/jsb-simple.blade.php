{{-- Pagination « précédent / suivant » (simplePaginate). Activée par Paginator::defaultSimpleView('pagination.jsb-simple') --}}
@if ($paginator->hasPages())
<nav class="pg" role="navigation" aria-label="Pagination">
    <ul class="pg-list">
        @if ($paginator->onFirstPage())
            <li class="pg-item is-disabled"><span class="pg-btn"><span class="pg-txt">Précédent</span></span></li>
        @else
            <li class="pg-item"><a class="pg-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Précédent</a></li>
        @endif

        @if ($paginator->hasMorePages())
            <li class="pg-item"><a class="pg-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant</a></li>
        @else
            <li class="pg-item is-disabled"><span class="pg-btn">Suivant</span></li>
        @endif
    </ul>
</nav>
@endif
