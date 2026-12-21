{{--
    Pagination publique (pages Tourisme, Cultures…) : Précédent, numéros, Suivant ; page courante en vert.
    Paramètres : $paginator (LengthAwarePaginator), $label (aria-label, facultatif).
    Numéros affichés : première, dernière, et 1 page de chaque côté de la page courante (« … » entre).
    CSS explicite (certaines pages chargent un Tailwind précompilé incomplet), injecté une seule fois.
--}}
@if($paginator->hasPages())
@php
    $cur = $paginator->currentPage(); $last = $paginator->lastPage();
    $shown = collect([1, $last, $cur - 1, $cur, $cur + 1])->filter(fn ($n) => $n >= 1 && $n <= $last)->unique()->sort()->values();
@endphp
@once
<style>
    .tc-pager { display: flex; align-items: center; justify-content: center; gap: 10px; margin-top: 32px; font-family: 'Montserrat', sans-serif; }
    .tc-pager__nums { display: flex; align-items: center; gap: 6px; }
    .tc-pager__btn, .tc-pager__num { display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 42px; border-radius: 999px; border: 1px solid #C3DACD; background: #fff; color: #111111 !important; font-size: 14px; font-weight: 700; text-decoration: none; transition: border-color .15s ease, background .15s ease, color .15s ease; }
    .tc-pager__btn { padding: 0 18px; }
    .tc-pager__num { min-width: 42px; padding: 0 6px; }
    a.tc-pager__btn:hover, a.tc-pager__num:hover { border-color: #EB6E00; background: #FDEFE3; color: #B85600 !important; }
    .tc-pager__num.is-on { background: #006B3F; border-color: #006B3F; color: #fff !important; }
    .tc-pager__btn.is-off { opacity: .4; cursor: default; }
    .tc-pager__gap { padding: 0 2px; color: #557466; font-weight: 700; }
    .tc-pager a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    @media (max-width: 560px) {
        .tc-pager { gap: 6px; }
        .tc-pager__txt { display: none; }
        .tc-pager__btn { width: 38px; height: 38px; padding: 0; }
        .tc-pager__num { min-width: 38px; height: 38px; }
    }
</style>
@endonce
<nav class="tc-pager" aria-label="{{ $label ?? __('Pagination') }}">
    @if($paginator->onFirstPage())
        <span class="tc-pager__btn is-off" aria-hidden="true">‹ <span class="tc-pager__txt">{{ __('Précédent') }}</span></span>
    @else
        <a class="tc-pager__btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ <span class="tc-pager__txt">{{ __('Précédent') }}</span></a>
    @endif
    <div class="tc-pager__nums">
        @foreach($shown as $i => $n)
            @if($i > 0 && $n - $shown[$i - 1] > 1)<span class="tc-pager__gap">…</span>@endif
            @if($n === $cur)
                <span class="tc-pager__num is-on" aria-current="page">{{ $n }}</span>
            @else
                <a class="tc-pager__num" href="{{ $paginator->url($n) }}">{{ $n }}</a>
            @endif
        @endforeach
    </div>
    @if($paginator->hasMorePages())
        <a class="tc-pager__btn" href="{{ $paginator->nextPageUrl() }}" rel="next"><span class="tc-pager__txt">{{ __('Suivant') }}</span> ›</a>
    @else
        <span class="tc-pager__btn is-off" aria-hidden="true"><span class="tc-pager__txt">{{ __('Suivant') }}</span> ›</span>
    @endif
</nav>
@endif
