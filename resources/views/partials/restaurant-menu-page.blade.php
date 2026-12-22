{{--
    Carte d'un restaurant, façon application de commande :
    en-tête de l'établissement, recherche, catégories qui suivent le défilement,
    plats en lignes (texte à gauche, photo à droite si elle existe), fiche du plat en panneau,
    récapitulatif du panier à droite sur grand écran.
    Paramètres : $restaurant, $groups (plats groupés par catégorie), $orderable (commande en ligne).
    Le panier reste celui de partials.restaurant-cart (boutons data-cart-*, évènement « ti-cart:change »).
--}}
@php
    $rmCover = \App\Support\HomeSectorShowcase::photos($restaurant)[0] ?? $restaurant->thumbnail;
    $rmTotal = $groups->flatten(1)->count();
    $rmWhere = collect([$restaurant->quartier, $restaurant->city?->name])->filter()->unique()->join(' · ');
    $rmShow = route('restaurant.show', $restaurant->slug);
    $rmRating = (float) ($restaurant->provider?->rating_avg ?? 0);
    $rmReviews = (int) ($restaurant->provider?->rating_count ?? 0);
    $rmToday = $restaurant->provider?->hours?->firstWhere('day_of_week', now()->dayOfWeek);
    $rmOrder = ! empty($orderable);
    $rmSpecial = $restaurant->daily_special && $restaurant->daily_special_date?->isToday();
    $rmSlug = fn ($items, $name) => $items->first()->category->slug ?? \Illuminate\Support\Str::slug($name);
    $rmFmt = fn ($v) => number_format((int) $v, 0, ',', ' ');
    // Icône de la vignette d'un plat sans photo, d'après le nom de sa catégorie.
    $rmIcon = fn ($cat) => match (true) {
        str_contains(\Illuminate\Support\Str::slug($cat), 'entree') => 'leaf',
        str_contains(\Illuminate\Support\Str::slug($cat), 'dessert') => 'star-shine',
        (bool) preg_match('/boisson|jus|cocktail|cafe|the/', \Illuminate\Support\Str::slug($cat)) => 'cup-hot',
        str_contains(\Illuminate\Support\Str::slug($cat), 'vin') => 'wineglass',
        str_contains(\Illuminate\Support\Str::slug($cat), 'plat') => 'plate',
        default => 'chef-hat',
    };
@endphp

@php
    // Maquette « Chez Fatou » : en-tête vert, onglets, carte par catégorie (une à la fois), commande à droite.
    $rmxParts = preg_split('/\s+—\s+/u', $restaurant->name, 2);
    $rmxGallery = count(\App\Support\HomeSectorShowcase::photos($restaurant));
    $rmxStart = $groups->keys()->first(fn ($k) => str_contains(\Illuminate\Support\Str::slug($k), 'plat')) ?? $groups->keys()->first();
    $rmxCatIcon = fn ($cat) => match (true) {
        str_contains(\Illuminate\Support\Str::slug($cat), 'entree') => 'fa-bowl-food',
        str_contains(\Illuminate\Support\Str::slug($cat), 'dessert') => 'fa-cake-candles',
        (bool) preg_match('/boisson|jus|cocktail|cafe|the|vin/', \Illuminate\Support\Str::slug($cat)) => 'fa-mug-saucer',
        default => 'fa-utensils',
    };
    $rmxKind = collect([__('Restaurant'), $restaurant->cuisine_type])->filter()->join(' • ');
@endphp

<div class="rm rmx">
    {{-- ═══ EN-TÊTE ═══ --}}
    <header class="rmx-hero">
        @if($rmCover)<div class="rmx-hero__photo" style="background-image: url('{{ $rmCover }}')" aria-hidden="true"></div>@endif
        <img class="rmx-hero__host" src="{{ asset('images/restaurant/hote.jpg') }}" alt="" width="262" height="290" decoding="async" aria-hidden="true">
        <div class="rmx-hero__in">
            <nav class="rmx-crumb" aria-label="{{ __('Fil d\'Ariane') }}">
                <a href="{{ route('restaurant.index') }}"><i class="fas fa-house" aria-hidden="true"></i>{{ __('Restaurants') }}</a>
                @if($restaurant->city)<i class="fas fa-chevron-right" aria-hidden="true"></i><span>{{ $restaurant->city->name }}</span>@endif
                <i class="fas fa-chevron-right" aria-hidden="true"></i><strong aria-current="page">{{ $restaurant->name }}</strong>
            </nav>
            <div class="rmx-hero__txt">
                <p class="rmx-kind"><i class="fas fa-utensils" aria-hidden="true"></i>{{ $rmxKind }}</p>
                <h1 class="rmx-title">{{ $rmxParts[0] }}@if(isset($rmxParts[1])) —<em>{{ $rmxParts[1] }}</em>@endif</h1>
                @if($restaurant->short_description)<p class="rmx-lead">{{ $restaurant->localized('short_description') }}</p>@endif
                <p class="rmx-meta">
                    @if($rmWhere)<span><i class="fas fa-location-dot" aria-hidden="true"></i>{{ $rmWhere }}</span>@endif
                    @if($rmToday)
                        <span><i class="far fa-clock" aria-hidden="true"></i>@if($rmToday->isOpen()){{ __('Aujourd\'hui') }} {{ substr($rmToday->open_time, 0, 5) }} – {{ substr((string) $rmToday->close_time, 0, 5) }}@else{{ __('Fermé aujourd\'hui') }}@endif</span>
                    @endif
                    <span><i class="fas fa-utensils" aria-hidden="true"></i>{{ trans_choice(':count plat|:count plats', $rmTotal) }}</span>
                </p>
            </div>
            <div class="rmx-hero__top">
                @if($rmRating > 0)<span class="rmx-pill"><i class="fas fa-star" aria-hidden="true"></i><b>{{ number_format($rmRating, 1, ',', ' ') }}</b>@if($rmReviews > 0) ({{ trans_choice(':count avis|:count avis', $rmReviews) }})@endif</span>@endif
                @if($restaurant->provider_id)@include('partials.place-card-fav', ['providerId' => $restaurant->provider_id, 'name' => $restaurant->name, 'favClass' => 'rmx-round'])@endif
                <button type="button" class="rmx-round" data-place-share="{{ url()->current() }}" data-place-title="{{ __('Notre carte') }} — {{ $restaurant->name }}" aria-label="{{ __('Partager :name', ['name' => $restaurant->name]) }}" title="{{ __('Partager') }}"><i class="fas fa-share-nodes" aria-hidden="true"></i></button>
            </div>
            <div class="rmx-hero__modes">
                @if($rmOrder)<span class="rmx-mode"><i class="fas fa-bag-shopping" aria-hidden="true"></i>{{ __('À emporter') }}</span>@endif
                @if($rmOrder && $restaurant->offers_delivery)<span class="rmx-mode"><i class="fas fa-motorcycle" aria-hidden="true"></i>{{ __('Livraison') }}</span>@endif
                @if($restaurant->provider_id)<span class="rmx-mode"><i class="fas fa-chair" aria-hidden="true"></i>{{ __('Sur place') }}</span>@endif
                @if($restaurant->provider_id)<a href="{{ $rmShow }}#reserver" class="rmx-mode is-main"><i class="far fa-calendar-check" aria-hidden="true"></i>{{ __('Réserver une table') }}</a>@endif
            </div>
        </div>
    </header>

    {{-- ═══ ONGLETS (la carte ici, le reste sur la fiche) ═══ --}}
    <nav class="rmx-tabs" aria-label="{{ __('Sections du restaurant') }}">
        <img src="{{ asset('images/restaurant/kente-g.jpg') }}" alt="" class="rmx-tabs__kente is-l" aria-hidden="true">
        <img src="{{ asset('images/restaurant/kente-d.jpg') }}" alt="" class="rmx-tabs__kente is-r" aria-hidden="true">
        <div class="rmx-tabs__bar">
            <a href="{{ url()->current() }}" class="is-active" aria-current="page"><i class="fas fa-utensils" aria-hidden="true"></i>{{ __('La carte') }}</a>
            <a href="{{ $rmShow }}#apercu"><i class="fas fa-circle-info" aria-hidden="true"></i>{{ __('À propos') }}</a>
            <a href="{{ $rmShow }}#avis"><i class="far fa-star" aria-hidden="true"></i>{{ __('Avis clients') }}@if($rmReviews > 0) ({{ $rmReviews }})@endif</a>
            @if($rmxGallery > 0)<a href="{{ $rmShow }}"><i class="far fa-image" aria-hidden="true"></i>{{ __('Galerie') }} ({{ trans_choice(':count photo|:count photos', $rmxGallery) }})</a>@endif
            <a href="{{ $rmShow }}#localisation"><i class="fas fa-location-dot" aria-hidden="true"></i>{{ __('Localisation') }}</a>
        </div>
    </nav>

    @if($rmSpecial)
        <div class="rm-special rmx-special">
            <span class="rm-special__tag">{{ __('Plat du jour') }}</span>
            <b>{{ $restaurant->daily_special }}</b>
            @if($restaurant->daily_special_price_xof)<span class="rm-special__price">{{ $rmFmt($restaurant->daily_special_price_xof) }} {{ __('FCFA') }}</span>@endif
        </div>
    @endif

    @if($groups->isNotEmpty())
    <div class="rmx-layout{{ $rmOrder ? ' has-cart' : '' }}">
        {{-- ═══ NOTRE CARTE : une catégorie à la fois ═══ --}}
        <nav class="rmx-nav" aria-label="{{ __('Catégories de la carte') }}">
            <p class="rmx-card__head"><i class="fas fa-cart-shopping" aria-hidden="true"></i>{{ __('Notre carte') }}</p>
            <ul class="rmx-cats" data-rm-cats>
                @foreach($groups as $categoryName => $items)
                    @php $cs = $rmSlug($items, $categoryName); @endphp
                    <li><a href="#cat-{{ $cs }}" data-rm-link="{{ $cs }}" class="{{ $categoryName === $rmxStart ? 'is-active' : '' }}" @if($categoryName === $rmxStart) aria-current="true" @endif><i class="fas {{ $rmxCatIcon($categoryName) }}" aria-hidden="true"></i><span class="rmx-cats__name">{{ $categoryName }}</span><span class="rmx-cats__n">{{ $items->count() }}</span><i class="fas fa-arrow-right rmx-cats__go" aria-hidden="true"></i></a></li>
                @endforeach
            </ul>
        </nav>

        {{-- ═══ PLATS ═══ --}}
        <div class="rm-main rmx-main">
            @foreach($groups as $categoryName => $items)
                @php $catSlug = $rmSlug($items, $categoryName); @endphp
                <section class="rm-sec rmx-sec menu-category-block" id="cat-{{ $catSlug }}" data-cat="{{ $catSlug }}" @if($categoryName !== $rmxStart) hidden @endif>
                    <h2 class="rmx-h2">{{ $categoryName }}</h2>
                    <ul class="rmx-dishes">
                        @foreach($items as $item)
                            @php
                                $imgs = array_values(array_filter((array) ($item->images ?? []), fn ($u) => is_string($u) && $u !== ''));
                                $ask = $rmShow.'?item='.urlencode($item->name).'#contact-card';
                            @endphp
                            <li class="rmx-dish" data-rm-item
                                data-id="{{ $item->id }}" data-name="{{ $item->name }}" data-cat="{{ $categoryName }}"
                                data-price="{{ $rmFmt($item->price_xof) }}" data-desc="{{ $item->description }}"
                                data-photos='@json($imgs)' data-ask="{{ $ask }}">
                                @if($imgs)
                                    <img src="{{ $imgs[0] }}" alt="" class="rmx-dish__img" loading="lazy" decoding="async" data-rm-open>
                                @else
                                    <span class="rmx-dish__img is-ph" data-rm-open aria-hidden="true"><i class="fas {{ $rmxCatIcon($categoryName) }}"></i></span>
                                @endif
                                <button type="button" class="rmx-dish__name" data-rm-open aria-haspopup="dialog">{{ $item->name }}</button>
                                <div class="rmx-dish__foot">
                                    <span class="rmx-dish__price">{{ $rmFmt($item->price_xof) }} {{ __('FCFA') }}</span>
                                    @if($rmOrder)
                                        <button type="button" class="rmx-dish__add" data-cart-add="{{ $item->id }}" aria-label="{{ __('Ajouter « :name » au panier', ['name' => $item->name]) }}"><i class="fas fa-cart-shopping" aria-hidden="true"></i></button>
                                        <span class="rmx-dish__step">
                                            <button type="button" data-cart-step="{{ $item->id }}" data-step="-1" aria-label="{{ __('Un de moins') }} : {{ $item->name }}">−</button>
                                            <b data-cart-qty="{{ $item->id }}">0</b>
                                            <button type="button" data-cart-step="{{ $item->id }}" data-step="1" aria-label="{{ __('Un de plus') }} : {{ $item->name }}">+</button>
                                        </span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        {{-- ═══ VOTRE COMMANDE ═══ --}}
        @if($rmOrder)
        <aside class="rm-side rmx-side" aria-label="{{ __('Votre commande') }}">
            <div class="rmx-order" data-rm-cart>
                <p class="rmx-card__head"><i class="fas fa-cart-shopping" aria-hidden="true"></i>{{ __('Votre commande') }}</p>
                <div class="rmx-order__empty" data-rm-cart-empty>
                    <p>{{ __('Ajoutez des plats avec le bouton panier, puis choisissez à emporter ou en livraison.') }}</p>
                </div>
                <div class="rmx-order__full" data-rm-cart-full hidden>
                    <ul class="rmx-order__lines" data-rmx-lines></ul>
                    <p class="rmx-order__total"><span>{{ __('Total à payer') }}<small data-rm-cart-count></small></span><b><span data-rm-cart-total>0</span> {{ __('FCFA') }}</b></p>
                    <button type="button" class="rmx-order__go" data-cart-open>{{ __('Valider la commande') }}<i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                </div>
            </div>
            @if($restaurant->provider_id)
                <a href="{{ $rmShow }}#reserver" class="rmx-book">
                    <span class="rmx-book__ico" aria-hidden="true"><i class="far fa-calendar-check"></i></span>
                    <span><b>{{ __('Réserver une table') }}</b>{{ __('Choisissez votre date, heure et nombre de personnes.') }}</span>
                    <i class="fas fa-arrow-right rmx-book__go" aria-hidden="true"></i>
                </a>
            @endif
        </aside>
        @endif
    </div>
    @else
        <div class="mn-empty">
            <x-icon name="chef-hat" />
            <p class="m-0 text-sm">{{ __('Aucun plat renseigné pour cet établissement pour le moment.') }}</p>
        </div>
    @endif
</div>

{{-- ═══ FICHE DU PLAT (panneau) ═══ --}}
<div class="rm-sheet" data-rm-sheet hidden>
    <div class="rm-sheet__overlay" data-rm-close></div>
    <div class="rm-sheet__box" role="dialog" aria-modal="true" aria-labelledby="rm-sheet-name" tabindex="-1">
        <button type="button" class="rm-sheet__close" data-rm-close aria-label="{{ __('Fermer') }}"><i class="fas fa-xmark" aria-hidden="true"></i></button>
        <div class="rm-sheet__media" data-rm-media hidden>
            <img src="" alt="" data-rm-img>
            <button type="button" class="rm-sheet__nav is-prev" data-rm-step="-1" aria-label="{{ __('Photo précédente') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
            <button type="button" class="rm-sheet__nav is-next" data-rm-step="1" aria-label="{{ __('Photo suivante') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
            <span class="rm-sheet__count" data-rm-count></span>
        </div>
        <div class="rm-sheet__body">
            <p class="rm-kicker" data-rm-cat></p>
            <h2 class="rm-sheet__name" id="rm-sheet-name" data-rm-name></h2>
            <p class="rm-sheet__price"><span data-rm-price></span> {{ __('FCFA') }}</p>
            <p class="rm-sheet__desc" data-rm-desc></p>
            <div class="rm-sheet__foot">
                @if($rmOrder)
                    <div class="rm-sheet__qty">
                        <button type="button" data-rm-sheet-step="-1" aria-label="{{ __('Un de moins') }}"><span class="rm-sign" aria-hidden="true">−</span></button>
                        <b data-rm-sheet-qty>0</b>
                        <button type="button" data-rm-sheet-step="1" aria-label="{{ __('Un de plus') }}"><span class="rm-sign" aria-hidden="true">+</span></button>
                    </div>
                @endif
                <a href="#" class="rm-btn is-line" data-rm-ask><x-icon name="chat-round-dots" />{{ __('Contacter à ce sujet') }}</a>
            </div>
        </div>
    </div>
</div>

<style>
    .rm { --rm-top: 84px; }
    .rm-kicker { margin: 0; font-size: 12px; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; color: #EB6E00; }

    /* En-tête */
    .rm-head { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 22px; align-items: center; margin: 18px 0 22px; }
    .rm-head__img { width: 112px; height: 112px; border-radius: 26px; object-fit: cover; background: #E6F0EA; }
    .rm-head__img.is-icon { display: inline-flex; align-items: center; justify-content: center; color: #EB6E00; font-size: 34px; background: #E6F0EA; }
    .rm-title { margin: 4px 0 0; font-family: 'Montserrat', serif; font-size: clamp(30px, 2.4vw + 18px, 46px); font-weight: 700; line-height: 1.08; color: #111111; letter-spacing: -.01em; }
    .rm-facts { display: flex; flex-wrap: wrap; gap: 6px 18px; margin: 12px 0 0; padding: 0; list-style: none; font-size: 14px; color: #333333; }
    .rm-facts li { display: inline-flex; align-items: center; gap: 7px; }
    .rm-facts i { color: #EB6E00; font-size: 15px; }
    .rm-facts .is-rate i { color: #EB6E00; }
    .rm-facts .is-rate b { color: #111111; }
    .rm-facts .is-rate span { color: #557466; }
    .rm-modes { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 12px; }
    .rm-modes span { display: inline-flex; align-items: center; gap: 7px; height: 30px; padding: 0 12px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 12.5px; font-weight: 700; }
    .rm-head__actions { display: flex; gap: 8px; align-items: center; align-self: start; }

    .rm-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 46px; padding: 0 20px; border-radius: 999px; font-size: 14px; font-weight: 700; border: 0; cursor: pointer; text-decoration: none; transition: background .15s ease, border-color .15s ease, color .15s ease; }
    .rm-btn.is-main { width: 100%; background: #EB6E00; color: #fff; }
    .rm-btn.is-main:hover { background: #B85600; color: #fff; }
    .rm-btn.is-line { background: #fff; color: #111111; border: 1.5px solid #C3DACD; }
    .rm-btn.is-line:hover { border-color: #EB6E00; color: #B85600; }
    .rm-btn i { font-size: 16px; }

    .rm-special { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 14px; margin-bottom: 22px; padding: 14px 18px; border-radius: 18px; background: #E6F0EA; border: 1px solid #C3DACD; font-size: 15px; color: #111111; }
    .rm-special__tag { font-size: 11.5px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #B85600; }
    .rm-special__price { margin-left: auto; font-weight: 800; color: #006B3F; }

    /* Mise en page : catégories | plats | panier */
    .rm-layout { display: grid; grid-template-columns: 210px minmax(0, 1fr); gap: 36px; align-items: start; padding-top: 22px; border-top: 1px solid #C3DACD; }
    .rm-layout.has-cart { grid-template-columns: 200px minmax(0, 1fr) 280px; gap: 32px; }
    .rm-nav { position: sticky; top: var(--rm-top); }
    .rm-search { display: flex; align-items: center; gap: 10px; height: 44px; padding: 0 14px; border-radius: 14px; background: #fff; border: 1px solid #C3DACD; color: #557466; }
    .rm-search:focus-within { border-color: #EB6E00; outline: 2px solid rgba(235,110,0,.35); }
    .rm-search input { flex: 1; min-width: 0; border: 0; outline: 0; background: transparent; font-size: 14px; color: #111111; }
    .rm-cats { margin: 14px 0 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 2px; }
    .rm-cats li[hidden] { display: none; }
    .rm-cats a { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 10px 12px; border-radius: 12px; font-size: 14.5px; font-weight: 600; color: #333333; text-decoration: none; transition: background .15s ease, color .15s ease; }
    .rm-cats a span { font-size: 12px; font-weight: 600; color: #557466; }
    .rm-cats a:hover { background: #E6F0EA; color: #111111; }
    .rm-cats a.is-active { background: #0E3B2A; color: #fff; }
    .rm-cats a.is-active span { color: rgba(255,255,255,.7); }
    .rm-cats a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 1px; }

    .rm-sec { scroll-margin-top: calc(var(--rm-top) + 12px); }
    .rm-sec[hidden] { display: none; }
    .rm-sec + .rm-sec { margin-top: 34px; }
    .rm-sec__title { margin: 0 0 12px; font-family: 'Montserrat', serif; font-size: 26px; font-weight: 700; color: #111111; }
    .rm-sec__title small { font-family: 'Montserrat', sans-serif; font-size: 13px; font-weight: 600; color: #557466; margin-left: 4px; }
    .rm-items { margin: 0; padding: 0; list-style: none; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .rm-layout.has-cart .rm-items { grid-template-columns: 1fr; }

    /* Plat : texte à gauche, photo (facultative) à droite, bouton + en bas à droite */
    .rm-item { position: relative; display: flex; gap: 14px; min-height: 124px; padding: 16px; padding-right: 64px; border-radius: 20px; background: #fff; border: 1px solid #C3DACD; transition: border-color .15s ease, box-shadow .2s ease; }
    .rm-item.has-img { padding-right: 16px; }
    .rm-item:hover { border-color: #8AA99B; box-shadow: 0 14px 30px -24px rgba(14,59,42,.45); }
    .rm-item[hidden] { display: none; }
    .rm-item__open { flex: 1; min-width: 0; display: flex; flex-direction: column; align-items: flex-start; gap: 4px; padding: 0; border: 0; background: none; text-align: left; cursor: pointer; color: inherit; font: inherit; }
    .rm-item__open:focus-visible { outline: 3px solid #EB6E00; outline-offset: 6px; border-radius: 8px; }
    .rm-item__name { font-size: 16.5px; font-weight: 700; line-height: 1.3; color: #111111; }
    .rm-item__desc { font-size: 13.5px; line-height: 1.5; color: #557466; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .rm-item__price { margin-top: auto; padding-top: 8px; font-size: 15px; font-weight: 800; color: #111111; font-variant-numeric: tabular-nums; }
    .rm-item__price small { font-size: 11px; font-weight: 600; color: #557466; }
    .rm-item__img { flex: none; width: 112px; height: 112px; margin: -6px -6px -6px 0; border-radius: 14px; object-fit: cover; cursor: pointer; background: #E6F0EA; }

    .rm-qty { position: absolute; right: 12px; bottom: 12px; }
    .rm-qty__add { width: 40px; height: 40px; border: 0; border-radius: 999px; background: #0E3B2A; color: #fff; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: background .15s ease, transform .15s ease; }
    .rm-qty__add:hover { background: #EB6E00; }
    .rm-qty__add:active { transform: scale(.92); }
    .rm-item.has-img .rm-qty__add { border: 3px solid #fff; width: 44px; height: 44px; }
    .rm-qty__step { display: none; align-items: center; gap: 2px; height: 40px; padding: 3px; border-radius: 999px; background: #0E3B2A; color: #fff; }
    .rm-qty__step button { width: 34px; height: 34px; border: 0; border-radius: 999px; background: transparent; color: #fff; font-size: 12px; cursor: pointer; }
    .rm-qty__step button:hover { background: #EB6E00; }
    .rm-qty__step b { min-width: 22px; text-align: center; font-size: 14px; font-variant-numeric: tabular-nums; }
    .rm-item.is-in { border-color: #006B3F; }
    .rm-item.is-in .rm-qty__add { display: none; }
    .rm-item.is-in .rm-qty__step { display: inline-flex; background: #006B3F; }
    .rm-qty button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

    .rm-none { display: flex; align-items: center; gap: 10px; padding: 26px; border-radius: 20px; background: #fff; border: 1px dashed #8AA99B; color: #557466; font-size: 14px; }
    .rm-none[hidden] { display: none; }

    /* Panier (grand écran) */
    .rm-side { position: sticky; top: var(--rm-top); display: flex; flex-direction: column; gap: 12px; }
    .rm-cart { padding: 20px; border-radius: 22px; background: #fff; border: 1px solid #C3DACD; }
    .rm-cart__title { margin: 0 0 12px; font-family: 'Montserrat', serif; font-size: 20px; font-weight: 700; color: #111111; }
    .rm-cart__empty { text-align: center; padding: 10px 4px 4px; }
    .rm-cart__empty i { width: 54px; height: 54px; border-radius: 999px; background: #E6F0EA; color: #557466; display: inline-flex; align-items: center; justify-content: center; font-size: 19px; }
    .rm-cart__empty p { margin: 12px 0 0; font-size: 13.5px; line-height: 1.55; color: #557466; }
    .rm-cart__full[hidden], .rm-cart__empty[hidden] { display: none; }
    .rm-cart__line { display: flex; justify-content: space-between; align-items: baseline; margin: 0 0 14px; font-size: 14px; color: #333333; }
    .rm-cart__line b { font-size: 20px; color: #111111; font-variant-numeric: tabular-nums; }
    .rm-side__link { display: inline-flex; align-items: center; gap: 8px; padding: 0 6px; font-size: 13.5px; font-weight: 600; color: #333333; text-decoration: underline; text-decoration-color: #8AA99B; text-underline-offset: 3px; }
    .rm-side__link:hover { color: #B85600; }
    .rm-side__link i { color: #EB6E00; font-size: 16px; }
    /* Sur grand écran le récapitulatif remplace le bouton flottant. */
    @media (min-width: 1200px) { .rm-page-cart .tc-fab { display: none !important; } }

    /* Fiche du plat */
    .rm-sheet { position: fixed; inset: 0; z-index: 90; display: flex; align-items: center; justify-content: center; padding: 20px; }
    .rm-sheet[hidden] { display: none; }
    .rm-sheet__overlay { position: absolute; inset: 0; background: rgba(14,59,42,.55); }
    .rm-sheet__box { position: relative; width: min(560px, 100%); max-height: calc(100vh - 40px); overflow-y: auto; border-radius: 26px; background: #FFFFFF; animation: rm-in .22s ease; outline: 0; }
    @keyframes rm-in { from { opacity: 0; transform: translateY(14px); } }
    .rm-sheet__close { position: absolute; top: 14px; right: 14px; z-index: 2; width: 40px; height: 40px; border: 0; border-radius: 999px; background: #fff; color: #111111; cursor: pointer; box-shadow: 0 1px 4px rgba(14,59,42,.2); }
    .rm-sheet__close:hover { background: #0E3B2A; color: #fff; }
    .rm-sheet__media { position: relative; aspect-ratio: 4 / 3; background: #E6F0EA; }
    .rm-sheet__media[hidden] { display: none; }
    .rm-sheet__media img { width: 100%; height: 100%; object-fit: cover; }
    .rm-sheet__nav { position: absolute; top: 50%; width: 38px; height: 38px; margin-top: -19px; border: 0; border-radius: 999px; background: #fff; color: #111111; cursor: pointer; }
    .rm-sheet__nav[hidden], .rm-sheet__count[hidden] { display: none; }
    .rm-sheet__nav.is-prev { left: 12px; } .rm-sheet__nav.is-next { right: 12px; }
    .rm-sheet__nav:hover { background: #EB6E00; color: #fff; }
    .rm-sheet__count { position: absolute; left: 12px; bottom: 12px; padding: 4px 10px; border-radius: 999px; background: rgba(14,59,42,.72); color: #fff; font-size: 12px; font-weight: 700; }
    .rm-sheet__body { padding: 24px 26px 26px; }
    .rm-sheet__media[hidden] + .rm-sheet__body { padding-top: 30px; padding-right: 64px; }
    .rm-sheet__name { margin: 6px 0 0; font-family: 'Montserrat', serif; font-size: 28px; font-weight: 700; line-height: 1.15; color: #111111; }
    .rm-sheet__price { margin: 8px 0 0; font-size: 18px; font-weight: 800; color: #B85600; }
    .rm-sheet__desc { margin: 14px 0 0; font-size: 15px; line-height: 1.65; color: #333333; }
    .rm-sheet__desc:empty { display: none; }
    .rm-sheet__foot { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-top: 22px; padding-top: 18px; border-top: 1px solid #C3DACD; }
    .rm-sheet__qty { display: inline-flex; align-items: center; gap: 4px; height: 46px; padding: 4px; border-radius: 999px; background: #0E3B2A; color: #fff; }
    .rm-sheet__qty button { width: 38px; height: 38px; border: 0; border-radius: 999px; background: transparent; color: #fff; cursor: pointer; }
    .rm-sheet__qty button:hover { background: #EB6E00; }
    .rm-sheet__qty b { min-width: 26px; text-align: center; font-size: 16px; }
    .rm-sheet__qty.is-in { background: #006B3F; }
    .rm-sheet button:focus-visible, .rm-sheet a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

    @media (max-width: 1199px) {
        .rm-layout.has-cart { grid-template-columns: 200px minmax(0, 1fr); }
        .rm-side { display: none; }
    }
    @media (max-width: 899px) {
        .rm-items, .rm-layout.has-cart .rm-items { grid-template-columns: 1fr; }
    }
    @media (max-width: 767px) {
        .rm { --rm-top: 64px; }
        .rm-head { grid-template-columns: auto minmax(0, 1fr); gap: 14px; margin-top: 14px; }
        .rm-head__img { width: 72px; height: 72px; border-radius: 18px; align-self: start; }
        .rm-head__actions { grid-column: 1 / -1; }
        .rm-head__actions .rm-btn { flex: 1; }
        .rm-layout, .rm-layout.has-cart { grid-template-columns: minmax(0, 1fr); gap: 16px; padding-top: 0; border-top: 0; }
        /* Bande collante : recherche + catégories qui défilent horizontalement */
        .rm-nav { z-index: 20; margin: 0 -16px; padding: 10px 16px; background: #E6F0EA; border-bottom: 1px solid #C3DACD; }
        .rm-cats { flex-direction: row; gap: 6px; margin-top: 10px; overflow-x: auto; scrollbar-width: none; }
        .rm-cats::-webkit-scrollbar { display: none; }
        .rm-cats a { flex: none; padding: 8px 14px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; font-size: 13.5px; white-space: nowrap; }
        .rm-cats a.is-active { border-color: #0E3B2A; }
        .rm-sec { scroll-margin-top: calc(var(--rm-top) + 120px); }
        .rm-sec__title { font-size: 22px; }
        .rm-item { min-height: 112px; padding: 14px; padding-right: 58px; }
        .rm-item.has-img { padding-right: 14px; }
        .rm-item__img { width: 96px; height: 96px; }
        .rm-special__price { margin-left: 0; }
        /* Fiche du plat en panneau du bas */
        .rm-sheet { align-items: flex-end; padding: 0; }
        .rm-sheet__box { width: 100%; max-height: 90vh; border-radius: 26px 26px 0 0; padding-bottom: env(safe-area-inset-bottom, 0); }
        .rm-sheet__body { padding: 22px 20px 24px; }
        .rm-sheet__foot .rm-btn { flex: 1; }
    }
    @media (prefers-reduced-motion: reduce) { .rm-sheet__box { animation: none; } }

    /* Boutons aux couleurs de la marque (orange). */
    .rm-cats a.is-active { background: #EB6E00; color: #fff; }
    .rm-qty__add { background: #EB6E00; } .rm-qty__add:hover { background: #B85600; }
    .rm-qty__step { background: #EB6E00; } .rm-qty__step button:hover { background: #B85600; }
    .rm-sheet__qty { background: #EB6E00; } .rm-sheet__qty button:hover { background: #B85600; }
    .rm-sheet__close:hover { background: #EB6E00; color: #fff; }
    .rm-btn.is-line { border-color: #EB6E00; color: #B85600; } .rm-btn.is-line:hover { background: #E6F0EA; }

    /* ════════ Design « application de commande » (2026) ════════
       Bandeau photo plein cadre + carte d'infos flottante ; catégories en colonne flottante ;
       plats en cartes avec vignette (photo ou icône de la catégorie) ; panier vert nuit.
       Aplats de la charte, aucune logique modifiée (mêmes data-*). */
    .rm { --rm-top: 92px; }
    .rm-head { position: relative; display: block; margin: 16px 0 28px; }
    .rm-hero { position: relative; height: 300px; border-radius: 32px; overflow: hidden; background: #0E3B2A; }
    .rm-hero img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .rm-hero::after { content: ''; position: absolute; inset: 0; background: rgba(14,59,42,.28); }
    .rm-hero__icon { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,.25); font-size: 120px; }
    .rm-head__txt { position: relative; z-index: 2; width: min(760px, calc(100% - 48px)); margin: -96px 0 0 24px; padding: 24px 28px; border-radius: 26px; background: #fff; box-shadow: 0 30px 60px -36px rgba(14,59,42,.55); }
    .rm-head__txt::before { content: ''; position: absolute; top: 0; left: 28px; width: 120px; height: 5px; border-radius: 0 0 4px 4px; background: linear-gradient(90deg, #EB6E00 0 33.33%, #fff 33.33% 66.66%, #006B3F 66.66% 100%); box-shadow: 0 0 0 1px rgba(14,59,42,.12); }
    .rm-title { font-size: clamp(30px, 2vw + 20px, 44px); }
    .rm-facts li { padding: 6px 12px; border-radius: 999px; background: #E6F0EA; font-weight: 600; font-size: 13.5px; }
    .rm-facts .is-rate { background: #FDEFE3; }
    .rm-modes span { background: #fff; border: 1px solid #C3DACD; color: #111111; }
    .rm-modes span .ico { color: #006B3F; }
    .rm-head__actions { position: absolute; top: 18px; right: 18px; z-index: 3; }
    .rm-head__actions .ti-round { background: rgba(255,255,255,.92); }
    .rm-head__actions .rm-btn.is-line { background: #fff; border-color: #fff; color: #111111; }
    .rm-head__actions .rm-btn.is-line:hover { background: #EB6E00; border-color: #EB6E00; color: #fff; }

    .rm-special { position: relative; overflow: hidden; padding: 18px 22px 18px 26px; border: 0; border-radius: 22px; background: #EB6E00; color: #fff; }
    .rm-special__tag { padding: 4px 10px; border-radius: 999px; background: #fff; color: #B85600; }
    .rm-special__price { color: #fff; font-size: 18px; }

    .rm-layout { border-top: 0; padding-top: 0; }
    .rm-nav { padding: 14px; border-radius: 24px; background: #fff; box-shadow: 0 18px 40px -30px rgba(14,59,42,.5); }
    .rm-search { border-radius: 999px; background: #E6F0EA; border-color: #E6F0EA; }
    .rm-cats a { border-radius: 14px; }
    .rm-cats a span { min-width: 24px; height: 22px; padding: 0 6px; border-radius: 999px; background: #E6F0EA; display: inline-flex; align-items: center; justify-content: center; color: #333333; }
    .rm-cats a.is-active span { background: rgba(255,255,255,.22); color: #fff; }

    .rm-sec__title { display: flex; align-items: center; gap: 12px; font-size: 24px; }
    .rm-sec__title small { padding: 3px 10px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; }
    .rm-sec__ico { flex: none; width: 42px; height: 42px; border-radius: 14px; background: #0E3B2A; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; }

    .rm-items { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
    .rm-layout.has-cart .rm-items { grid-template-columns: 1fr; }
    .rm-item__price { white-space: nowrap; }
    .rm-sign { font-size: 22px; font-weight: 600; line-height: 1; }
    .rm-item.is-in .rm-item__open { padding-right: 128px; }
    .rm-item, .rm-item.has-img { flex-direction: row-reverse; align-items: stretch; gap: 16px; min-height: 0; padding: 12px; padding-right: 12px; border: 0; border-radius: 24px; background: #fff; box-shadow: 0 14px 34px -28px rgba(14,59,42,.55); transition: transform .2s ease, box-shadow .2s ease; }
    .rm-item:hover { transform: translateY(-2px); box-shadow: 0 22px 44px -28px rgba(14,59,42,.6); }
    .rm-item.is-in { box-shadow: 0 0 0 2px #006B3F, 0 14px 34px -28px rgba(14,59,42,.55); }
    .rm-item__img, .rm-item__ph { flex: none; width: 108px; height: 108px; margin: 0; border-radius: 18px; }
    .rm-item__ph { display: inline-flex; align-items: center; justify-content: center; cursor: pointer; background: #FDEFE3; color: #EB6E00; font-size: 38px; }
    .rm-sec:nth-of-type(even) .rm-item__ph { background: #E6F0EA; color: #006B3F; }
    .rm-item__open { padding: 4px 48px 4px 0; }
    .rm-item__name { font-size: 16px; }
    .rm-item__price { display: inline-flex; align-items: baseline; gap: 4px; padding: 5px 12px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 14.5px; }
    .rm-item__price small { color: #006B3F; }
    .rm-qty { right: 14px; bottom: 14px; }
    .rm-qty__add, .rm-item.has-img .rm-qty__add { width: 42px; height: 42px; border: 0; box-shadow: 0 10px 20px -10px rgba(235,110,0,.9); }
    .rm-item.is-in .rm-qty__step { background: #006B3F; }

    .rm-cart { border: 0; background: #0E3B2A; color: #fff; box-shadow: 0 22px 44px -30px rgba(14,59,42,.7); }
    .rm-cart__title { color: #fff; }
    .rm-cart__empty i, .rm-cart__empty .ico { background: rgba(255,255,255,.1); color: #fff; }
    .rm-cart__empty p, .rm-cart__line { color: rgba(255,255,255,.75); }
    .rm-cart__line b { color: #fff; }

    @media (max-width: 1199px) and (min-width: 900px) { .rm-items, .rm-layout.has-cart .rm-items { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 899px) { .rm-items, .rm-layout.has-cart .rm-items { grid-template-columns: 1fr; } }
    @media (max-width: 767px) {
        .rm { --rm-top: 64px; }
        .rm-hero { height: 190px; border-radius: 24px; }
        .rm-head__txt { width: auto; margin: -56px 12px 0; padding: 20px 18px; }
        .rm-head__txt::before { left: 18px; }
        .rm-head__actions { top: 12px; right: 12px; }
        .rm-head__actions .rm-btn { height: 40px; padding: 0 14px; font-size: 13px; }
        .rm-nav { margin: 0 -16px; border-radius: 0; box-shadow: none; }
        .rm-item__img, .rm-item__ph { width: 92px; height: 92px; }
    }
    /* ════════ Maquette « Chez Fatou » (déc. 2026) ════════ */
    .rm.rmx { --rm-top: 92px; max-width: none; padding: 0 0 56px; }
    .rmx-hero { position: relative; overflow: hidden; background: #022E13; color: #fff; min-height: 380px; }
    .rmx-hero__photo { position: absolute; top: 0; right: 0; bottom: 0; width: 52%; background-size: cover; background-position: center; }
    .rmx-hero__photo::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #022E13 0%, rgba(2,46,19,.85) 18%, rgba(2,46,19,.25) 55%, rgba(2,46,19,0) 100%); }
    .rmx-hero__host { position: absolute; left: 0; bottom: 0; width: 230px; height: auto; max-height: 100%; object-fit: cover; object-position: top; -webkit-mask-image: linear-gradient(90deg, #000 70%, transparent); mask-image: linear-gradient(90deg, #000 70%, transparent); }
    .rmx-hero__in { position: relative; z-index: 2; max-width: 1280px; margin: 0 auto; padding: 22px 24px 64px 250px; }
    .rmx-crumb { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 8px 16px; border-radius: 999px; background: #fff; color: #333333; font-size: 13px; }
    .rmx-crumb a { display: inline-flex; align-items: center; gap: 7px; color: #333333; text-decoration: none; }
    .rmx-crumb a:hover { color: #EB6E00; }
    .rmx-crumb > i { font-size: 9px; color: #8AA99B; }
    .rmx-crumb strong { color: #006B3F; font-weight: 700; }
    .rmx-hero__txt { max-width: 560px; margin-top: 26px; }
    .rmx-kind { display: inline-flex; align-items: center; gap: 8px; margin: 0; padding: 6px 14px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 12px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
    .rmx-title { margin: 14px 0 0; font-family: 'Montserrat', sans-serif; font-size: clamp(32px, 2.6vw + 16px, 52px); font-weight: 800; line-height: 1.05; color: #fff; }
    .rmx-title em { display: block; font-style: italic; color: #EB6E00; }
    .rmx-lead { margin: 14px 0 0; font-size: 15.5px; line-height: 1.6; color: rgba(255,255,255,.88); }
    .rmx-meta { display: flex; flex-wrap: wrap; gap: 8px 0; margin: 18px 0 0; font-size: 14px; color: #fff; }
    .rmx-meta span { display: inline-flex; align-items: center; gap: 8px; padding: 0 16px; border-left: 1px solid rgba(255,255,255,.35); }
    .rmx-meta span:first-child { padding-left: 0; border-left: 0; }
    .rmx-meta i { color: #EB6E00; }
    .rmx-hero__top { position: absolute; top: 22px; right: 24px; display: flex; gap: 10px; align-items: center; }
    .rmx-pill { display: inline-flex; align-items: center; gap: 6px; height: 40px; padding: 0 16px; border-radius: 999px; background: #fff; color: #333333; font-size: 13.5px; }
    .rmx-pill i { color: #EB6E00; } .rmx-pill b { color: #111111; }
    .rmx .rmx-round { width: 40px; height: 40px; border: 0; border-radius: 999px; background: #fff; color: #111111; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; font-size: 15px; text-decoration: none; }
    .rmx .rmx-round:hover, .rmx .rmx-round.is-on { color: #EB6E00; }
    .rmx-hero__modes { position: absolute; right: 24px; bottom: 64px; display: flex; flex-wrap: wrap; gap: 10px; justify-content: flex-end; }
    .rmx-mode { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 18px; border-radius: 999px; background: #fff; color: #111111; font-size: 14px; font-weight: 700; text-decoration: none; }
    .rmx-mode i { color: #006B3F; }
    .rmx-mode.is-main { background: #EB6E00; color: #fff; }
    .rmx-mode.is-main i { color: #fff; }
    .rmx-mode.is-main:hover { background: #B85600; color: #fff; }

    .rmx-tabs { position: relative; z-index: 3; max-width: 1280px; margin: -30px auto 0; padding: 0 24px; }
    .rmx-tabs__kente { position: absolute; top: 8px; height: 44px; width: 70px; object-fit: cover; border-radius: 8px; }
    .rmx-tabs__kente.is-l { left: -60px; } .rmx-tabs__kente.is-r { right: -60px; }
    .rmx-tabs__bar { display: flex; justify-content: space-around; gap: 6px; padding: 8px; border-radius: 18px; background: #fff; box-shadow: 0 18px 40px -26px rgba(2,46,19,.55); overflow-x: auto; scrollbar-width: none; }
    .rmx-tabs__bar::-webkit-scrollbar { display: none; }
    .rmx-tabs__bar a { flex: none; display: inline-flex; align-items: center; gap: 9px; height: 46px; padding: 0 22px; border-radius: 12px; color: #111111; font-size: 15px; font-weight: 700; text-decoration: none; white-space: nowrap; }
    .rmx-tabs__bar a i { color: #006B3F; }
    .rmx-tabs__bar a:hover { background: #F4F8F5; }
    .rmx-tabs__bar a.is-active { background: #EB6E00; color: #fff; }
    .rmx-tabs__bar a.is-active i { color: #fff; }
    .rmx-special { max-width: 1232px; margin: 24px auto 0; }

    .rmx-layout { display: grid; grid-template-columns: 250px minmax(0, 1fr); gap: 26px; align-items: start; max-width: 1280px; margin: 30px auto 0; padding: 0 24px; }
    .rmx-layout.has-cart { grid-template-columns: 250px minmax(0, 1fr) 300px; }
    .rmx-nav, .rmx-order { position: sticky; top: var(--rm-top); border-radius: 18px; background: #fff; overflow: hidden; box-shadow: 0 16px 36px -28px rgba(2,46,19,.5); border: 1px solid #E3ECE6; }
    .rmx-card__head { display: flex; align-items: center; gap: 10px; margin: 0; padding: 16px 20px; background: #022E13; color: #fff; font-size: 17px; font-weight: 800; }
    .rmx-card__head i { color: #EB6E00; }
    .rmx-cats { margin: 0; padding: 10px; list-style: none; display: flex; flex-direction: column; gap: 4px; }
    .rmx-cats a { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 12px; color: #111111; font-size: 15px; font-weight: 600; text-decoration: none; }
    .rmx-cats a > i:first-child { width: 20px; text-align: center; color: #006B3F; }
    .rmx-cats__name { flex: 1; min-width: 0; }
    .rmx-cats__n { min-width: 26px; height: 24px; padding: 0 7px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 12px; font-weight: 700; display: inline-flex; align-items: center; justify-content: center; }
    .rmx-cats__go { display: none; }
    .rmx-cats a:hover { background: #F4F8F5; }
    .rmx-cats a.is-active { background: #EB6E00; color: #fff; }
    .rmx-cats a.is-active > i, .rmx-cats a.is-active .rmx-cats__go { color: #fff; display: inline-block; }
    .rmx-cats a.is-active .rmx-cats__n { display: none; }
    .rmx-cats a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 1px; }

    .rmx-h2 { margin: 0 0 18px; font-family: 'Montserrat', sans-serif; font-size: 28px; font-weight: 800; color: #111111; }
    .rmx-dishes { margin: 0; padding: 0; list-style: none; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; }
    .rmx-dish { display: flex; flex-direction: column; padding: 10px 10px 14px; border-radius: 16px; background: #fff; border: 1px solid #E3ECE6; box-shadow: 0 14px 30px -26px rgba(2,46,19,.5); transition: box-shadow .2s ease, transform .2s ease; }
    .rmx-dish:hover { transform: translateY(-2px); box-shadow: 0 20px 40px -26px rgba(2,46,19,.6); }
    .rmx-dish.is-in { border-color: #006B3F; }
    .rmx-dish__img { width: 100%; aspect-ratio: 4 / 3; border-radius: 12px; object-fit: cover; cursor: pointer; background: #E6F0EA; display: block; }
    .rmx-dish__img.is-ph { display: flex; align-items: center; justify-content: center; color: #006B3F; font-size: 40px; }
    .rmx-dish__name { margin: 12px 4px 0; padding: 0; border: 0; background: none; text-align: left; font: inherit; font-size: 16px; font-weight: 700; line-height: 1.3; color: #111111; cursor: pointer; }
    .rmx-dish__name:hover { color: #006B3F; }
    .rmx-dish__foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin: auto 4px 0; padding-top: 12px; }
    .rmx-dish__price { padding: 6px 12px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 14px; font-weight: 800; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .rmx-dish__add { flex: none; width: 40px; height: 40px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 20px -10px rgba(235,110,0,.9); }
    .rmx-dish__add:hover { background: #B85600; }
    .rmx-dish__step { display: none; align-items: center; gap: 2px; height: 38px; padding: 3px; border-radius: 999px; background: #006B3F; color: #fff; }
    .rmx-dish__step button { width: 30px; height: 30px; border: 0; border-radius: 999px; background: transparent; color: #fff; font-size: 18px; cursor: pointer; }
    .rmx-dish__step button:hover { background: #EB6E00; }
    .rmx-dish__step b { min-width: 20px; text-align: center; font-size: 14px; }
    .rmx-dish.is-in .rmx-dish__add { display: none; }
    .rmx-dish.is-in .rmx-dish__step { display: inline-flex; }
    .rmx-dish button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

    .rmx-side { gap: 18px; }
    .rmx-order__empty p { margin: 0; padding: 20px; font-size: 14px; line-height: 1.55; color: #333333; }
    .rmx-order__full[hidden], .rmx-order__empty[hidden] { display: none; }
    .rmx-order__lines { margin: 0; padding: 8px 16px; list-style: none; max-height: 340px; overflow-y: auto; }
    .rmx-line { display: grid; grid-template-columns: 48px minmax(0, 1fr) auto; gap: 10px; align-items: center; padding: 10px 0; border-bottom: 1px solid #EEF3EF; }
    .rmx-line__img { width: 48px; height: 48px; border-radius: 10px; object-fit: cover; background: #E6F0EA; display: flex; align-items: center; justify-content: center; color: #006B3F; }
    .rmx-line__name { margin: 0; font-size: 14px; font-weight: 700; color: #111111; line-height: 1.3; }
    .rmx-line__price { margin: 2px 0 0; font-size: 13px; color: #EB6E00; font-weight: 700; }
    .rmx-line__ctl { display: flex; align-items: center; gap: 4px; }
    .rmx-line__ctl button { width: 28px; height: 28px; border-radius: 8px; border: 1px solid #C3DACD; background: #fff; color: #111111; cursor: pointer; font-size: 15px; line-height: 1; }
    .rmx-line__ctl button:hover { border-color: #EB6E00; color: #EB6E00; }
    .rmx-line__ctl b { min-width: 20px; text-align: center; font-size: 14px; }
    .rmx-line__ctl .is-del { border: 0; color: #8AA99B; margin-left: 2px; }
    .rmx-order__total { display: flex; justify-content: space-between; align-items: center; margin: 0; padding: 14px 20px; border-top: 1px solid #E3ECE6; font-size: 15px; font-weight: 700; color: #111111; }
    .rmx-order__total small { display: block; font-size: 12px; font-weight: 500; color: #557466; }
    .rmx-order__total b { font-size: 20px; color: #EB6E00; font-variant-numeric: tabular-nums; }
    .rmx-order__go { display: flex; align-items: center; justify-content: center; gap: 10px; width: calc(100% - 32px); height: 50px; margin: 0 16px 16px; border: 0; border-radius: 12px; background: #EB6E00; color: #fff; font-size: 15px; font-weight: 800; cursor: pointer; }
    .rmx-order__go:hover { background: #B85600; }
    .rmx-book { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; gap: 14px; align-items: center; padding: 18px; border-radius: 18px; background: #FDF3E7; border: 1px solid #F6D9B8; color: #333333; font-size: 13px; line-height: 1.45; text-decoration: none; }
    .rmx-book b { display: block; margin-bottom: 3px; font-size: 16px; color: #111111; }
    .rmx-book__ico { width: 46px; height: 46px; border-radius: 12px; background: #EB6E00; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 19px; }
    .rmx-book__go { color: #EB6E00; }
    .rmx-book:hover { border-color: #EB6E00; }
    .rmx .rmx-side, .rmx .rmx-nav { position: sticky; }
    .rmx .rmx-side .rmx-order { position: static; }
    html body .rmx i[class*="fa-"] { background: none !important; border: 0 !important; padding: 0 !important; border-radius: 0 !important; box-shadow: none !important; }

    @media (max-width: 1199px) {
        .rmx-layout.has-cart { grid-template-columns: 230px minmax(0, 1fr); }
        .rmx-dishes { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .rmx-hero__in { padding-left: 24px; }
        .rmx-hero__host { display: none; }
        .rmx-tabs__kente { display: none; }
    }
    @media (max-width: 899px) {
        .rmx-hero { min-height: 0; }
        .rmx-hero__photo { width: 100%; opacity: .35; }
        .rmx-hero__photo::after { background: rgba(2,46,19,.55); }
        .rmx-hero__in { padding: 16px 16px 56px; }
        .rmx-hero__top { position: static; margin-top: 16px; }
        .rmx-hero__modes { position: static; justify-content: flex-start; margin-top: 14px; }
        .rmx-meta span { padding: 0 12px; }
        .rmx-tabs { padding: 0 16px; }
        .rmx-tabs__bar { justify-content: flex-start; }
        .rmx-tabs__bar a { height: 42px; padding: 0 14px; font-size: 14px; }
        .rmx-layout, .rmx-layout.has-cart { grid-template-columns: minmax(0, 1fr); gap: 18px; padding: 0 16px; margin-top: 20px; }
        .rmx-nav { position: static; box-shadow: none; border: 0; background: transparent; overflow: visible; }
        .rmx-nav .rmx-card__head { display: none; }
        .rmx-cats { flex-direction: row; padding: 0; gap: 8px; overflow-x: auto; scrollbar-width: none; }
        .rmx-cats::-webkit-scrollbar { display: none; }
        .rmx-cats a { flex: none; padding: 9px 14px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; font-size: 14px; white-space: nowrap; }
        .rmx-cats a.is-active { border-color: #EB6E00; }
        .rmx-cats a.is-active .rmx-cats__go { display: none; }
        .rmx-h2 { font-size: 22px; margin-bottom: 12px; }
        .rmx-special { margin: 18px 16px 0; }
    }
    @media (max-width: 479px) {
        .rmx-dishes { gap: 12px; }
        .rmx-dish { padding: 8px 8px 12px; }
        .rmx-dish__name { font-size: 14.5px; }
        .rmx-dish__price { padding: 5px 9px; font-size: 12.5px; }
        .rmx-dish__add { width: 36px; height: 36px; }
    }
</style>

<script>
(function () {
    const page = document.querySelector('.rm');
    if (!page) return;
    document.body.classList.add('rm-page-cart');
    const items = Array.from(document.querySelectorAll('[data-rm-item]'));
    const sections = Array.from(document.querySelectorAll('.rm-sec'));
    const links = Array.from(document.querySelectorAll('[data-rm-link]'));
    const catsBox = document.querySelector('[data-rm-cats]');
    const sheet = document.querySelector('[data-rm-sheet]');
    const qtyOf = id => { const el = document.querySelector('.rm-main [data-cart-qty="' + id + '"]'); return el ? Number(el.textContent) || 0 : 0; };
    let current = null;

    function syncSheet() {
        const qtyBox = sheet.querySelector('.rm-sheet__qty');
        if (!current || !qtyBox) return;
        const q = qtyOf(current.dataset.id);
        sheet.querySelector('[data-rm-sheet-qty]').textContent = q;
        qtyBox.classList.toggle('is-in', q > 0);
    }

    // ── Panier : état « dans le panier » des plats + récapitulatif latéral ──
    document.addEventListener('ti-cart:change', function (e) {
        items.forEach(li => li.classList.toggle('is-in', qtyOf(li.dataset.id) > 0));
        const n = e.detail ? e.detail.count : 0, t = e.detail ? e.detail.total : 0;
        const empty = document.querySelector('[data-rm-cart-empty]'), full = document.querySelector('[data-rm-cart-full]');
        if (empty && full) {
            empty.hidden = n > 0; full.hidden = n === 0;
            document.querySelector('[data-rm-cart-count]').textContent = n + ' ' + (n > 1 ? {{ \Illuminate\Support\Js::from(__('plats')) }} : {{ \Illuminate\Support\Js::from(__('plat')) }});
            document.querySelector('[data-rm-cart-total]').textContent = Number(t).toLocaleString('fr-FR');
        }
        syncSheet();
    });

    // ── Catégories en onglets : une seule catégorie affichée à la fois ──
    function setActive(slug, scroll) {
        links.forEach(a => {
            const on = a.dataset.rmLink === slug;
            a.classList.toggle('is-active', on);
            if (on) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current');
            if (on && catsBox && catsBox.scrollWidth > catsBox.clientWidth) {
                catsBox.scrollTo({ left: a.offsetLeft - 16, behavior: 'smooth' });
            }
        });
        sections.forEach(sec => { sec.hidden = sec.dataset.cat !== slug; });
        if (scroll) {
            const main = document.querySelector('.rmx-main');
            if (main && main.getBoundingClientRect().top < 0) main.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
    links.forEach(a => a.addEventListener('click', function (e) { e.preventDefault(); setActive(a.dataset.rmLink, true); }));
    const fromHash = location.hash.startsWith('#cat-') ? location.hash.slice(5) : null;
    if (fromHash && links.some(a => a.dataset.rmLink === fromHash)) setActive(fromHash, false);

    // ── Récapitulatif « Votre commande » : une ligne par plat du panier ──
    const linesBox = document.querySelector('[data-rmx-lines]');
    let dishes = null;
    function dishList() {
        if (dishes) return dishes;
        const cartRoot = document.getElementById('ti-cart');
        if (!cartRoot) return [];
        try { dishes = JSON.parse(cartRoot.dataset.dishes || '[]'); } catch (err) { dishes = []; }
        return dishes;
    }
    const esc = t => String(t == null ? '' : t).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    function renderLines() {
        if (!linesBox || !window.TiCart) return;
        const cart = window.TiCart.get() || {};
        linesBox.innerHTML = Object.keys(cart).filter(id => cart[id] > 0).map(id => {
            const d = dishList().find(x => String(x.id) === String(id));
            if (!d) return '';
            const pic = d.img ? '<img class="rmx-line__img" src="' + esc(d.img) + '" alt="">' : '<span class="rmx-line__img"><i class="fas fa-utensils" aria-hidden="true"></i></span>';
            return '<li class="rmx-line">' + pic + '<div><p class="rmx-line__name">' + esc(d.name) + '</p><p class="rmx-line__price">' + Number(d.price).toLocaleString('fr-FR') + ' FCFA</p></div>'
                + '<div class="rmx-line__ctl"><button type="button" data-cart-step="' + esc(d.id) + '" data-step="-1" aria-label="' + esc({{ \Illuminate\Support\Js::from(__('Un de moins')) }}) + ' : ' + esc(d.name) + '">−</button><b>' + cart[id] + '</b>'
                + '<button type="button" data-cart-step="' + esc(d.id) + '" data-step="1" aria-label="' + esc({{ \Illuminate\Support\Js::from(__('Un de plus')) }}) + ' : ' + esc(d.name) + '">+</button>'
                + '<button type="button" class="is-del" data-cart-remove="' + esc(d.id) + '" aria-label="' + esc({{ \Illuminate\Support\Js::from(__('Retirer')) }}) + ' : ' + esc(d.name) + '"><i class="far fa-trash-can" aria-hidden="true"></i></button></div></li>';
        }).join('');
    }
    document.addEventListener('ti-cart:change', renderLines);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', renderLines); else renderLines();

    // ── Recherche : filtre les plats par nom ou description (sans tenir compte des accents) ──
    const norm = s => (s || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const search = document.querySelector('[data-rm-search]');
    const none = document.querySelector('[data-rm-none]');
    if (search) search.addEventListener('input', function () {
        const q = norm(search.value.trim());
        let shown = 0;
        sections.forEach(sec => {
            let n = 0;
            sec.querySelectorAll('[data-rm-item]').forEach(li => {
                const ok = !q || norm(li.dataset.name + ' ' + li.dataset.desc).includes(q);
                li.hidden = !ok; if (ok) n++;
            });
            sec.hidden = n === 0; shown += n;
            const link = links.find(a => a.dataset.rmLink === sec.dataset.cat);
            if (link) link.parentElement.hidden = n === 0;
        });
        none.hidden = shown > 0;
    });

    // ── Fiche du plat ──
    if (!sheet) return;
    const box = sheet.querySelector('.rm-sheet__box');
    const media = sheet.querySelector('[data-rm-media]');
    const img = sheet.querySelector('[data-rm-img]');
    const count = sheet.querySelector('[data-rm-count]');
    let photos = [], idx = 0, lastFocus = null;

    function showPhoto() {
        img.src = photos[idx] || '';
        const many = photos.length > 1;
        sheet.querySelectorAll('[data-rm-step]').forEach(b => b.hidden = !many);
        count.hidden = !many; count.textContent = (idx + 1) + ' / ' + photos.length;
    }
    function openSheet(li) {
        current = li; lastFocus = document.activeElement;
        photos = JSON.parse(li.dataset.photos || '[]'); idx = 0;
        media.hidden = photos.length === 0; img.alt = li.dataset.name;
        if (photos.length) showPhoto();
        sheet.querySelector('[data-rm-cat]').textContent = li.dataset.cat;
        sheet.querySelector('[data-rm-name]').textContent = li.dataset.name;
        sheet.querySelector('[data-rm-price]').textContent = li.dataset.price;
        sheet.querySelector('[data-rm-desc]').textContent = li.dataset.desc;
        sheet.querySelector('[data-rm-ask]').href = li.dataset.ask;
        syncSheet();
        sheet.hidden = false; document.body.style.overflow = 'hidden';
        box.focus();
    }
    function closeSheet() {
        sheet.hidden = true; document.body.style.overflow = ''; current = null;
        if (lastFocus) lastFocus.focus();
    }
    document.addEventListener('click', function (e) {
        const opener = e.target.closest('[data-rm-open]');
        if (opener) { const li = opener.closest('[data-rm-item]'); if (li) openSheet(li); return; }
        if (sheet.hidden) return;
        if (e.target.closest('[data-rm-close]')) { closeSheet(); return; }
        const step = e.target.closest('[data-rm-step]');
        if (step) { idx = (idx + Number(step.dataset.rmStep) + photos.length) % photos.length; showPhoto(); return; }
        const qs = e.target.closest('[data-rm-sheet-step]');
        if (qs && current && window.TiCart) {
            window.TiCart.set(current.dataset.id, qtyOf(current.dataset.id) + Number(qs.dataset.rmSheetStep));
        }
    });
    document.addEventListener('keydown', function (e) {
        if (sheet.hidden) return;
        if (e.key === 'Escape') closeSheet();
        if (e.key === 'ArrowLeft' && photos.length > 1) { idx = (idx - 1 + photos.length) % photos.length; showPhoto(); }
        if (e.key === 'ArrowRight' && photos.length > 1) { idx = (idx + 1) % photos.length; showPhoto(); }
    });
})();
</script>
