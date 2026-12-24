<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $city->name }} — {{ __('Régions Touristiques') }} — {{ $siteBrand['site_name'] ?? 'Trésors d\'Ivoire' }}</title>
    @include('partials.share-meta', ['title' => $city->name.' — Régions touristiques', 'description' => $city->description, 'image' => $city->cover_image ?: $city->thumbnail])
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>body { font-family: 'Montserrat', sans-serif; background: #FFFFFF; color: #111111; } .font-serif { font-family: 'Montserrat', serif; } html { scroll-behavior: smooth; } @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }</style>
    @include('partials.offer-page-theme')
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
    <style>
        /* ═══ Page destination (maquette « Abidjan ») ═══
           Les bannières contiennent souvent leur propre titre : aucun texte n'est posé dessus,
           le nom de la ville est repris juste en dessous. */
        .tc { font-family: 'Montserrat', sans-serif; color: #111111; }
        .tc * { box-sizing: border-box; }
        /* Icônes nues dans ce bloc (la règle générale du site les met sinon dans une pastille). */
        html body .tc i.ico, html body .tc i[class*="fa-"] { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; color: inherit; }
        html body .tc .ico > svg { width: 1.15em !important; height: 1.15em !important; }
        .tc-wrap { max-width: 1280px; margin: 0 auto; padding: 0 32px; }
        .tc a:focus-visible, .tc button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        /* Héros : diaporama des bannières + bandeau de vignettes (incontournables) */
        .tc-hero { position: relative; overflow: hidden; background: #0A4A2A; }
        .tc-hero::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; z-index: 2; width: 16px; background: repeating-linear-gradient(180deg, #EB6E00 0 14px, #F4B860 14px 20px, #006B3F 20px 34px); opacity: .9; }
        .tc-slides { position: relative; height: clamp(300px, 36vw, 500px); }
        .tc-slide { position: absolute; inset: 0; margin: 0; opacity: 0; transition: opacity .6s ease; }
        .tc-slide.is-on { opacity: 1; }
        .tc-slide img { width: 100%; height: 100%; object-fit: cover; object-position: left center; }
        .tc-slide::after { content: ''; position: absolute; inset: auto 0 0 0; height: 46%; background: linear-gradient(0deg, rgba(4,40,22,.78), rgba(4,40,22,0)); }
        .tc-hero__empty { display: flex; align-items: center; justify-content: center; height: 100%; color: #fff; font-size: 64px; background: linear-gradient(120deg, #0A4A2A, #006B3F); }
        .tc-dots { position: absolute; top: 16px; right: 20px; z-index: 3; display: flex; gap: 6px; }
        .tc-dots button { width: 8px; height: 8px; padding: 0; border: 0; border-radius: 999px; background: rgba(255,255,255,.6); cursor: pointer; transition: width .2s ease, background .2s ease; }
        .tc-dots button.is-on { width: 24px; background: #fff; }
        .tc-strip { position: absolute; left: 0; right: 0; bottom: 14px; z-index: 3; }
        .tc-strip__in { position: relative; max-width: 1280px; margin: 0 auto; padding: 0 64px; }
        .tc-strip__row { display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; }
        .tc-strip__row::-webkit-scrollbar { display: none; }
        .tc-thumb { position: relative; flex: 0 0 calc((100% - 48px) / 5); height: 104px; overflow: hidden; scroll-snap-align: start; border: 2.5px solid rgba(255,255,255,.92); border-radius: 14px; background: #0F6A3A; color: #fff !important; box-shadow: 0 10px 22px -12px rgba(0,0,0,.6); }
        .tc-thumb img { width: 100%; height: 100%; object-fit: cover; transition: transform .35s ease; }
        .tc-thumb:hover img { transform: scale(1.06); }
        .tc-thumb:first-child { border-color: #EB6E00; }
        .tc-thumb span { position: absolute; left: 0; right: 0; bottom: 0; padding: 18px 10px 7px; background: linear-gradient(0deg, rgba(0,0,0,.75), rgba(0,0,0,0)); font-size: 12.5px; font-weight: 700; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .tc-thumb__ph { display: flex; align-items: center; justify-content: center; height: 100%; font-size: 30px; opacity: .8; }
        .tc-arrow { position: absolute; top: 50%; z-index: 2; display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; margin-top: -21px; border: 0; border-radius: 50%; background: #fff; color: #111111; box-shadow: 0 8px 18px -8px rgba(0,0,0,.5); cursor: pointer; }
        html body .tc-arrow .ico { font-size: 20px !important; }
        .tc-arrow:hover { background: #EB6E00; color: #fff; }
        .tc-arrow.is-prev { left: 12px; } .tc-arrow.is-next { right: 12px; }

        /* Présentation */
        .tc-intro { display: grid; grid-template-columns: minmax(0, .9fr) minmax(0, 1.25fr) 300px; gap: 28px; align-items: center; padding: 22px 0 6px; }
        .tc-pills { display: flex; flex-wrap: wrap; gap: 8px; }
        .tc-pills > * { display: inline-flex; align-items: center; gap: 6px; height: 28px; padding: 0 12px; border-radius: 999px; background: #EEF2EF; color: #333333 !important; font-size: 12.5px; font-weight: 600; }
        .tc-pills a:hover { background: #E1ECE5; }
        .tc-pills .is-star { background: #EB6E00; color: #fff !important; font-weight: 800; text-transform: uppercase; }
        html body .tc-pills .ico { font-size: 14px !important; }
        .tc-title { margin: 10px 0 0; font-size: clamp(40px, 2.6vw + 22px, 62px); font-weight: 900; line-height: 1; letter-spacing: -.02em; color: #006B3F; }
        .tc-region { display: flex; align-items: center; gap: 8px; margin: 10px 0 0; font-size: 15px; color: #333333; }
        html body .tc-region .ico { font-size: 18px !important; color: #EB6E00; }
        .tc-desc { margin: 0; font-size: 15px; line-height: 1.6; color: #333333; display: -webkit-box; -webkit-line-clamp: 5; line-clamp: 5; -webkit-box-orient: vertical; overflow: hidden; }
        .tc-map { position: relative; display: flex; align-items: flex-end; min-height: 118px; padding: 14px 16px; overflow: hidden; border-radius: 16px; background: #0A4A2A center / cover no-repeat; color: #fff !important; box-shadow: 0 14px 30px -20px rgba(17,17,17,.6); }
        .tc-map::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(4,40,22,.92), rgba(4,40,22,.35)); }
        .tc-map > * { position: relative; }
        .tc-map__go { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 46px; height: 46px; margin-right: 12px; border-radius: 50%; background: #EB6E00; }
        html body .tc-map__go .ico { font-size: 22px !important; }
        .tc-map b { display: block; font-size: 15.5px; font-weight: 800; line-height: 1.2; }
        .tc-map small { display: block; font-size: 13px; opacity: .9; }
        .tc-map__row { display: flex; align-items: center; }

        /* Raccourcis */
        .tc-quick { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin: 20px 0 0; padding: 0; list-style: none; }
        .tc-quick a { display: flex; align-items: center; gap: 14px; height: 100%; min-height: 66px; padding: 10px 16px; border-radius: 16px; background: #fff; border: 1px solid #E5E9E6; color: #111111 !important; box-shadow: 0 10px 24px -20px rgba(17,17,17,.55); transition: transform .2s ease; }
        .tc-quick a:hover { transform: translateY(-2px); }
        .tc-quick span { display: flex; flex-direction: column; min-width: 0; font-size: 12.5px; line-height: 1.25; }
        .tc-quick b { font-size: 15px; font-weight: 800; }
        html body .tc-quick .ico { font-size: 28px !important; color: #006B3F; }
        .tc-quick .is-orange a { background: #EB6E00; border-color: #EB6E00; color: #fff !important; }
        .tc-quick .is-green a { background: #006B3F; border-color: #006B3F; color: #fff !important; }
        html body .tc-quick .is-orange .ico, html body .tc-quick .is-green .ico { color: #fff; }

        /* Onglets + actions */
        .tc-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-top: 20px; }
        .tc-tabs { display: flex; gap: 4px; padding: 5px; overflow-x: auto; scrollbar-width: none; border-radius: 14px; background: #fff; border: 1px solid #E5E9E6; box-shadow: 0 10px 24px -20px rgba(17,17,17,.5); }
        .tc-tabs::-webkit-scrollbar { display: none; }
        .tc-tabs a { display: inline-flex; flex: none; align-items: center; gap: 9px; height: 42px; padding: 0 16px; border-radius: 10px; font-size: 14.5px; font-weight: 700; color: #111111 !important; white-space: nowrap; }
        html body .tc-tabs a .ico { font-size: 19px !important; color: #006B3F; }
        .tc-tabs a:hover { background: #F0F6F2; }
        .tc-tabs a.is-active { background: #006B3F; color: #fff !important; }
        html body .tc-tabs a.is-active .ico { color: #fff; }
        .tc-acts { display: flex; gap: 10px; }
        .tc-act { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 18px; border-radius: 999px; border: 1.5px solid #D6DDD8; background: #fff; color: #111111 !important; font-size: 13.5px; font-weight: 700; cursor: pointer; }
        .tc-act.is-orange { border-color: #EB6E00; color: #B85600 !important; }
        html body .tc-act .ico { font-size: 18px !important; }
        .tc-act:hover { background: #F5F9F6; }

        /* Sections */
        .tc-main { display: flex; flex-direction: column; gap: 44px; padding: 34px 0 64px; }
        .tc-sec { scroll-margin-top: 150px; }
        .tc-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 10px 20px; margin-bottom: 18px; }
        .tc-h2 { position: relative; margin: 0; padding-bottom: 10px; font-size: clamp(25px, 1vw + 18px, 32px); font-weight: 800; line-height: 1.15; color: #111111; }
        .tc-h2::after { content: none; position: absolute; left: 0; bottom: 0; width: 64px; height: 5px; border-radius: 3px; background: #EB6E00; }
        .tc-more { display: inline-flex; align-items: center; gap: 6px; font-size: 14.5px; font-weight: 700; color: #EB6E00 !important; }
        .tc-more:hover { text-decoration: underline; text-underline-offset: 3px; }

        .tc-carousel { position: relative; }
        .tc-sites { display: flex; gap: 16px; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; padding: 4px 2px 14px; }
        .tc-sites::-webkit-scrollbar { display: none; }
        .tc-site { flex: 0 0 calc((100% - 48px) / 4); display: flex; flex-direction: column; overflow: hidden; scroll-snap-align: start; border-radius: 16px; background: #fff; border: 1px solid #E5E9E6; color: #111111 !important; box-shadow: 0 12px 28px -22px rgba(17,17,17,.55); transition: transform .2s ease; }
        .tc-site:hover { transform: translateY(-3px); }
        .tc-site__img { position: relative; height: 170px; overflow: hidden; background: #E6F0EA; }
        .tc-site__img img { position: relative; width: 100%; height: 100%; object-fit: cover; }
        .tc-site__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 40px; }
        .tc-site__star { position: absolute; top: 10px; left: 10px; display: inline-flex; align-items: center; gap: 5px; height: 26px; padding: 0 10px; border-radius: 999px; background: #fff; color: #B85600; font-size: 11.5px; font-weight: 800; }
        html body .tc-site__star .ico { font-size: 13px !important; }
        .tc-site__body { padding: 12px 14px 14px; }
        .tc-site__body small { display: block; font-size: 11px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #EB6E00; }
        .tc-site__body b { display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; margin-top: 2px; font-size: 16.5px; font-weight: 800; line-height: 1.2; }
        .tc-site__body p { margin: 4px 0 0; font-size: 13px; line-height: 1.4; color: #333333; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .tc-carousel .tc-arrow { top: 42%; }
        .tc-carousel .tc-arrow.is-next { right: -14px; background: #EB6E00; color: #fff; }
        .tc-carousel .tc-arrow.is-prev { left: -14px; }

        .tc-cats { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 12px; }
        .tc-cat { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; min-height: 88px; padding: 12px 8px; border-radius: 14px; text-align: center; color: #111111 !important; transition: transform .2s ease, box-shadow .2s ease; }
        .tc-cat:hover { transform: translateY(-2px); box-shadow: 0 12px 24px -18px rgba(17,17,17,.5); }
        .tc-cat__ic { display: flex; align-items: center; justify-content: center; width: 40px; height: 40px; font-size: 30px; }
        .tc-cat__ic img { width: 40px; height: 40px; object-fit: contain; }
        .tc-cat b { font-size: 13.5px; font-weight: 700; line-height: 1.2; }
        .tc-cat small { font-size: 11.5px; font-weight: 600; color: #555555; }

        .tc-stays { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; align-items: stretch; }

        .tc-plan { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 18px; align-items: center; padding: 26px 30px; border-radius: 24px; background: linear-gradient(90deg, #0A4A2A, #0F6A3A); color: #fff; }
        .tc-plan h2 { margin: 0; font-size: clamp(22px, 1vw + 16px, 28px); font-weight: 800; color: #fff; }
        .tc-plan p { margin: 6px 0 0; font-size: 15px; color: #DCEBE2; }
        .tc-plan__btns { display: flex; flex-wrap: wrap; gap: 10px; }
        .tc-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 50px; padding: 0 22px; border-radius: 999px; font-size: 15px; font-weight: 800; white-space: nowrap; }
        html body .tc-btn .ico { font-size: 19px !important; }
        .tc-btn.is-main { background: #EB6E00; color: #fff !important; } .tc-btn.is-main:hover { background: #D46200; }
        .tc-btn.is-line { border: 2px solid rgba(255,255,255,.85); color: #fff !important; } .tc-btn.is-line:hover { background: rgba(255,255,255,.1); }
        .tc-empty { padding: 28px; border-radius: 18px; background: #F5F9F6; border: 1px dashed #8AA99B; text-align: center; color: #333333; font-size: 14px; }

        @media (max-width: 1100px) {
            .tc-intro { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
            .tc-intro .tc-map { grid-column: 1 / -1; }
            .tc-quick { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .tc-cats { grid-template-columns: repeat(5, minmax(0, 1fr)); }
            .tc-site { flex-basis: calc((100% - 32px) / 3); }
            .tc-thumb { flex-basis: calc((100% - 36px) / 4); }
        }
        @media (max-width: 1023px) { .tc-stays { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 767px) {
            .tc-wrap { padding: 0 16px; }
            .tc-hero::before { width: 10px; }
            .tc-slides { height: auto; aspect-ratio: 16 / 9; }
            .tc-slide::after { display: none; }
            .tc-strip { position: static; padding: 10px 0 12px; background: #0A4A2A; }
            .tc-strip__in { padding: 0 16px; }
            .tc-strip .tc-arrow { display: none; }
            .tc-thumb { flex-basis: 42%; height: 86px; }
            .tc-intro { grid-template-columns: minmax(0, 1fr); gap: 14px; }
            .tc-quick { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .tc-quick li:last-child:nth-child(odd) { grid-column: 1 / -1; }
            .tc-bar { flex-direction: column; align-items: stretch; }
            .tc-acts { justify-content: flex-end; }
            .tc-site { flex-basis: 78%; }
            .tc-carousel .tc-arrow { display: none; }
            .tc-cats { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
            .tc-stays { grid-template-columns: minmax(0, 1fr); }
            .tc-plan { grid-template-columns: minmax(0, 1fr); padding: 22px; }
            .tc-main { padding-bottom: 110px; }
        }
        @media (prefers-reduced-motion: reduce) { .tc-slide, .tc-thumb img, .tc-site, .tc-quick a, .tc-cat { transition: none; } }
    </style>
</head>
<body class="dx text-[#0E3B2A] min-h-screen">
    @include('partials.page-background')
    @include('partials.public-top-nav')
@php
    $cover = $city->cover_image ?: $city->thumbnail;
    $banners = $city->bannerList();
    if (! $banners && $cover) $banners = [$cover];
    $sitesCount = $sites->count();
    $accomsCount = \App\Models\Accommodation::where('city_id', $city->id)->where('is_active', 1)->count();
    $restoCount = \App\Models\Restaurant::active()->where('city_id', $city->id)->count();
    $region = $city->district ?: $city->region_administrative;
    $sources = $city->sources ?? [];
    $siteImg = fn ($s) => $s->media->first()?->url ?: $s->thumbnail;
    $mapsUrl = $city->latitude && $city->longitude ? 'https://www.google.com/maps/search/?api=1&query='.$city->latitude.','.$city->longitude : null;
    $quick = array_values(array_filter([
        $sitesCount ? ['is-orange', '#incontournables', 'camera', __('À voir & à faire'), trans_choice(':count site|:count sites', $sitesCount)] : null,
        ['', $accommodations->isNotEmpty() ? '#ou-dormir' : route('accommodations.index'), 'bed', __('Où dormir'), trans_choice(':count hébergement|:count hébergements', $accomsCount)],
        ['is-green', route('restaurant.index', ['ville' => $city->id]), 'chef-hat', __('Où manger'), trans_choice(':count restaurant|:count restaurants', $restoCount)],
        ['is-orange', route('transport-company.index'), 'bus', __('Se déplacer'), __('Transferts & locations')],
        ['', route('events.index', ['ville' => $city->name]), 'calendar', __('Agenda'), __('Événements à venir')],
    ]));
@endphp
<main class="tc">
    {{-- ══ HÉROS ══ --}}
    <section class="tc-hero" aria-label="{{ __('Bannières de :c', ['c' => $city->name]) }}" @if(count($banners) > 1) data-tc-slider aria-roledescription="carrousel" @endif>
        <div class="tc-slides">
            @forelse($banners as $i => $b)
                <figure class="tc-slide {{ $i === 0 ? 'is-on' : '' }}" @if(count($banners) > 1) aria-roledescription="diapositive" aria-label="{{ ($i + 1).' / '.count($banners) }}" @endif @if($i > 0) aria-hidden="true" @endif>
                    <img src="{{ $b }}" alt="{{ __('Bannière :c', ['c' => $city->name]) }}" decoding="async" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                </figure>
            @empty
                <div class="tc-hero__empty"><x-icon name="city" /></div>
            @endforelse
        </div>
        @if(count($banners) > 1)
            <div class="tc-dots" role="tablist" aria-label="{{ __('Choisir une bannière') }}">
                @foreach($banners as $i => $b)
                    <button type="button" role="tab" class="{{ $i === 0 ? 'is-on' : '' }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" aria-label="{{ __('Bannière :n', ['n' => $i + 1]) }}" data-tc-dot="{{ $i }}"></button>
                @endforeach
            </div>
        @endif
        @if($sites->isNotEmpty())
            <div class="tc-strip">
                <div class="tc-strip__in" data-tc-scroller>
                    @if($sites->count() > 5)<button type="button" class="tc-arrow is-prev" data-dir="-1" aria-label="{{ __('Précédent') }}"><x-icon name="alt-arrow-left" /></button>@endif
                    <div class="tc-strip__row" data-row>
                        @foreach($sites as $site)
                            @php $img = $siteImg($site); @endphp
                            <a href="{{ route('tourist.site', $site->slug) }}" class="tc-thumb">
                                @if($img)<img src="{{ $img }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">@else<span class="tc-thumb__ph"><i class="{{ $site->category?->icon ?: 'fas fa-landmark' }}" aria-hidden="true"></i></span>@endif
                                <span>{{ $site->name }}</span>
                            </a>
                        @endforeach
                    </div>
                    @if($sites->count() > 5)<button type="button" class="tc-arrow is-next" data-dir="1" aria-label="{{ __('Suivant') }}"><x-icon name="alt-arrow-right" /></button>@endif
                </div>
            </div>
        @endif
    </section>

    <div class="tc-wrap">
        {{-- ══ PRÉSENTATION ══ --}}
        <header class="tc-intro">
            <div>
                <div class="tc-pills">
                    <a href="{{ route('tourist.cities') }}">{{ __('Côte d\'Ivoire') }}</a>
                    <a href="{{ route('tourist.cities') }}">{{ __('Destinations & villes') }}</a>
                    @if($city->is_featured)<span class="is-star"><x-icon name="map-point" />{{ __('Destination phare') }}</span>@endif
                </div>
                <h1 class="tc-title">{{ $city->name }}</h1>
                @if($region)<p class="tc-region"><x-icon name="map-point" />{{ $region }}@if($city->region_administrative && $city->district && mb_strtolower($city->region_administrative) !== mb_strtolower($city->district)), {{ $city->region_administrative }}@endif</p>@endif
            </div>
            <div>@if($city->description)<p class="tc-desc">{{ $city->localized('description') }}</p>@endif</div>
            @if($mapsUrl)
                <a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="tc-map" @if($cover) style="background-image:url('{{ $city->thumbnail ?: $cover }}')" @endif>
                    <span class="tc-map__row"><span class="tc-map__go"><x-icon name="map" /></span><span><b>{{ __('Découvrir :c sur la carte', ['c' => $city->name]) }}</b><small>Google Maps</small></span></span>
                </a>
            @elseif($city->website)
                <a href="{{ $city->website }}" target="_blank" rel="noopener" class="tc-map"><span class="tc-map__row"><span class="tc-map__go"><x-icon name="global" /></span><span><b>{{ __('Site officiel') }}</b></span></span></a>
            @endif
        </header>

        {{-- ══ RACCOURCIS ══ --}}
        <ul class="tc-quick">
            @foreach($quick as $q)
                <li class="{{ $q[0] }}"><a href="{{ $q[1] }}"><x-icon name="{{ $q[2] }}" /><span><b>{{ $q[3] }}</b>{{ $q[4] }}</span></a></li>
            @endforeach
        </ul>

        <div class="tc-bar">
            <nav class="tc-tabs" data-ox-tabs aria-label="{{ __('Sections de la page') }}">
                @if($sites->isNotEmpty())<a href="#incontournables"><x-icon name="widget" />{{ __('Incontournables') }}</a>@endif
                <a href="#categories"><x-icon name="list" />{{ __('Catégories') }}</a>
                @if($accommodations->isNotEmpty())<a href="#ou-dormir"><x-icon name="bed" />{{ __('Où dormir') }}</a>@endif
                <a href="#preparer"><x-icon name="info-circle" />{{ __('Pratique') }}</a>
            </nav>
            <div class="tc-acts">
                @if($mapsUrl)<a href="{{ $mapsUrl }}" target="_blank" rel="noopener noreferrer" class="tc-act is-orange"><x-icon name="map" />{{ __('Voir sur la carte') }}</a>@endif
                <button type="button" class="tc-act" data-place-share="{{ url()->current() }}" data-place-title="{{ $city->name }}"><x-icon name="share" />{{ __('Partager') }}</button>
            </div>
        </div>

        <div class="tc-main">
            {{-- ══ INCONTOURNABLES ══ --}}
            @if($sites->isNotEmpty())
                <section class="tc-sec" id="incontournables">
                    <div class="tc-head"><h2 class="tc-h2">{{ __('Les incontournables de :c', ['c' => $city->name]) }}</h2></div>
                    <div class="tc-carousel" data-tc-scroller>
                        @if($sites->count() > 4)<button type="button" class="tc-arrow is-prev" data-dir="-1" aria-label="{{ __('Précédent') }}"><x-icon name="alt-arrow-left" /></button>@endif
                        <div class="tc-sites" data-row>
                            @foreach($sites as $site)
                                @php $img = $siteImg($site); $col = $site->category?->color ?: '#EB6E00'; @endphp
                                <a href="{{ route('tourist.site', $site->slug) }}" class="tc-site">
                                    <span class="tc-site__img">
                                        <span class="tc-site__ph" style="background: {{ $col }}1a; color: {{ $col }}"><i class="{{ $site->category?->icon ?: 'fas fa-landmark' }}" aria-hidden="true"></i></span>
                                        @if($img)<img src="{{ $img }}" alt="{{ $site->name }}" loading="lazy" decoding="async" onerror="this.remove()">@endif
                                        @if($site->is_featured)<span class="tc-site__star"><x-icon name="star" />{{ __('Incontournable') }}</span>@endif
                                    </span>
                                    <span class="tc-site__body">
                                        @if($site->category)<small>{{ $site->category->name }}</small>@endif
                                        <b>{{ $site->name }}</b>
                                        @if($site->short_description)<p>{{ $site->short_description }}</p>@endif
                                    </span>
                                </a>
                            @endforeach
                        </div>
                        @if($sites->count() > 4)<button type="button" class="tc-arrow is-next" data-dir="1" aria-label="{{ __('Suivant') }}"><x-icon name="alt-arrow-right" /></button>@endif
                    </div>
                </section>
            @endif

            {{-- ══ CATÉGORIES ══ --}}
            <section class="tc-sec" id="categories">
                <div class="tc-head"><h2 class="tc-h2">{{ __('Catégories touristiques') }}</h2></div>
                @if($categories->isEmpty())
                    <p class="tc-empty">{{ __('Aucune catégorie touristique disponible pour') }} {{ $city->name }}.</p>
                @else
                    <div class="tc-cats">
                        @foreach($categories as $cat)
                            @php $col = $cat->color ?: '#EB6E00'; $n = $cat->sites_count + ($cat->accoms_count ?? 0); @endphp
                            <a href="{{ route('tourist.category', [$city->slug, $cat->slug]) }}" class="tc-cat" style="background: {{ $col }}14; border: 1px solid {{ $col }}26">
                                <span class="tc-cat__ic" style="color: {{ $col }}">@if($cat->icon_image_url)<img src="{{ $cat->icon_image_url }}" alt="">@else<i class="{{ $cat->icon ?: 'fas fa-tag' }}" aria-hidden="true"></i>@endif</span>
                                <b>{{ $cat->name }}</b>
                                @if($n)<small>{{ trans_choice(':count adresse|:count adresses', $n) }}</small>@endif
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            {{-- ══ OÙ DORMIR ══ --}}
            @if($accommodations->isNotEmpty())
                <section class="tc-sec" id="ou-dormir">
                    <div class="tc-head">
                        <h2 class="tc-h2">{{ __('Où dormir à :c', ['c' => $city->name]) }}</h2>
                        <a href="{{ route('accommodations.index') }}" class="tc-more">{{ __('Voir tous les hébergements') }}<x-icon name="arrow-right" /></a>
                    </div>
                    <div class="tc-stays">
                        @foreach($accommodations as $acc)
                            @include('partials.home-sector-card', ['it' => \App\Support\HomeSectorShowcase::card($acc, 'hotels')])
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ══ PRATIQUE ══ --}}
            <section class="tc-plan tc-sec" id="preparer">
                <div>
                    <h2>{{ __('Envie de découvrir :c ?', ['c' => $city->name]) }}</h2>
                    <p>{{ __('Composez votre séjour jour par jour : sites, hébergements et budget.') }}</p>
                </div>
                <div class="tc-plan__btns">
                    <a href="{{ route('trip.create') }}" class="tc-btn is-main" id="reserver"><x-icon name="route" />{{ __('Planifier mon séjour') }}</a>
                    @if($city->website)<a href="{{ $city->website }}" target="_blank" rel="noopener" class="tc-btn is-line"><x-icon name="global" />{{ __('Site officiel') }}</a>@endif
                </div>
            </section>
        </div>
    </div>
</main>

<div class="ox-bar" data-ox-bar>
    <span><small>{{ __('Destination') }}</small><b>{{ $city->name }}</b></span>
    <a href="{{ route('trip.create') }}"><x-icon name="route" />{{ __('Planifier') }}</a>
</div>

@include('partials.sources-list', ['sources' => $sources])
@include('partials.homepage-footer')
@include('partials.place-card-script')
<script>
/* Diaporama des bannières : défilement automatique (pause si l'onglet est caché ; désactivé si l'utilisateur
   limite les animations), points, glisser au doigt. */
(function () {
    var root = document.querySelector('[data-tc-slider]');
    if (!root) return;
    var slides = root.querySelectorAll('.tc-slide'), dots = root.querySelectorAll('[data-tc-dot]');
    var i = 0, timer = null, reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function go(n) {
        i = (n + slides.length) % slides.length;
        slides.forEach(function (s, k) { s.classList.toggle('is-on', k === i); s.setAttribute('aria-hidden', k === i ? 'false' : 'true'); });
        dots.forEach(function (d, k) { d.classList.toggle('is-on', k === i); d.setAttribute('aria-selected', k === i ? 'true' : 'false'); });
    }
    function play() { stop(); if (!reduce) timer = setInterval(function () { if (!document.hidden) go(i + 1); }, 4000); }
    function stop() { if (timer) clearInterval(timer); timer = null; }
    dots.forEach(function (d) { d.addEventListener('click', function () { go(+d.dataset.tcDot); play(); }); });
    var x0 = null, box = root.querySelector('.tc-slides');
    box.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; stop(); }, { passive: true });
    box.addEventListener('touchend', function (e) { if (x0 === null) return; var dx = e.changedTouches[0].clientX - x0; if (Math.abs(dx) > 40) go(i + (dx < 0 ? 1 : -1)); x0 = null; play(); });
    play();
})();
/* Rangées défilantes (vignettes du héros, incontournables) : flèches = une « page » de cartes. */
document.querySelectorAll('[data-tc-scroller]').forEach(function (s) {
    var row = s.querySelector('[data-row]');
    s.querySelectorAll('.tc-arrow').forEach(function (b) {
        b.addEventListener('click', function () { row.scrollBy({ left: (+b.dataset.dir) * row.clientWidth * 0.9, behavior: 'smooth' }); });
    });
});
</script>
</body>
</html>
