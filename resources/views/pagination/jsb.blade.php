{{-- Pagination du site (français, sans Tailwind). Activée dans AppServiceProvider : Paginator::defaultView('pagination.jsb') --}}
@if ($paginator->hasPages())
<nav class="pg" role="navigation" aria-label="Pagination">
    <p class="pg-info">
        Affichage de <strong>{{ $paginator->firstItem() }}</strong> à <strong>{{ $paginator->lastItem() }}</strong>
        sur <strong>{{ $paginator->total() }}</strong> résultats
    </p>

    <ul class="pg-list">
        {{-- Précédent --}}
        @if ($paginator->onFirstPage())
            <li class="pg-item is-disabled" aria-disabled="true">
                <span class="pg-btn" aria-label="Page précédente">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="pg-txt">Précédent</span>
                </span>
            </li>
        @else
            <li class="pg-item">
                <a class="pg-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Page précédente">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                    <span class="pg-txt">Précédent</span>
                </a>
            </li>
        @endif

        {{-- Numéros de page --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <li class="pg-item is-disabled" aria-disabled="true"><span class="pg-btn pg-dots">{{ $element }}</span></li>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <li class="pg-item is-active" aria-current="page"><span class="pg-btn">{{ $page }}</span></li>
                    @else
                        <li class="pg-item"><a class="pg-btn" href="{{ $url }}" aria-label="Aller à la page {{ $page }}">{{ $page }}</a></li>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Suivant --}}
        @if ($paginator->hasMorePages())
            <li class="pg-item">
                <a class="pg-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Page suivante">
                    <span class="pg-txt">Suivant</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </a>
            </li>
        @else
            <li class="pg-item is-disabled" aria-disabled="true">
                <span class="pg-btn" aria-label="Page suivante">
                    <span class="pg-txt">Suivant</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                </span>
            </li>
        @endif
    </ul>
</nav>

@once
@push('styles')
<style>
.pg { display: flex; flex-direction: column; align-items: center; gap: 12px; margin: 8px 0; }
.pg-info { font-size: .82rem; color: var(--gris-t); text-align: center; }
.pg-info strong { color: var(--text); }
.pg-list { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; list-style: none; margin: 0; padding: 0; }
.pg-btn {
    display: inline-flex; align-items: center; justify-content: center; gap: 6px;
    min-width: 40px; height: 40px; padding: 0 12px;
    border: 1.5px solid var(--border); border-radius: 10px; background: #fff;
    font-size: .88rem; font-weight: 600; color: var(--text-l); transition: all .2s;
}
a.pg-btn:hover { border-color: var(--vert); color: var(--vert); }
.pg-item.is-active .pg-btn { background: var(--vert); border-color: var(--vert); color: #fff; }
.pg-item.is-disabled .pg-btn { opacity: .45; cursor: default; }
.pg-dots { border-color: transparent; background: transparent; }
@media (max-width: 520px) {
    .pg-txt { display: none; }   /* sur mobile : seulement les flèches */
    .pg-btn { min-width: 38px; height: 38px; padding: 0 9px; }
}
</style>
@endpush
@endonce
@endif
