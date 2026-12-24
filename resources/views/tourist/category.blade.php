<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $category->name }} à {{ $city->name }} — {{ $siteBrand['site_name'] ?? 'Trésors d\'Ivoire' }}</title>
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>
        body { font-family: 'Montserrat', sans-serif; }
        .font-serif { font-family: 'Montserrat', serif; }
        html:not(.dark) body { background: #FFFFFF; color: #111111; }
        /* Hébergements : la carte .ti-place-card porte le cadre ; l'enveloppe .accom-card (module séjour) reste invisible. */
        html:not(.dark) .accom-card.is-wrap, html:not(.dark) .accom-card.is-wrap:hover { border: 0 !important; background: transparent !important; box-shadow: none !important; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
    <style>
        /* ═══ Page thème d'une destination (maquette « Parcs & Réserves Naturelles ») ═══ */
        .cx { font-family: 'Montserrat', sans-serif; color: #111111; }
        .cx * { box-sizing: border-box; }
        /* Icônes nues dans ce bloc (la règle générale du site les met sinon dans une pastille). */
        html body .cx i.ico, html body .cx i[class*="fa-"] { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; color: inherit; }
        html body .cx .ico > svg { width: 1.15em !important; height: 1.15em !important; }
        .cx a:focus-visible, .cx button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
        .cx-wrap { max-width: 1280px; margin: 0 auto; padding: 0 32px; }

        /* Héros */
        .cx-hero { position: relative; overflow: hidden; min-height: 420px; background: linear-gradient(90deg, #0A4A2A 0%, #006B3F 60%); color: #fff; }
        .cx-hero__photo { position: absolute; top: 0; right: 0; bottom: 0; left: 36%; background-size: cover; background-position: center; }
        .cx-hero__photo::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #04532F 0%, rgba(4,83,47,.85) 10%, rgba(4,83,47,.3) 28%, rgba(4,83,47,0) 45%); }
        .cx-hero__mark { position: absolute; right: max(40px, calc(50% - 560px)); top: 50%; transform: translateY(-58%); font-size: 220px; line-height: 1; color: rgba(255,255,255,.08); pointer-events: none; }
        .cx-hero__in { position: relative; z-index: 1; max-width: 1280px; margin: 0 auto; padding: 18px 32px 104px; }
        .cx-hero__txt { max-width: 640px; }
        .cx-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 9px; margin: 0; padding: 0; list-style: none; font-size: 14px; font-weight: 600; }
        .cx-crumb a { color: #fff !important; } .cx-crumb a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .cx-crumb li + li::before { content: '›'; margin-right: 9px; font-size: 17px; opacity: .9; }
        .cx-crumb svg { display: block; width: 17px; height: 17px; }
        .cx-badge { display: inline-flex; align-items: center; gap: 8px; height: 34px; margin-top: 20px; padding: 0 16px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 13.5px; font-weight: 800; text-transform: uppercase; }
        html body .cx-badge i { font-size: 15px !important; }
        .cx-title { margin: 12px 0 0; font-size: clamp(36px, 2.8vw + 18px, 60px); font-weight: 900; line-height: 1.04; letter-spacing: -.015em; color: #fff !important; }
        .cx-title em { font-style: normal; color: #EB6E00 !important; }
        .cx-lead { max-width: 52ch; margin: 14px 0 0; font-size: 17.5px; line-height: 1.45; color: #fff !important; }
        .cx-hero__btns { display: flex; flex-wrap: wrap; align-items: center; gap: 14px 22px; margin-top: 22px; }
        .cx-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 50px; padding: 0 24px; border-radius: 999px; font-size: 15px; font-weight: 800; white-space: nowrap; }
        html body .cx-btn .ico { font-size: 19px !important; }
        .cx-btn.is-green { background: #1E9C55; color: #fff !important; } .cx-btn.is-green:hover { background: #18864A; }
        .cx-btn.is-orange { background: #EB6E00; color: #fff !important; } .cx-btn.is-orange:hover { background: #D46200; }
        .cx-link { display: inline-flex; align-items: center; gap: 12px; color: #fff !important; font-size: 15px; font-weight: 700; line-height: 1.2; }
        .cx-link__ring { display: inline-flex; align-items: center; justify-content: center; width: 46px; height: 46px; border: 2px solid #fff; border-radius: 50%; }
        html body .cx-link__ring .ico { font-size: 20px !important; }
        .cx-link small { display: block; font-size: 13px; font-weight: 500; opacity: .9; }

        /* Chiffres clés */
        .cx-stats { position: relative; z-index: 3; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: -64px 0 0; padding: 14px 8px; list-style: none; border-radius: 18px; background: #fff; box-shadow: 0 18px 40px -22px rgba(17,17,17,.5); }
        .cx-stats li { display: flex; align-items: center; gap: 14px; padding: 6px 22px; }
        .cx-stats li + li { border-left: 1px solid #E5E9E6; }
        html body .cx-stats .ico { font-size: 30px !important; color: #006B3F; }
        .cx-stats span { display: flex; flex-direction: column; font-size: 14px; line-height: 1.25; color: #333333; }
        .cx-stats b { font-size: 21px; font-weight: 900; color: #111111; }
        .cx-stats b.is-text { font-size: 15px; font-weight: 800; }

        /* Le saviez-vous ? */
        .cx-fact { display: grid; grid-template-columns: 220px minmax(0, 1fr) auto; align-items: center; gap: 24px; margin-top: 22px; padding: 8px 20px 8px 8px; border-radius: 18px; background: #fff; border: 1px solid #DCE8DF; box-shadow: 0 12px 28px -24px rgba(17,17,17,.5); }
        .cx-fact__media { display: flex; align-items: center; justify-content: center; height: 110px; border-radius: 12px; background: linear-gradient(135deg, #0A4A2A, #1E9C55) center / cover; color: #fff; font-size: 44px; }
        .cx-fact__media.has-img { font-size: 0; }
        .cx-fact h2 { margin: 0; font-size: 21px; font-weight: 800; color: #006B3F; }
        .cx-fact__item { margin: 6px 0 0; font-size: 14.5px; line-height: 1.5; color: #333333; }
        .cx-fact__item[hidden] { display: none; }
        .cx-fact__item a { margin-left: 6px; font-size: 12.5px; font-weight: 700; color: #B85600; text-decoration: underline; text-underline-offset: 3px; }
        .cx-fact__nav { display: flex; gap: 8px; }
        .cx-fact__nav button { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border: 0; border-radius: 50%; background: #F0F6F2; color: #006B3F; cursor: pointer; }
        .cx-fact__nav button[data-cg-next] { background: #EB6E00; color: #fff; }
        html body .cx-fact__nav .ico { font-size: 19px !important; }

        /* Sections */
        .cx-main { display: flex; flex-direction: column; gap: 40px; padding: 38px 0 20px; }
        .cx-sec { scroll-margin-top: 150px; }
        .cx-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 10px 20px; margin-bottom: 18px; }
        .cx-h2 { position: relative; margin: 0; padding-bottom: 10px; font-size: clamp(24px, 1vw + 18px, 31px); font-weight: 800; line-height: 1.15; color: #006B3F; }
        .cx-h2::after { content: none; position: absolute; left: 0; bottom: 0; width: 64px; height: 5px; border-radius: 3px; background: #EB6E00; }
        .cx-more { display: inline-flex; align-items: center; gap: 6px; font-size: 14.5px; font-weight: 700; color: #EB6E00 !important; }
        .cx-more:hover { text-decoration: underline; text-underline-offset: 3px; }

        .cx-sites { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
        .cx-site { display: flex; flex-direction: column; overflow: hidden; border-radius: 16px; background: #fff; border: 1px solid #E5E9E6; box-shadow: 0 12px 28px -22px rgba(17,17,17,.55); transition: transform .2s ease; }
        .cx-site:hover { transform: translateY(-3px); }
        .cx-site__img { position: relative; display: block; height: 160px; overflow: hidden; background: #E6F0EA; }
        .cx-site__img img { position: relative; width: 100%; height: 100%; object-fit: cover; }
        .cx-site__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 42px; }
        .cx-site__map { position: absolute; top: 10px; right: 10px; display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 50%; background: #fff; color: #EB6E00 !important; box-shadow: 0 6px 14px -6px rgba(0,0,0,.4); }
        html body .cx-site__map .ico { font-size: 18px !important; }
        .cx-site__body { display: flex; flex: 1; flex-direction: column; padding: 12px 14px 14px; }
        .cx-site__body h3 { margin: 0; font-size: 16.5px; font-weight: 800; line-height: 1.2; }
        .cx-site__body h3 a { color: #111111 !important; }
        .cx-site__where { display: flex; align-items: center; gap: 6px; margin: 4px 0 0; font-size: 13px; color: #333333; }
        html body .cx-site__where .ico { font-size: 15px !important; color: #EB6E00; }
        .cx-site__desc { margin: 8px 0 0; font-size: 13px; line-height: 1.45; color: #333333; display: -webkit-box; -webkit-line-clamp: 3; line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .cx-site__tag { align-self: flex-start; display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; padding: 4px 10px; border-radius: 999px; background: #EAF5EE; color: #006B3F; font-size: 12px; font-weight: 700; }
        html body .cx-site__tag i { font-size: 12px !important; }
        .cx-site__go { display: flex; align-items: center; justify-content: center; gap: 8px; height: 40px; margin-top: auto; border-radius: 999px; background: #EB6E00; color: #fff !important; font-size: 14px; font-weight: 800; }
        .cx-site__body .cx-site__tag + .cx-site__go, .cx-site__body .cx-site__desc + .cx-site__go { margin-top: 12px; }
        .cx-site__go:hover { background: #D46200; }
        html body .cx-site__go .ico { font-size: 17px !important; }
        .cx-empty { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px 24px; padding: 22px 24px; border-radius: 18px; background: #F5F9F6; border: 1px dashed #8AA99B; }
        .cx-empty p { margin: 0; font-size: 15px; color: #333333; }
        .cx-empty b { display: block; font-size: 17px; color: #111111; }

        /* Recherche d'hébergement (mêmes champs et identifiants que l'ancien widget) */
        .cx-stay { display: grid; grid-template-columns: 220px repeat(4, minmax(0, 1fr)) auto; align-items: center; gap: 12px; margin-bottom: 22px; padding: 12px; border-radius: 18px; background: linear-gradient(90deg, #0A4A2A, #0F6A3A); }
        .cx-stay__label { display: flex; align-items: center; gap: 12px; padding-left: 4px; color: #fff; font-size: 18px; font-weight: 800; line-height: 1.15; }
        .cx-stay__label span:first-child { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 50px; height: 50px; border-radius: 50%; background: #EB6E00; }
        html body .cx-stay__label .ico { font-size: 24px !important; }
        .cx-stay__label small { display: block; font-size: 15px; font-weight: 500; }
        .cx-field { display: flex; flex-direction: column; justify-content: center; min-height: 56px; padding: 6px 12px; border-radius: 12px; background: #fff; }
        .cx-field label, .cx-field > span { display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 700; color: #333333; }
        html body .cx-field label i, html body .cx-field > span i { font-size: 12px !important; color: #EB6E00; }
        .cx-field input { width: 100%; padding: 2px 0 0; border: 0; background: transparent; font: inherit; font-size: 14px; font-weight: 600; color: #111111; outline: none; }
        .cx-step { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
        .cx-step button { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 1px solid #D6DDD8; border-radius: 50%; background: #fff; color: #006B3F; cursor: pointer; }
        .cx-step button:hover { border-color: #EB6E00; color: #EB6E00; }
        .cx-step span { font-size: 15px; font-weight: 800; color: #111111; }
        .cx-stay__go { height: 56px; padding: 0 22px; }
        .cx-stay__meta { grid-column: 2 / -1; display: flex; flex-wrap: wrap; align-items: center; gap: 8px 14px; margin-top: -2px; font-size: 12px; color: #DCEBE2; }
        .cx-stay__meta #bk-summary { gap: 8px; }
        .cx-stay__meta #bk-summary span { padding: 3px 10px; border-radius: 999px; background: rgba(255,255,255,.14); color: #fff; font-weight: 700; }
        #bk-avail-hint { color: #006B3F; font-weight: 700; }
        #hebergements .bk-date-input::-webkit-calendar-picker-indicator { filter: none; }

        @media (max-width: 1180px) {
            .cx-sites { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .cx-stay { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .cx-stay__label { grid-column: 1 / -1; }
            .cx-stay__go { grid-column: 1 / -1; }
            .cx-stay__meta { grid-column: 1 / -1; }
        }
        @media (max-width: 900px) {
            .cx-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 0; }
            .cx-stats li:nth-child(3) { border-left: 0; }
            .cx-sites { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .cx-fact { grid-template-columns: minmax(0, 1fr) auto; padding: 14px 16px; }
            .cx-fact__media { display: none; }
        }
        @media (max-width: 767px) {
            .cx-wrap { padding: 0 16px; }
            .cx-hero { min-height: 0; }
            .cx-hero__photo { left: 0; }
            .cx-hero__photo::before { background: linear-gradient(0deg, rgba(4,83,47,.97) 40%, rgba(4,83,47,.55) 72%, rgba(4,83,47,.25)); }
            .cx-hero__mark { display: none; }
            .cx-hero__in { padding: 16px 16px 96px; }
            .cx-lead { font-size: 15.5px; }
            .cx-stats { margin-top: -70px; padding: 10px 4px; }
            .cx-stats li { padding: 6px 12px; gap: 10px; }
            .cx-stats b { font-size: 18px; }
            .cx-sites { grid-template-columns: minmax(0, 1fr); }
            .cx-stay { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (prefers-reduced-motion: reduce) { .cx-site { transition: none; } }
    </style>
</head>
<body class="bg-[#ffffff] text-white min-h-screen">
    @include('partials.page-background')

@include('partials.public-top-nav')

{{-- « Le saviez-vous ? » (patrimoine ivoirien, UNESCO), mis en avant selon la culture de la ville et la famille du thème. --}}
@php
    $heritageFacts = [
        ['t' => __('Le Zaouli, danse masquée des Gouro du centre-ouest, est inscrit au patrimoine culturel immatériel de l\'UNESCO depuis 2017.'), 'u' => 'https://ich.unesco.org/fr/etat/cote-d-ivoire-CI', 'a' => ['gouro']],
        ['t' => __('Le Gbofe d\'Afounkaha, musique des trompes traversières des Tagbana, est inscrit au patrimoine immatériel de l\'UNESCO (2008).'), 'u' => 'https://ich.unesco.org/fr/etat/cote-d-ivoire-CI', 'a' => ['senoufo']],
        ['t' => __('Les pratiques liées au balafon des communautés sénoufo de Côte d\'Ivoire, du Mali et du Burkina Faso sont reconnues par l\'UNESCO (2012).'), 'u' => 'https://ich.unesco.org/fr/etat/cote-d-ivoire-CI', 'a' => ['senoufo']],
        ['t' => __('La ville historique de Grand-Bassam, première capitale coloniale, est inscrite au patrimoine mondial de l\'UNESCO depuis 2012.'), 'u' => 'https://whc.unesco.org/fr/etatsparties/ci', 'a' => ['lagunaire', 'krou-cote']],
        ['t' => __('Les mosquées de style soudanais du nord ivoirien (Kong, Kouto, Kaouara…) sont inscrites au patrimoine mondial depuis 2021.'), 'u' => 'https://whc.unesco.org/fr/etatsparties/ci', 'a' => ['mande']],
        ['t' => __('Le parc national de Taï, l\'une des dernières grandes forêts primaires d\'Afrique de l\'Ouest, est classé au patrimoine mondial depuis 1982.'), 'u' => 'https://whc.unesco.org/fr/etatsparties/ci', 'nature' => true, 'a' => ['krou', 'krou-cote']],
        ['t' => __('Le parc national de la Comoé, plus grande aire protégée du pays, est inscrit au patrimoine mondial depuis 1983.'), 'u' => 'https://whc.unesco.org/fr/etatsparties/ci', 'nature' => true, 'a' => ['lobi', 'akan']],
        ['t' => __('La réserve naturelle intégrale du mont Nimba, partagée avec la Guinée, est inscrite au patrimoine mondial depuis 1981.'), 'u' => 'https://whc.unesco.org/fr/etatsparties/ci', 'nature' => true, 'a' => ['dan']],
    ];
    // Famille du thème : libellé du bandeau et faits mis en avant en premier.
    $slug = (string) $category->slug;
    $family = match (true) {
        (bool) preg_match('/plage|lagune|parc|reserve|cascade|montagne|lac|cours-eau|nature|foret/', $slug) && ! str_contains($slug, 'loisir') => 'nature',
        (bool) preg_match('/gastronomie|maquis|cuisine/', $slug) => 'taste',
        (bool) preg_match('/sport|aventure|nocturne|divertissement|loisir|zoo/', $slug) => 'leisure',
        default => 'culture',
    };
    $cityCulture = \App\Support\IvorianCulture::forCity($city);
    $familyLabel = ['nature' => __('Nature & paysages'), 'taste' => __('Saveurs & traditions'), 'leisure' => __('Loisirs & découvertes'), 'culture' => __('Culture & traditions')][$family];
    $heritageFacts = collect($heritageFacts)->sortBy(fn ($f) => in_array($cityCulture['key'], $f['a'] ?? [], true) ? 0 : ($family === 'nature' ? (empty($f['nature']) ? 2 : 1) : (empty($f['nature']) ? 1 : 2)))->values()->all();

    // ── Présentation (maquette) ──
    $cxIcon = $category->icon ?: 'fas fa-landmark';
    $cxSitePhoto = fn ($s) => $s->media->first()?->url ?: $s->thumbnail;
    // Pas de repli sur les bannières de la ville : elles portent leur propre titre, qui doublerait celui de la page.
    $cxHero = $category->hero_image_url ?: $sites->map($cxSitePhoto)->filter()->first();
    $cxW = preg_split('/\s+/', trim($category->name));
    $cxTitle = count($cxW) > 1 ? [implode(' ', array_slice($cxW, 0, -1)).' ', end($cxW)] : [$category->name, ''];
    $accCount = isset($accommodations) ? $accommodations->count() : 0;
    $familyIcon = ['nature' => 'fas fa-leaf', 'taste' => 'fas fa-utensils', 'leisure' => 'fas fa-person-hiking', 'culture' => 'fas fa-masks-theater'][$family];
@endphp
<div class="cx">
    <section class="cx-hero" aria-labelledby="cg-title">
        @if($cxHero)<div class="cx-hero__photo" style="background-image:url('{{ $cxHero }}')" role="img" aria-label="{{ $category->name }} — {{ $city->name }}"></div>@else<i class="{{ $cxIcon }} cx-hero__mark" aria-hidden="true"></i>@endif
        <div class="cx-hero__in">
            <div class="cx-hero__txt">
                <nav aria-label="{{ __('Fil d\'Ariane') }}">
                    <ol class="cx-crumb">
                        <li><a href="{{ url('/') }}" aria-label="{{ __('Accueil') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9v11h13V9"/><path d="M10 20v-5.5h4V20"/></svg></a></li>
                        <li><a href="{{ route('tourist.cities') }}">{{ __('Régions') }}</a></li>
                        <li><a href="{{ route('tourist.city', $city->slug) }}">{{ $city->name }}</a></li>
                        <li aria-current="page">{{ $category->name }}</li>
                    </ol>
                </nav>
                <span class="cx-badge"><i class="{{ $familyIcon }}" aria-hidden="true"></i>{{ $familyLabel }}</span>
                <h1 class="cx-title" id="cg-title">{{ $cxTitle[0] }}@if($cxTitle[1] !== '')<em>{{ $cxTitle[1] }}</em>@endif</h1>
                <p class="cx-lead">
                    @if($category->description)
                        {{ $category->description }}
                    @else
                        {{ $sites->count() }} {{ $sites->count() > 1 ? __('sites touristiques') : __('site touristique') }}@if($accCount > 0) · {{ $accCount }} {{ $accCount > 1 ? __('hébergements') : __('hébergement') }}@endif
                    @endif
                </p>
                <div class="cx-hero__btns">
                    <a href="#sites" class="cx-btn is-green"><x-icon name="compass" />{{ __('Explorer les sites') }}<x-icon name="arrow-right" /></a>
                    @if($accCount > 0)
                        <a href="#hebergements" class="cx-link"><span class="cx-link__ring"><x-icon name="bed" /></span><span>{{ __('Où dormir') }}<small>{{ trans_choice(':count hébergement|:count hébergements', $accCount) }}</small></span></a>
                    @else
                        <a href="{{ route('tourist.city', $city->slug) }}" class="cx-link"><span class="cx-link__ring"><x-icon name="map-point" /></span><span>{{ __('Découvrir :c', ['c' => $city->name]) }}<small>{{ __('Tous les thèmes') }}</small></span></a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="cx-wrap">
        <ul class="cx-stats">
            <li><i class="{{ $cxIcon }} ico" aria-hidden="true" style="font-size:28px;color:#006B3F"></i><span><b>{{ $sites->count() }}</b>{{ $sites->count() > 1 ? __('sites touristiques') : __('site touristique') }}</span></li>
            <li><x-icon name="bed" /><span><b>{{ $accCount }}</b>{{ $accCount > 1 ? __('hébergements') : __('hébergement') }}</span></li>
            <li><x-icon name="map-point" /><span><b class="is-text">{{ $city->name }}</b>{{ $city->district ?: $city->region_administrative }}</span></li>
            <li><i class="{{ $familyIcon }} ico" aria-hidden="true" style="font-size:26px;color:#006B3F"></i><span><b class="is-text">{{ $familyLabel }}</b>{{ $cityCulture['label'] }}</span></li>
        </ul>

        @include('partials.deco-divider', ['motif' => preg_match('/plage|lagune|lac|cours-eau|cascade/', $slug) ? 'lagune' : ['nature' => 'savane', 'taste' => 'saveurs', 'leisure' => 'kente', 'culture' => 'artisanat'][$family], 'class' => 'cx-deco'])

        <div class="cx-fact" data-cg-facts aria-live="polite">
            <span class="cx-fact__media {{ $cxHero ? 'has-img' : '' }}" @if($cxHero) style="background-image:url('{{ $cxHero }}')" @endif aria-hidden="true"><i class="{{ $cxIcon }}"></i></span>
            <div>
                <h2>{{ __('Le saviez-vous ?') }}</h2>
                @foreach($heritageFacts as $f)
                    <p class="cx-fact__item cg-fact__item" @if(! $loop->first) hidden @endif>{{ $f['t'] }}<a href="{{ $f['u'] }}" target="_blank" rel="noopener noreferrer">{{ __('Source : UNESCO') }}</a></p>
                @endforeach
            </div>
            <span class="cx-fact__nav">
                <button type="button" data-cg-prev aria-label="{{ __('Fait précédent') }}"><x-icon name="alt-arrow-left" /></button>
                <button type="button" data-cg-next aria-label="{{ __('Fait suivant') }}"><x-icon name="alt-arrow-right" /></button>
            </span>
        </div>

        <div class="cx-main">
            <section class="cx-sec" id="sites">
                <div class="cx-head">
                    <h2 class="cx-h2">{{ __(':t à découvrir', ['t' => $category->name]) }}</h2>
                    <a href="{{ route('tourist.city', $city->slug) }}" class="cx-more">{{ __('Tous les thèmes à :c', ['c' => $city->name]) }}<x-icon name="arrow-right" /></a>
                </div>
                @if($sites->isEmpty())
                    <div class="cx-empty">
                        <p><b>{{ __('Aucun site disponible dans cette catégorie pour le moment.') }}</b>{{ __('Découvrez les autres thèmes de :c.', ['c' => $city->name]) }}</p>
                        <a href="{{ route('tourist.city', $city->slug) }}" class="cx-btn is-orange">{{ __('Explorer :c', ['c' => $city->name]) }}<x-icon name="arrow-right" /></a>
                    </div>
                @else
                    <div class="cx-sites">
                        @foreach($sites as $site)
                            @php
                                $img = $cxSitePhoto($site);
                                $col = $category->color ?: '#006B3F';
                                $where = trim(collect([$site->localite ?? $site->departement, $city->name])->filter()->unique()->implode(', '));
                                $map = $site->latitude && $site->longitude
                                    ? 'https://www.google.com/maps/dir/?api=1&destination='.$site->latitude.','.$site->longitude
                                    : 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(trim($site->name.' '.$city->name.' Côte d\'Ivoire'));
                            @endphp
                            <article class="cx-site">
                                <a href="{{ route('tourist.site', $site->slug) }}" class="cx-site__img" tabindex="-1" aria-hidden="true">
                                    <span class="cx-site__ph" style="background: {{ $col }}1a; color: {{ $col }}"><i class="{{ $cxIcon }}"></i></span>
                                    @if($img)<img src="{{ $img }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">@endif
                                </a>
                                <a href="{{ $map }}" target="_blank" rel="noopener noreferrer" class="cx-site__map" aria-label="{{ __('Itinéraire vers :n', ['n' => $site->name]) }}" title="{{ __('Itinéraire') }}"><x-icon name="routing" /></a>
                                <div class="cx-site__body">
                                    <h3><a href="{{ route('tourist.site', $site->slug) }}">{{ $site->name }}</a></h3>
                                    @if($where)<p class="cx-site__where"><x-icon name="map-point" />{{ $where }}</p>@endif
                                    @if($site->localized('short_description'))<p class="cx-site__desc">{{ $site->localized('short_description') }}</p>@endif
                                    <span class="cx-site__tag"><i class="{{ $cxIcon }}" aria-hidden="true"></i>{{ $category->name }}</span>
                                    <a href="{{ route('tourist.site', $site->slug) }}" class="cx-site__go">{{ __('Découvrir') }}<x-icon name="arrow-right" /></a>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>
</div>
<script>
(function () {
    const box = document.querySelector('[data-cg-facts]');
    if (!box) return;
    const items = [...box.querySelectorAll('.cg-fact__item')];
    let i = 0, timer = null;
    const show = n => { i = (n + items.length) % items.length; items.forEach((el, k) => el.hidden = k !== i); };
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const start = () => { if (!reduce) timer = setInterval(() => show(i + 1), 7000); };
    const stop = () => clearInterval(timer);
    box.querySelector('[data-cg-prev]').addEventListener('click', () => { stop(); show(i - 1); });
    box.querySelector('[data-cg-next]').addEventListener('click', () => { stop(); show(i + 1); });
    box.addEventListener('mouseenter', stop); box.addEventListener('focusin', stop);
    start();
})();
</script>

{{-- ── Hébergements ──────────────────────────────────────────────────────────── --}}
@if(isset($accommodations) && $accommodations->isNotEmpty())
<section class="cx max-w-[1280px] mx-auto px-4 sm:px-8 pt-10 pb-24" id="hebergements">
    <div class="cx-head">
        <h2 class="cx-h2">{{ __('Où dormir à proximité') }}</h2>
        <span id="bk-avail-hint" class="hidden items-center gap-1.5 text-xs">
            <span class="w-1.5 h-1.5 rounded-full bg-[#1E9C55] inline-block"></span>{{ __('Chambres disponibles affichées') }}
        </span>
        <a href="{{ route('accommodations.index') }}" class="cx-more">{{ __('Voir tous les hébergements') }}<x-icon name="arrow-right" /></a>
    </div>

    {{-- Recherche / réservation : mêmes identifiants (bk-*) que le script du module séjour. --}}
    <div class="cx-stay">
        <p class="cx-stay__label"><span><x-icon name="bed" /></span><span>{{ __('Trouver un') }}<small>{{ __('hébergement') }}</small></span></p>
        <div class="cx-field">
            <label for="bk-checkin"><i class="fas fa-plane-arrival" aria-hidden="true"></i>{{ __('Arrivée') }}</label>
            <input type="date" id="bk-checkin" min="{{ date('Y-m-d') }}" class="bk-date-input">
        </div>
        <div class="cx-field">
            <label for="bk-checkout"><i class="fas fa-plane-departure" aria-hidden="true"></i>{{ __('Départ') }}</label>
            <input type="date" id="bk-checkout" min="{{ date('Y-m-d', strtotime('+1 day')) }}" class="bk-date-input">
        </div>
        <div class="cx-field">
            <span><i class="fas fa-door-open" aria-hidden="true"></i>{{ __('Chambres') }}</span>
            <div class="cx-step">
                <button type="button" onclick="bkStep('rooms',-1)" aria-label="{{ __('Retirer une chambre') }}"><i class="fas fa-minus text-xs" aria-hidden="true"></i></button>
                <span id="bk-rooms-val">1</span>
                <button type="button" onclick="bkStep('rooms',+1)" aria-label="{{ __('Ajouter une chambre') }}"><i class="fas fa-plus text-xs" aria-hidden="true"></i></button>
            </div>
        </div>
        <div class="cx-field">
            <span><i class="fas fa-user-group" aria-hidden="true"></i>{{ __('Personnes') }}</span>
            <div class="cx-step">
                <button type="button" onclick="bkStep('guests',-1)" aria-label="{{ __('Retirer une personne') }}"><i class="fas fa-minus text-xs" aria-hidden="true"></i></button>
                <span id="bk-guests-val">2</span>
                <button type="button" onclick="bkStep('guests',+1)" aria-label="{{ __('Ajouter une personne') }}"><i class="fas fa-plus text-xs" aria-hidden="true"></i></button>
            </div>
        </div>
        <a href="#hb-results" class="cx-btn is-orange cx-stay__go"><x-icon name="magnifier" />{{ __('Rechercher') }}</a>
        <div class="cx-stay__meta">
            <div id="bk-summary" class="hidden items-center">
                <span id="bk-nights-label"></span>
                <span id="bk-guests-label"></span>
            </div>
            @php $firstCheckIn = $accommodations->first()?->check_in_time; @endphp
            @if($firstCheckIn)<span><i class="fas fa-clock" aria-hidden="true"></i> {{ __('Check-in généralement à partir de') }} {{ $firstCheckIn }}</span>@endif
        </div>
    </div>
    <span id="hb-results" class="block" style="scroll-margin-top:150px"></span>

    {{-- ════════════════════════════════════════════════════════
         Grille des cartes hébergements
    ════════════════════════════════════════════════════════ --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($accommodations as $acc)
        @php
            $photo  = $acc->media->first();
            $imgSrc = $photo?->url ?? $acc->cover_image ?? $acc->thumbnail;
            $links  = $acc->booking_links ?? [];
        @endphp
        <div class="accom-card is-wrap flex flex-col gap-2"
             data-acc-id="{{ $acc->id }}"
             data-acc-name="{{ $acc->name }}"
             data-acc-rooms='@json($acc->room_types ?? [])'
             data-acc-links='@json($acc->booking_links ?? [])'
             data-acc-cover="{{ $imgSrc ?? '' }}">
            @include('partials.home-sector-card', ['it' => \App\Support\HomeSectorShowcase::card($acc, 'hotels')])
            <div class="acc-stay-summary hidden px-3 py-2 rounded-xl text-xs" style="background:#E6F0EA;color:#B85600"></div>
            <div class="acc-rooms-panel hidden"></div>
            @if(count($links) > 0)
            <div class="acc-booking-links flex flex-wrap gap-2 px-1">
                @foreach(array_slice($links, 0, 3) as $bl)
                <a href="{{ $bl['affiliate_url'] ?? '#' }}"
                   data-base-url="{{ $bl['affiliate_url'] ?? '#' }}"
                   data-provider="{{ strtolower($bl['provider_name'] ?? '') }}"
                   target="_blank" rel="noopener nofollow"
                   class="bk-link inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition border"
                   style="{{ ! empty($bl['is_official']) ? 'background:#EB6E00;border-color:#EB6E00;color:#fff' : 'background:#fff;border-color:#C3DACD;color:#333333' }}">
                    @if(!empty($bl['logo_url']))
                        <img src="{{ $bl['logo_url'] }}" alt="{{ $bl['provider_name'] }}" class="h-3.5 w-auto object-contain">
                    @else
                        <span>{{ $bl['provider_name'] }}</span>
                    @endif
                    @if(!empty($bl['badge_text']))<span class="opacity-70">· {{ $bl['badge_text'] }}</span>@endif
                </a>
                @endforeach
            </div>
            @endif
        </div>
        @endforeach
    </div>
</section>

{{-- ════════════════════════════════════════════════════════
     Modal détail chambre
════════════════════════════════════════════════════════ --}}
<div id="room-modal"
     class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center p-0 sm:p-4"
     role="dialog" aria-modal="true">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-green-950/85 backdrop-blur-sm" onclick="closeRoomModal()"></div>

    {{-- Panneau --}}
    <div class="relative z-10 w-full sm:max-w-4xl max-h-[95vh] bg-[#ffffff] border border-slate-800 rounded-t-2xl sm:rounded-2xl overflow-hidden flex flex-col shadow-2xl">

        {{-- Bouton fermer --}}
        <button onclick="closeRoomModal()"
                class="absolute top-4 right-4 z-20 w-9 h-9 rounded-full bg-green-950/60 backdrop-blur-sm border border-white/10 text-white hover:bg-slate-700 flex items-center justify-center transition">
            <i class="fas fa-times text-sm"></i>
        </button>

        {{-- Hero photo --}}
        <div class="relative shrink-0 overflow-hidden bg-green-900" style="height:460px">
            <img id="rm-hero-img" src="" alt=""
                 class="w-full h-full object-cover transition duration-300">
            <div class="absolute inset-0 bg-green-950/40"></div>
            <div class="absolute bottom-4 left-5 right-14">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-500/20 border border-emerald-500/30 text-emerald-400 text-[10px] font-bold rounded-full mb-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span>{{ __('Disponible') }}
                </span>
                <h3 id="rm-name" class="font-serif text-2xl font-bold text-white leading-tight"></h3>
            </div>
        </div>

        {{-- Strip galerie photos --}}
        <div id="rm-gallery"
             class="hidden gap-2 px-4 py-3 bg-green-950/40 overflow-x-auto shrink-0"
             style="scrollbar-width:none;display:none">
        </div>

        {{-- Corps scrollable --}}
        <div class="overflow-y-auto flex-1">
            <div class="p-5 grid grid-cols-1 sm:grid-cols-5 gap-5">

                {{-- Colonne gauche : infos --}}
                <div class="sm:col-span-3 space-y-5">

                    {{-- Capacité + surface --}}
                    <div id="rm-meta" class="flex flex-wrap gap-4 text-sm text-slate-300"></div>

                    {{-- Équipements --}}
                    <div id="rm-amenities-section">
                        <p class="text-[10px] text-slate-500 uppercase tracking-wider mb-2.5">{{ __('Équipements') }}</p>
                        <div id="rm-amenities" class="flex flex-wrap gap-2"></div>
                    </div>
                </div>

                {{-- Colonne droite : prix + réservation --}}
                <div class="sm:col-span-2">
                    <div class="bg-green-900 border border-slate-800 rounded-xl p-4 space-y-3 sticky top-4">
                        <div>
                            <div id="rm-price-ppn" class="text-xl font-bold text-white leading-tight"></div>
                            <div id="rm-price-total" class="text-orange-400 text-sm font-semibold mt-0.5"></div>
                            <div id="rm-stay-info" class="text-slate-500 text-xs mt-1 leading-relaxed"></div>
                        </div>
                        <a id="rm-book-btn" href="#" target="_blank" rel="noopener nofollow"
                           class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-orange-500 hover:bg-orange-400 text-black font-bold rounded-xl transition text-sm">
                            <i class="fas fa-calendar-check"></i>{{ __('Réserver cette chambre') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
     Modal liste des chambres disponibles (par hébergement)
════════════════════════════════════════════════════════ --}}
<div id="rooms-list-modal"
     class="fixed inset-0 z-50 hidden items-end sm:items-center justify-center p-0 sm:p-4"
     role="dialog" aria-modal="true">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-green-950/85 backdrop-blur-sm" onclick="closeRoomsListModal()"></div>

    {{-- Panneau --}}
    <div class="relative z-10 w-full sm:max-w-6xl h-[95vh] sm:h-auto sm:max-h-[95vh] bg-[#ffffff] border border-slate-800 rounded-t-2xl sm:rounded-2xl overflow-hidden flex flex-col shadow-2xl">

        {{-- En-tête --}}
        <div class="flex items-center justify-between gap-3 px-6 py-5 border-b border-slate-800 shrink-0">
            <div class="min-w-0">
                <p class="text-xs text-slate-500 uppercase tracking-wider mb-1">{{ __('Chambres disponibles') }}</p>
                <h3 id="rlm-acc-name" class="text-white font-semibold text-lg truncate"></h3>
            </div>
            <button onclick="closeRoomsListModal()"
                    class="shrink-0 w-10 h-10 rounded-full bg-slate-800 border border-slate-700 text-white hover:bg-slate-700 flex items-center justify-center transition">
                <i class="fas fa-times text-base"></i>
            </button>
        </div>

        {{-- Corps scrollable --}}
        <div id="rlm-body" class="overflow-y-auto flex-1 p-6"></div>
    </div>
</div>

{{-- ════════════════════════════════════════════════════════
     Modal demande de réservation (envoi vers le back-office)
════════════════════════════════════════════════════════ --}}
<div id="reservation-modal"
     class="fixed inset-0 z-[60] hidden items-end sm:items-center justify-center p-0 sm:p-4"
     role="dialog" aria-modal="true">

    {{-- Backdrop --}}
    <div class="absolute inset-0 bg-green-950/85 backdrop-blur-sm" onclick="closeReservationModal()"></div>

    {{-- Panneau --}}
    <div class="relative z-10 w-full sm:max-w-md max-h-[92vh] bg-[#ffffff] border border-slate-800 rounded-t-2xl sm:rounded-2xl overflow-hidden flex flex-col shadow-2xl">

        {{-- En-tête --}}
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-slate-800 shrink-0">
            <div class="min-w-0">
                <p class="text-[10px] text-slate-500 uppercase tracking-wider mb-0.5">{{ __('Demande de réservation') }}</p>
                <h3 id="rsv-title" class="text-white font-semibold text-sm truncate"></h3>
            </div>
            <button onclick="closeReservationModal()"
                    class="shrink-0 w-9 h-9 rounded-full bg-slate-800 border border-slate-700 text-white hover:bg-slate-700 flex items-center justify-center transition">
                <i class="fas fa-times text-sm"></i>
            </button>
        </div>

        {{-- Corps --}}
        <div class="overflow-y-auto flex-1 p-5">

            {{-- Récap séjour --}}
            <div id="rsv-summary" class="mb-4 px-3 py-2.5 bg-orange-500/10 border border-orange-500/20 rounded-xl text-xs text-orange-300/90"></div>

            {{-- Formulaire --}}
            <form id="rsv-form" class="space-y-3">
                <div>
                    <label class="block text-[11px] text-slate-500 mb-1">{{ __('Nom complet') }}</label>
                    <input type="text" name="full_name" required maxlength="255"
                           class="w-full bg-green-900 border border-slate-700 focus:border-orange-500/50 rounded-xl px-3 py-2.5 text-sm text-slate-200 outline-none transition">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">{{ __('E-mail') }}</label>
                        <input type="email" name="email" required maxlength="255"
                               class="w-full bg-green-900 border border-slate-700 focus:border-orange-500/50 rounded-xl px-3 py-2.5 text-sm text-slate-200 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-[11px] text-slate-500 mb-1">{{ __('Téléphone') }}</label>
                        <input type="tel" name="phone" maxlength="50"
                               class="w-full bg-green-900 border border-slate-700 focus:border-orange-500/50 rounded-xl px-3 py-2.5 text-sm text-slate-200 outline-none transition">
                    </div>
                </div>
                <div>
                    <label class="block text-[11px] text-slate-500 mb-1">{{ __('Message (optionnel)') }}</label>
                    <textarea name="message" rows="3" maxlength="2000"
                              class="w-full bg-green-900 border border-slate-700 focus:border-orange-500/50 rounded-xl px-3 py-2.5 text-sm text-slate-200 outline-none transition resize-none"
                              placeholder="{{ __('Précisions sur votre demande...') }}"></textarea>
                </div>

                <div id="rsv-error" class="hidden text-xs text-rose-400 bg-rose-500/10 border border-rose-500/25 rounded-lg px-3 py-2"></div>

                <button type="submit" id="rsv-submit-btn"
                        class="w-full flex items-center justify-center gap-2 px-4 py-3 bg-orange-500 hover:bg-orange-400 text-black font-bold rounded-xl transition text-sm">
                    <i class="fas fa-paper-plane"></i>{{ __('Envoyer la demande') }}
                </button>
            </form>

            {{-- État succès --}}
            <div id="rsv-success" class="hidden text-center py-6">
                <div class="w-14 h-14 mx-auto rounded-full bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center mb-3">
                    <i class="fas fa-check text-emerald-400 text-xl"></i>
                </div>
                <p class="text-white font-semibold text-sm mb-1">{{ __('Demande envoyée') }}</p>
                <p id="rsv-success-msg" class="text-slate-400 text-xs"></p>
            </div>
        </div>
    </div>
</div>

<style>
/* Forcer le thème sombre sur le picker natif */
.bk-date-input::-webkit-calendar-picker-indicator { filter: invert(.7) sepia(1) hue-rotate(10deg) saturate(.8); cursor: pointer; }
.bk-date-input::-webkit-datetime-edit { color: #333333; }
</style>

<script>
(function () {
    let bkRooms  = 1;
    let bkGuests = 2;

    const fmt     = n => new Intl.NumberFormat('fr-FR').format(n);
    const fmtDate = d => { const [y,m,j] = d.split('-'); return j+'/'+m+'/'+y; };

    // Registre des données de chambre pour le modal (clé → données)
    const _rooms = {};

    // Registre du HTML de la grille de chambres par hébergement (accId → html)
    const _roomsLists = {};

    // ── Steppers ──────────────────────────────────────────────────────────
    window.bkStep = function (field, delta) {
        if (field === 'rooms') {
            bkRooms = Math.max(1, Math.min(10, bkRooms + delta));
            document.getElementById('bk-rooms-val').textContent = bkRooms;
        } else {
            bkGuests = Math.max(1, Math.min(20, bkGuests + delta));
            document.getElementById('bk-guests-val').textContent = bkGuests;
        }
        bkUpdate();
    };

    // ── Construit l'URL d'un provider avec les paramètres de séjour ───────
    function buildBookUrl(base, providerName, ci, co) {
        if (!base || base === '#') return '#';
        const p  = new URLSearchParams();
        const pr = (providerName || '').toLowerCase();
        if (pr.includes('booking')) {
            p.set('checkin', ci);      p.set('checkout', co);
            p.set('group_adults', bkGuests); p.set('no_rooms', bkRooms);
        } else if (pr.includes('airbnb')) {
            p.set('check_in', ci);    p.set('check_out', co);
            p.set('adults', bkGuests);
        } else if (pr.includes('expedia') || pr.includes('hotels')) {
            p.set('startDate', ci);   p.set('endDate', co);
            p.set('adults', bkGuests); p.set('rooms', bkRooms);
        } else {
            p.set('checkin', ci);     p.set('checkout', co);
            p.set('adults', bkGuests); p.set('rooms', bkRooms);
        }
        return base + (base.includes('?') ? '&' : '?') + p.toString();
    }

    // ── Modal détail chambre ───────────────────────────────────────────────
    window.openRoomModal = function (key) {
        const d = _rooms[key];
        if (!d) return;
        const { r, bookUrl, nights, ci, co } = d;

        // Hero photo (première photo de la chambre ou couverture hébergement)
        let photos = Array.isArray(r.photos) ? r.photos.filter(Boolean) : [];
        if (!photos.length && r.thumbnail) photos = [r.thumbnail];
        const heroSrc = photos[0] || d.accCoverUrl || '';
        const heroImg = document.getElementById('rm-hero-img');
        heroImg.src = heroSrc;
        heroImg.alt = r.name || 'Chambre';

        // Nom
        document.getElementById('rm-name').textContent = r.name || 'Chambre';

        // Strip galerie (affichée seulement si > 1 photo)
        const gallery = document.getElementById('rm-gallery');
        if (photos.length > 1) {
            gallery.style.display = 'flex';
            gallery.innerHTML = photos.map(function (url, i) {
                return '<button onclick="document.getElementById(\'rm-hero-img\').src=\'' + url + '\'"'
                    + ' class="flex-shrink-0 w-20 h-14 rounded-lg overflow-hidden border-2 transition '
                    + (i === 0 ? 'border-orange-500' : 'border-transparent opacity-60 hover:opacity-100') + '">'
                    + '<img src="' + url + '" class="w-full h-full object-cover" loading="lazy">'
                    + '</button>';
            }).join('');
        } else {
            gallery.style.display = 'none';
            gallery.innerHTML = '';
        }

        // Méta (capacité + surface)
        const metaEl = document.getElementById('rm-meta');
        const meta   = [];
        if (r.max_adults)   meta.push('<span class="flex items-center gap-1.5"><i class="fas fa-user text-orange-400/70"></i>' + r.max_adults   + ' adulte'  + (r.max_adults   > 1 ? 's' : '') + ' max</span>');
        if (r.max_children) meta.push('<span class="flex items-center gap-1.5"><i class="fas fa-child text-orange-400/70"></i>' + r.max_children + ' enfant' + (r.max_children > 1 ? 's' : '') + ' max</span>');
        if (r.area_m2)      meta.push('<span class="flex items-center gap-1.5"><i class="fas fa-vector-square text-orange-400/70"></i>' + r.area_m2 + ' m²</span>');
        metaEl.innerHTML = meta.join('');

        // Équipements
        let ams = [];
        if (Array.isArray(r.amenities)) ams = r.amenities;
        else if (typeof r.amenities === 'string' && r.amenities)
            ams = r.amenities.split(',').map(function (s) { return s.trim(); }).filter(Boolean);

        const amsEl   = document.getElementById('rm-amenities');
        const amsSect = document.getElementById('rm-amenities-section');
        if (ams.length) {
            amsEl.innerHTML = ams.map(function (a) {
                return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1.5 bg-slate-800 border border-slate-700 rounded-lg text-xs text-slate-300">'
                    + '<i class="fas fa-check text-orange-400/60 text-[8px]"></i>' + a + '</span>';
            }).join('');
            amsSect.style.display = '';
        } else {
            amsSect.style.display = 'none';
        }

        // Prix
        const ppn      = parseInt(r.price_xof || 0);
        const totalXof = ppn && nights > 0 ? ppn * nights * bkRooms : 0;
        const ppnEl    = document.getElementById('rm-price-ppn');
        const totEl    = document.getElementById('rm-price-total');
        const stayEl   = document.getElementById('rm-stay-info');

        if (ppn) {
            ppnEl.innerHTML    = fmt(ppn) + ' <span class="text-sm font-normal text-slate-500">FCFA / nuit</span>';
            totEl.textContent  = totalXof ? 'Total : ' + fmt(totalXof) + ' FCFA' : '';
            stayEl.textContent = nights > 0
                ? nights + ' nuit' + (nights > 1 ? 's' : '') + '  ·  '
                  + bkRooms + ' chambre' + (bkRooms > 1 ? 's' : '') + '  ·  '
                  + bkGuests + ' pers.'
                : '';
        } else {
            ppnEl.textContent  = 'Prix sur demande';
            totEl.textContent  = '';
            stayEl.textContent = '';
        }

        // Bouton réserver
        const btn = document.getElementById('rm-book-btn');
        btn.href                = bookUrl !== '#' ? bookUrl : '#';
        btn.style.opacity       = bookUrl !== '#' ? '' : '0.4';
        btn.style.pointerEvents = bookUrl !== '#' ? '' : 'none';

        // Affichage modal
        document.getElementById('room-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.closeRoomModal = function () {
        document.getElementById('room-modal').style.display = 'none';
        document.body.style.overflow = '';
    };

    // ── Modal liste des chambres disponibles ───────────────────────────────
    window.openRoomsListModal = function (accId) {
        const d = _roomsLists[accId];
        if (!d) return;
        document.getElementById('rlm-acc-name').textContent = d.name || '';
        document.getElementById('rlm-body').innerHTML = d.html || '';
        document.getElementById('rooms-list-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.closeRoomsListModal = function () {
        document.getElementById('rooms-list-modal').style.display = 'none';
        document.body.style.overflow = '';
    };

    // ── Modal demande de réservation ───────────────────────────────────────
    let _rsvCurrent = null;

    window.openReservationModal = function (key) {
        const d = _rooms[key];
        if (!d) return;
        _rsvCurrent = { key, d };

        const { r, nights, ci, co, accId, accName, rooms, guests } = d;

        document.getElementById('rsv-title').textContent = (accName || '') + ' — ' + (r.name || 'Chambre');

        const ppn = parseInt(r.price_xof || 0);
        const total = ppn ? ppn * nights * rooms : 0;
        document.getElementById('rsv-summary').innerHTML =
            '<i class="fas fa-calendar-check mr-1.5"></i>' + fmtDate(ci) + ' → ' + fmtDate(co)
            + '&nbsp;&nbsp;·&nbsp;&nbsp;' + nights + ' nuit' + (nights > 1 ? 's' : '')
            + '&nbsp;&nbsp;·&nbsp;&nbsp;' + rooms + ' ch. · ' + guests + ' pers.'
            + (total ? '<br><span class="text-white font-semibold">' + fmt(total) + ' FCFA</span> estimé' : '');

        const form = document.getElementById('rsv-form');
        form.reset();
        form.classList.remove('hidden');
        document.getElementById('rsv-error').classList.add('hidden');
        document.getElementById('rsv-success').classList.add('hidden');

        const btn = document.getElementById('rsv-submit-btn');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-paper-plane"></i>Envoyer la demande';

        document.getElementById('reservation-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    window.closeReservationModal = function () {
        document.getElementById('reservation-modal').style.display = 'none';
        document.body.style.overflow = '';
        _rsvCurrent = null;
    };

    document.getElementById('rsv-form').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!_rsvCurrent) return;

        const { d } = _rsvCurrent;
        const { r, nights, ci, co, accId, rooms } = d;
        const form = e.target;
        const errorEl = document.getElementById('rsv-error');
        const btn = document.getElementById('rsv-submit-btn');

        errorEl.classList.add('hidden');
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>Envoi...';

        const payload = {
            accommodation_id: accId,
            room_name: r.name || 'Chambre',
            room_price_xof: r.price_xof || null,
            check_in: ci,
            check_out: co,
            rooms_count: rooms,
            guests_count: d.guests,
            full_name: form.full_name.value,
            email: form.email.value,
            phone: form.phone.value,
            message: form.message.value,
        };

        fetch('{{ route('reservations.store') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify(payload),
        })
            .then(function (res) { return res.json().then(function (data) { return { ok: res.ok, data: data }; }); })
            .then(function (result) {
                if (!result.ok) {
                    const msg = result.data && result.data.errors
                        ? Object.values(result.data.errors).flat().join(' ')
                        : (result.data && result.data.message) || {{ \Illuminate\Support\Js::from(__('Une erreur est survenue. Veuillez réessayer.')) }};
                    throw new Error(msg);
                }
                form.classList.add('hidden');
                document.getElementById('rsv-success-msg').textContent = result.data.message || {{ \Illuminate\Support\Js::from(__('Votre demande a bien été envoyée.')) }};
                document.getElementById('rsv-success').classList.remove('hidden');
            })
            .catch(function (err) {
                errorEl.textContent = err.message || {{ \Illuminate\Support\Js::from(__('Une erreur est survenue. Veuillez réessayer.')) }};
                errorEl.classList.remove('hidden');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-paper-plane"></i>Envoyer la demande';
            });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        window.closeRoomModal();
        window.closeRoomsListModal();
        window.closeReservationModal();
    });

    // ── Panneau chambres disponibles ──────────────────────────────────────
    function renderRoomsPanel(card, nights, ci, co) {
        const panel   = card.querySelector('.acc-rooms-panel');
        const linksEl = card.querySelector('.acc-booking-links');
        if (!panel) return;

        if (nights <= 0) {
            panel.classList.add('hidden');
            panel.innerHTML = '';
            if (linksEl) linksEl.classList.remove('hidden');
            return;
        }

        let rooms = [];
        try { rooms = JSON.parse(card.dataset.accRooms || '[]'); } catch(e) {}
        let links = [];
        try { links = JSON.parse(card.dataset.accLinks || '[]'); } catch(e) {}

        const accCoverUrl = card.dataset.accCover || '';

        // Masquer les boutons classiques, révéler le panneau
        if (linksEl) linksEl.classList.add('hidden');
        panel.classList.remove('hidden');

        if (!rooms.length) {
            panel.innerHTML =
                '<div class="mt-3 pt-3 border-t border-slate-800/80 text-center text-slate-600 text-xs py-3">'
                + '<i class="fas fa-info-circle mr-1"></i>Aucun type de chambre renseigné.</div>';
            return;
        }

        // Filtrer par capacité : max_adults doit couvrir ceil(bkGuests/bkRooms) par chambre
        const gPR   = Math.max(1, Math.ceil(bkGuests / bkRooms));
        const avail = rooms.filter(r => {
            const maxA = parseInt(r.max_adults || 0);
            return maxA === 0 || maxA >= gPR;
        });

        if (!avail.length) {
            panel.innerHTML =
                '<div class="mt-3 pt-3 border-t border-slate-800/80 text-center text-xs py-3">'
                + '<span class="text-orange-600/70"><i class="fas fa-exclamation-circle mr-1"></i>'
                + {{ \Illuminate\Support\Js::from(__('Aucune chambre pour ')) }} + gPR + ' adulte' + (gPR > 1 ? 's' : '') + '/chambre.</span><br>'
                + '<span class="text-slate-600 text-[10px]">Ajustez le nombre de personnes ou de chambres.</span></div>';
            return;
        }

        // Lien officiel ou premier lien disponible pour le bouton {{ \Illuminate\Support\Js::from(__('Réserver')) }}
        const bkLink = links.find(l => l.is_official) || links[0] || null;
        const accId   = card.dataset.accId || '';
        const accName = card.dataset.accName || '';

        let html = '<div class="flex flex-wrap gap-5">';

        avail.forEach(function (r) {
            const ppn      = parseInt(r.price_xof || 0);
            const totalXof = ppn ? ppn * nights * bkRooms : 0;

            let ams = [];
            if (Array.isArray(r.amenities)) {
                ams = r.amenities;
            } else if (typeof r.amenities === 'string' && r.amenities) {
                ams = r.amenities.split(',').map(function(s){ return s.trim(); }).filter(Boolean);
            }

            const bookUrl = bkLink
                ? buildBookUrl(bkLink.affiliate_url, bkLink.provider_name, ci, co)
                : '#';

            // Enregistrement pour le modal
            const key = 'r' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
            _rooms[key] = { r, bookUrl, nights, ci, co, accCoverUrl, accId, accName, rooms: bkRooms, guests: bkGuests };

            let photos = Array.isArray(r.photos) ? r.photos.filter(Boolean) : [];
            const thumbSrc = photos[0] || r.thumbnail || accCoverUrl || '';

            const metaItems = [];
            if (r.max_adults)   metaItems.push('<i class="fas fa-user text-[8px] mr-0.5"></i>' + r.max_adults);
            if (r.max_children) metaItems.push('<i class="fas fa-child text-[8px] mr-0.5"></i>' + r.max_children);
            if (r.area_m2)      metaItems.push('<i class="fas fa-vector-square text-[8px] mr-0.5"></i>' + r.area_m2 + 'm²');

            html +=
                '<div class="w-full sm:w-[300px] bg-slate-800/50 border border-slate-700/60 rounded-xl overflow-hidden flex flex-col">'
                +   '<button type="button" onclick="openRoomModal(\'' + key + '\')" class="relative h-44 w-full bg-green-900 block">'
                +     (thumbSrc
                        ? '<img src="' + thumbSrc + '" alt="' + (r.name || 'Chambre') + '" loading="lazy" class="w-full h-full object-cover">'
                        : '<div class="w-full h-full flex items-center justify-center"><i class="fas fa-bed text-slate-700 text-3xl"></i></div>')
                +     '<span class="absolute top-2.5 left-2.5 inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-500/90 text-black text-xs font-bold rounded-full">'
                +       '<span class="w-1.5 h-1.5 rounded-full bg-green-950/40 inline-block"></span>Dispo'
                +     '</span>'
                +   '</button>'
                +   '<div class="p-4 flex flex-col flex-1">'
                +     '<span class="text-white text-base font-semibold leading-tight line-clamp-1 mb-2">' + (r.name || 'Chambre') + '</span>'
                +     (metaItems.length
                        ? '<div class="flex flex-wrap gap-3 text-xs text-slate-500 mb-3">'
                          + metaItems.map(function(i){ return '<span>' + i + '</span>'; }).join('')
                          + '</div>'
                        : '')
                +     (ppn
                          ? '<div class="mb-3">'
                            + '<div class="text-white text-lg font-bold leading-tight">' + fmt(ppn) + '<span class="text-xs font-normal text-slate-500"> FCFA/nuit</span></div>'
                            + (totalXof ? '<div class="text-orange-400/80 text-xs leading-tight">' + fmt(totalXof) + ' FCFA total</div>' : '')
                            + '</div>'
                          : '')
                +     '<div class="mt-auto space-y-2">'
                +       (bookUrl !== '#'
                            ? '<a href="' + bookUrl + '" target="_blank" rel="noopener nofollow"'
                              + ' class="block text-center px-4 py-2.5 bg-orange-500 hover:bg-orange-400 text-black text-sm font-bold rounded-lg transition">'
                              + '<i class="fas fa-calendar-check text-xs mr-1.5"></i>Reserver'
                              + '</a>'
                            : '')
                +       '<button type="button" onclick="openReservationModal(\'' + key + '\')"'
                +         ' class="w-full text-center px-4 py-2.5 bg-slate-700 hover:bg-slate-600 text-slate-200 text-sm font-medium rounded-lg transition">'
                +         '<i class="fas fa-paper-plane text-xs mr-1.5"></i>Demander cette chambre'
                +         '</button>'
                +     '</div>'
                +   '</div>'
                + '</div>';
        });

        html += '</div>';

        _roomsLists[accId] = { name: accName, html: html };

        panel.innerHTML =
            '<div class="mt-3 pt-3 border-t border-slate-800/80">'
            + '<button type="button" onclick="openRoomsListModal(\'' + accId + '\')"'
            + ' class="w-full flex items-center justify-between gap-2 px-3 py-2.5 bg-emerald-500/10 border border-emerald-500/25 rounded-xl text-left transition hover:bg-emerald-500/15">'
            +   '<span class="flex items-center gap-1.5 text-emerald-400 text-xs font-semibold">'
            +     '<span class="w-1.5 h-1.5 rounded-full bg-emerald-400 inline-block"></span>'
            +     avail.length + ' chambre' + (avail.length > 1 ? 's' : '') + ' disponible' + (avail.length > 1 ? 's' : '')
            +   '</span>'
            +   '<span class="text-slate-400 text-[10px] font-medium">Voir <i class="fas fa-chevron-right text-[8px] ml-0.5"></i></span>'
            + '</button>'
            + '</div>';
    }

    // ── Calcul nuits + mise à jour UI ─────────────────────────────────────
    function bkUpdate() {
        const ciEl = document.getElementById('bk-checkin');
        const coEl = document.getElementById('bk-checkout');
        const ci = ciEl.value, co = coEl.value;

        let nights = 0;
        if (ci && co && co > ci) {
            nights = Math.round((new Date(co) - new Date(ci)) / 86400000);
            coEl.min = ci;
        }

        // Summary badge + indicateur de disponibilité
        const summaryEl = document.getElementById('bk-summary');
        const nightsEl  = document.getElementById('bk-nights-label');
        const guestsEl  = document.getElementById('bk-guests-label');
        const hintEl    = document.getElementById('bk-avail-hint');

        if (nights > 0) {
            nightsEl.textContent = nights + ' nuit' + (nights > 1 ? 's' : '');
            guestsEl.textContent = bkRooms + ' ch. · ' + bkGuests + ' pers.';
            summaryEl.classList.remove('hidden'); summaryEl.classList.add('flex');
            if (hintEl) { hintEl.classList.remove('hidden'); hintEl.classList.add('flex'); }
        } else {
            summaryEl.classList.add('hidden'); summaryEl.classList.remove('flex');
            if (hintEl) { hintEl.classList.add('hidden'); hintEl.classList.remove('flex'); }
        }

        document.querySelectorAll('.accom-card').forEach(function (card) {

            // ── Prix dynamique ──────────────────────────────────────────
            const priceSpan = card.querySelector('.acc-price-display');
            if (priceSpan) {
                const ppn = parseInt(priceSpan.dataset.priceXof || 0);
                if (nights > 0 && ppn) {
                    const total = ppn * nights * bkRooms;
                    priceSpan.innerHTML = fmt(total) + ' FCFA'
                        + '<span class="opacity-60"> · ' + nights + ' nuit' + (nights > 1 ? 's' : '') + '</span>';
                } else if (ppn) {
                    priceSpan.innerHTML = 'À partir de ' + fmt(ppn) + ' FCFA'
                        + '<span class="opacity-60">/nuit</span>';
                }
            }

            // ── Résumé séjour ───────────────────────────────────────────
            const stayEl = card.querySelector('.acc-stay-summary');
            if (stayEl) {
                if (nights > 0) {
                    stayEl.innerHTML =
                        '<i class="fas fa-calendar-check mr-1.5"></i>'
                        + fmtDate(ci) + ' → ' + fmtDate(co)
                        + '&nbsp;&nbsp;·&nbsp;&nbsp;<i class="fas fa-door-open mr-1"></i>'
                        + bkRooms + ' chambre' + (bkRooms > 1 ? 's' : '')
                        + '&nbsp;&nbsp;·&nbsp;&nbsp;<i class="fas fa-user-group mr-1"></i>'
                        + bkGuests + ' personne' + (bkGuests > 1 ? 's' : '');
                    stayEl.classList.remove('hidden');
                } else {
                    stayEl.classList.add('hidden');
                }
            }

            // ── Liens réservation classiques (URL dynamiques) ───────────
            card.querySelectorAll('.bk-link').forEach(function (a) {
                const base     = a.dataset.baseUrl || '#';
                const provider = a.dataset.provider || '';
                if (base === '#' || !ci || !co) { a.href = base; return; }
                a.href = buildBookUrl(base, provider, ci, co);
            });

            // ── Panneau chambres disponibles ────────────────────────────
            renderRoomsPanel(card, nights, ci, co);
        });
    }

    // ── Écoute des changements de date ────────────────────────────────────
    document.getElementById('bk-checkin').addEventListener('change', function () {
        const co = document.getElementById('bk-checkout');
        co.min = this.value;
        if (co.value && co.value <= this.value) co.value = '';
        bkUpdate();
    });
    document.getElementById('bk-checkout').addEventListener('change', bkUpdate);
})();
</script>
@endif

@include('partials.homepage-footer')
</body>
</html>
