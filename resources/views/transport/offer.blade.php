<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $offer->name }}@if($company) — {{ $company->name }}@endif — {{ $siteBrand['site_name'] }}</title>
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    @if($offer->mode === 'chauffeur')<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.css">@endif
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Montserrat', sans-serif; background: #E6F0EA; color: #111111; }
        .tx-seg { display: grid; grid-auto-flow: column; grid-auto-columns: 1fr; gap: 4px; padding: 4px; border-radius: 14px; background: #E6F0EA; }
        .tx-seg label { position: relative; text-align: center; padding: 9px 6px; border-radius: 10px; font-size: 12.5px; font-weight: 700; cursor: pointer; color: #333333; }
        .tx-seg input { position: absolute; opacity: 0; }
        .tx-seg label:has(input:checked) { background: #fff; color: #B85600; box-shadow: 0 2px 8px rgba(14,59,42,.12); }
        .tx-seg label:has(input:focus-visible) { outline: 3px solid #EB6E00; }
        .tx-map { height: 260px; border-radius: 16px; border: 1px solid #C3DACD; z-index: 0; }
        .tx-trip { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 8px; align-items: center; padding: 10px 12px; margin-top: 6px; border: 1.5px solid #C3DACD; border-radius: 14px; background: #fff; cursor: pointer; font-size: 13px; }
        .tx-trip:has(input:checked) { border-color: #EB6E00; background: #E6F0EA; }
        .tx-trip input { position: absolute; opacity: 0; }
        .tx-trip.is-full { opacity: .5; cursor: not-allowed; }
        .tx-bus { display: grid; gap: 6px; padding: 12px; border-radius: 18px; background: #fff; border: 1px solid #C3DACD; }
        .tx-seat { height: 38px; border-radius: 10px 10px 6px 6px; border: 1.5px solid #C3DACD; background: #E6F0EA; color: #006B3F; font-size: 12px; font-weight: 800; cursor: pointer; }
        .tx-seat:disabled { background: #E6F0EA; border-color: #C3DACD; color: #8AA99B; cursor: not-allowed; }
        .tx-seat.is-on { background: #EB6E00; border-color: #EB6E00; color: #fff; }
        .tx-seat:focus-visible { outline: 3px solid #EB6E00; outline-offset: 1px; }
        .tx-aisle { visibility: hidden; }
    </style>
    @include('partials.detail-theme')
    @include('partials.booking-page-theme')
    @include('partials.offer-page-theme')
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
    <style>
        /* ═══ Fiche offre de transport (maquette « Transfert aéroport ») ═══ */
        body.dx { background: #FFFFFF; }
        .tr { position: relative; font-family: 'Montserrat', sans-serif; color: #111111; }
        .tr * { box-sizing: border-box; }
        /* Icônes nues dans ce bloc (la règle générale du site les met sinon dans une pastille). */
        html body .tr i.ico, html body .tr i[class*="fa-"] { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; color: inherit; }
        html body .tr .ico > svg { width: 1.15em !important; height: 1.15em !important; }
        .tr-crumb svg { display: block; width: 17px; height: 17px; }

        /* Héros */
        .tr-hero { position: relative; overflow: hidden; min-height: 390px; background: linear-gradient(90deg, #0A4A2A 0%, #006B3F 60%); color: #fff; }
        .tr-hero.is-plain { min-height: 0; }
        .tr-hero__photo { position: absolute; top: 0; right: 0; bottom: 0; left: 36%; background-size: cover; background-position: center; }
        .tr-hero__photo::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #04532F 0%, rgba(4,83,47,.85) 10%, rgba(4,83,47,.3) 26%, rgba(4,83,47,0) 42%); }
        .tr-hero__in { position: relative; z-index: 1; max-width: 1280px; margin: 0 auto; padding: 16px 32px 96px; }
        .tr-hero__txt { max-width: 620px; }
        .tr-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 9px; margin: 0; padding: 0; list-style: none; font-size: 14px; font-weight: 600; }
        .tr-crumb a { color: #fff !important; } .tr-crumb a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .tr-crumb li + li::before { content: '›'; margin-right: 9px; font-size: 17px; opacity: .9; }
        .tr-badge { display: inline-flex; align-items: center; gap: 9px; height: 34px; margin-top: 18px; padding: 0 16px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 14px; font-weight: 800; text-transform: uppercase; }
        html body .tr-badge .ico { font-size: 19px !important; }
        .tr-title { margin: 12px 0 0; font-size: clamp(36px, 2.8vw + 16px, 58px); font-weight: 900; line-height: 1.04; letter-spacing: -.015em; color: #fff !important; }
        .tr-title em { font-style: normal; color: #EB6E00 !important; white-space: nowrap; }
        .tr-lead { max-width: 46ch; margin: 14px 0 0; font-size: 18px; line-height: 1.4; color: #fff !important; }
        .tr-where { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 0; margin: 16px 0 0; font-size: 16px; font-weight: 700; }
        .tr-where > * { display: inline-flex; align-items: center; gap: 9px; color: #fff !important; }
        .tr-where > * + * { margin-left: 16px; padding-left: 16px; border-left: 1.5px solid rgba(255,255,255,.55); }
        .tr-where a:hover { text-decoration: underline; text-underline-offset: 3px; }
        html body .tr-where .ico { font-size: 20px !important; color: #F4B860; }
        .tr-acts { position: absolute; z-index: 2; top: 16px; right: max(32px, calc(50% - 608px)); display: flex; gap: 12px; }
        .tr-round { display: inline-flex; align-items: center; justify-content: center; width: 50px; height: 50px; border: 0; border-radius: 50%; background: #fff; color: #111111 !important; box-shadow: 0 8px 20px -8px rgba(0,0,0,.45); cursor: pointer; }
        html body .tr-round .ico { font-size: 21px !important; }

        .tr-wrap { position: relative; max-width: 1280px; margin: 0 auto; padding: 0 32px 56px; }

        /* Bandeau d'infos clés, à cheval sur le héros */
        .tr-keys { position: relative; z-index: 3; display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; margin: -62px 0 0; padding: 10px; list-style: none; border-radius: 22px; background: #fff; box-shadow: 0 18px 40px -22px rgba(17,17,17,.5); }
        .tr-keys li { display: flex; align-items: center; gap: 14px; min-height: 70px; padding: 10px 16px; border-radius: 16px; background: #F5F9F6; border: 1px solid #E1ECE5; font-size: 14.5px; line-height: 1.25; color: #111111; }
        .tr-keys li span { display: flex; flex-direction: column; }
        .tr-keys li b { font-weight: 800; }
        html body .tr-keys li .ico { font-size: 28px !important; color: #006B3F; }
        .tr-keys li.is-orange { background: #EB6E00; border-color: #EB6E00; color: #fff; }
        .tr-keys li.is-green { background: #006B3F; border-color: #006B3F; color: #fff; }
        html body .tr-keys li.is-orange .ico, html body .tr-keys li.is-green .ico { color: #fff; }

        /* Onglets */
        .tr-tabs { display: flex; gap: 4px; margin: 18px 0 0; padding: 6px; overflow-x: auto; scrollbar-width: none; border-radius: 16px; background: #fff; border: 1px solid #ECE7DE; box-shadow: 0 10px 26px -20px rgba(17,17,17,.45); }
        .tr-tabs::-webkit-scrollbar { display: none; }
        .tr-tabs a { flex: 1 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 46px; padding: 0 18px; border-radius: 12px; font-size: 15px; font-weight: 700; color: #111111 !important; white-space: nowrap; }
        html body .tr-tabs a .ico { font-size: 22px !important; color: #006B3F; }
        .tr-tabs a:hover { background: #F0F6F2; }
        .tr-tabs a.is-active { background: #006B3F; color: #fff !important; }
        html body .tr-tabs a.is-active .ico { color: #fff; }
        .tr-tabs a:focus-visible, .tr-zone:focus-visible, .tr-other:focus-visible, .tr-round:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        /* Colonnes */
        .tr-grid { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 36px; align-items: start; margin-top: 28px; }
        .tr-main { display: flex; flex-direction: column; gap: 36px; min-width: 0; }
        .tr-sec { scroll-margin-top: 150px; }
        .tr-h2 { position: relative; margin: 0 0 18px; padding-bottom: 10px; font-size: 30px; font-weight: 800; line-height: 1.15; letter-spacing: -.01em; color: #006B3F; }
        .tr-h2 small { font-size: 18px; font-weight: 700; }
        .tr-h2::after { content: none; position: absolute; left: 0; bottom: 0; width: 64px; height: 5px; border-radius: 3px; background: #EB6E00; }

        .tr-hl { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px 28px; margin: 0; padding: 0; list-style: none; }
        .tr-hl li { display: grid; grid-template-columns: 46px minmax(0, 1fr); gap: 14px; align-items: start; }
        .tr-hl__ico { display: inline-flex; align-items: center; justify-content: center; width: 46px; height: 46px; border-radius: 12px; background: #FFF1E2; color: #EB6E00; }
        html body .tr-hl__ico .ico { font-size: 24px !important; }
        .tr-hl b { display: block; font-size: 16.5px; font-weight: 800; color: #111111; }
        .tr-hl small { display: block; margin-top: 2px; font-size: 14.5px; line-height: 1.4; color: #333333; }

        .tr-route { display: flex; align-items: center; gap: 16px; padding: 14px 20px; border-radius: 16px; background: linear-gradient(90deg, #0A4A2A, #0F6A3A); color: #fff; }
        .tr-route__ico { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border-radius: 50%; background: rgba(255,255,255,.14); }
        html body .tr-route__ico .ico { font-size: 24px !important; }
        .tr-route b { display: block; font-size: 18px; font-weight: 800; }
        .tr-route small { display: block; font-size: 13.5px; opacity: .92; }
        .tr-zones { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 12px 0 0; padding: 0; list-style: none; }
        .tr-zone { display: flex; align-items: center; gap: 10px; width: 100%; min-height: 50px; padding: 8px 16px; border: 1px solid #ECE7DE; border-radius: 14px; background: #fff; box-shadow: 0 8px 20px -18px rgba(17,17,17,.6); text-align: left; cursor: pointer; transition: border-color .2s ease; }
        .tr-zone:hover, .tr-zone.is-on { border-color: #EB6E00; }
        .tr-zone.is-on { background: #FFF6EC; }
        html body .tr-zone .ico { font-size: 19px !important; color: #EB6E00; }
        .tr-zone span { flex: 1; min-width: 0; font-size: 15px; font-weight: 700; color: #111111; }
        .tr-zone b { font-size: 15.5px; font-weight: 800; color: #EB6E00; white-space: nowrap; }

        .tr-opts { margin: 0; padding: 6px 18px; list-style: none; border: 1px solid #ECE7DE; border-radius: 18px; background: #fff; box-shadow: 0 10px 26px -22px rgba(17,17,17,.5); }
        .tr-opts li { display: grid; grid-template-columns: 40px minmax(0, 1fr) auto; gap: 16px; align-items: center; padding: 10px 0; }
        .tr-opts li + li { border-top: 1px solid #EFEBE3; }
        .tr-opts__ico { display: inline-flex; align-items: center; justify-content: center; width: 40px; height: 40px; border-radius: 10px; background: #FFF1E2; color: #EB6E00; }
        html body .tr-opts__ico .ico { font-size: 21px !important; }
        .tr-opts span { font-size: 16px; font-weight: 700; color: #111111; }
        .tr-opts b { font-size: 16.5px; font-weight: 800; color: #111111; white-space: nowrap; }
        .tr-opts b small { font-size: 13px; font-weight: 500; color: #333333; }

        .tr-others { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .tr-other { position: relative; display: grid; grid-template-columns: 140px minmax(0, 1fr); gap: 16px; padding: 8px; border-radius: 18px; background: #fff; border: 1px solid #ECE7DE; box-shadow: 0 12px 30px -22px rgba(17,17,17,.5); color: #111111 !important; transition: transform .2s ease; }
        .tr-other:hover { transform: translateY(-2px); }
        .tr-other__img { display: flex; align-items: center; justify-content: center; min-height: 116px; overflow: hidden; border-radius: 12px; background: linear-gradient(135deg, #0A4A2A, #0F6A3A); color: #fff; }
        .tr-other__img img { width: 100%; height: 100%; object-fit: cover; }
        html body .tr-other__img i { font-size: 34px !important; }
        .tr-other__body { display: flex; flex-direction: column; min-width: 0; padding: 6px 52px 6px 0; }
        .tr-other__body b { font-size: 17px; font-weight: 800; line-height: 1.2; }
        .tr-other__body small { margin-top: 4px; font-size: 13.5px; color: #333333; }
        .tr-other__price { white-space: nowrap; margin-top: auto; padding-top: 8px; font-size: 21px; font-weight: 900; color: #EB6E00; }
        .tr-other__price small { font-size: 14px; font-weight: 700; color: #EB6E00; }
        .tr-other__go { position: absolute; right: 14px; bottom: 14px; display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 50%; background: #EB6E00; color: #fff; }
        html body .tr-other__go .ico { font-size: 20px !important; }

        /* Carte de réservation */
        .tr-side { display: flex; flex-direction: column; gap: 18px; }
        .tr .tr-book { padding: 0 !important; overflow: hidden; border: 1px solid #ECE7DE !important; border-radius: 24px !important; background: #fff !important; box-shadow: 0 22px 44px -26px rgba(17,17,17,.45) !important; }
        .tr-book__head { display: flex; align-items: center; gap: 14px; margin: 0; padding: 20px 24px; border-radius: 0 0 22px 22px; background: linear-gradient(90deg, #0A4A2A, #0F6A3A); color: #fff; font-size: 21px; font-weight: 800; line-height: 1.2; }
        html body .tr-book__head .ico { font-size: 30px !important; }
        .tr-book__price { padding: 16px 24px 0; }
        .tr-book__price small { display: block; font-size: 15px; font-weight: 600; color: #333333; }
        .tr-book__price b { display: block; font-size: 36px; font-weight: 900; line-height: 1.1; color: #EB6E00; }
        .tr .tr-book .ox-card__body { padding: 10px 24px 22px !important; }
        .tr .tr-book .tp-submit { display: flex; width: 100%; height: 56px; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 999px; background: #EB6E00 !important; color: #fff !important; font-size: 18px; font-weight: 800; box-shadow: 0 12px 24px -14px rgba(235,110,0,.95); }
        .tr .tr-book .tp-submit:hover { background: #D46200 !important; }
        .tr-trust { display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 10px; padding: 0 24px 22px; }
        .tr-trust p { display: flex; align-items: center; gap: 10px; margin: 0; padding: 10px 12px; border-radius: 14px; background: #F5F9F6; font-size: 13px; font-weight: 700; line-height: 1.25; color: #111111; }
        html body .tr-trust .ico { font-size: 24px !important; color: #006B3F; }
        .tr-why { padding: 20px 22px; border-radius: 20px; background: #F2F8F4; border: 1px solid #E1ECE5; }
        .tr-why h3 { display: flex; align-items: center; gap: 10px; margin: 0 0 12px; font-size: 20px; font-weight: 800; color: #006B3F; }
        html body .tr-why h3 .ico { font-size: 24px !important; color: #EB6E00; }
        .tr-why ul { display: grid; gap: 9px; margin: 0; padding: 0; list-style: none; }
        .tr-why li { display: flex; align-items: flex-start; gap: 10px; font-size: 15px; line-height: 1.35; color: #333333; }
        .tr-why__tick { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 20px; height: 20px; margin-top: 1px; border-radius: 50%; background: #1E9C55; color: #fff; }

        @media (max-width: 1100px) { .tr-grid { grid-template-columns: minmax(0, 1fr) 340px; gap: 26px; } .tr-others { grid-template-columns: minmax(0, 1fr); } }
        @media (max-width: 1023px) { .tr-grid { grid-template-columns: minmax(0, 1fr); } .tr-side { max-width: 560px; } }
        @media (max-width: 760px) {
            .tr-hero { min-height: 0; }
            .tr-hero__photo { left: 0; }
            .tr-hero__photo::before { background: linear-gradient(0deg, rgba(4,83,47,.97) 40%, rgba(4,83,47,.55) 72%, rgba(4,83,47,.25)); }
            .tr-hero__in { padding: 76px 18px 90px; }
            .tr-acts { top: 14px; right: 18px; } .tr-round { width: 44px; height: 44px; }
            .tr-lead { font-size: 16px; }
            .tr-where { font-size: 14.5px; }
            .tr-wrap { padding: 0 16px 48px; }
            .tr-keys { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: -58px; padding: 8px; }
            .tr-keys li { min-height: 60px; gap: 10px; padding: 8px 12px; font-size: 13px; }
            html body .tr-keys li .ico { font-size: 24px !important; }
            .tr-tabs a { flex: none; }
            .tr-h2 { font-size: 25px; }
            .tr-hl, .tr-zones { grid-template-columns: minmax(0, 1fr); }
            .tr-other { grid-template-columns: 96px minmax(0, 1fr); }
            .tr-other__img { min-height: 96px; }
        }
        @media (prefers-reduced-motion: reduce) { .tr-other, .tr-zone { transition: none; } }
    </style>
</head>
<body class="dx text-[#0E3B2A]">
    @include('partials.page-background')
    @include('partials.public-top-nav')
@php
    $fmt = fn (int $x) => number_format($x, 0, ',', ' ').' FCFA';
    $images = collect($offer->images ?? [])->filter()->values();
    $extras = $offer->extrasList();
    $user = auth()->user();
    $min = now('Africa/Abidjan')->addHours(3)->format('Y-m-d\TH:i');
    $def = now('Africa/Abidjan')->addDay()->setTime(10, 0)->format('Y-m-d\TH:i');
    $perLabel = ['booking' => __('/ réservation'), 'day' => __('/ jour'), 'passenger' => __('/ passager')];
@endphp
@php
    $hrs = fn ($m) => intdiv($m, 60).' h '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT);
    $zones = $offer->mode === 'transfer' ? $offer->zones() : [];

    // ── Présentation (maquette « Transfert aéroport ») ──
    $trHero = $images->first() ?: ($company?->cover_image ? (\Illuminate\Support\Str::startsWith($company->cover_image, ['http://', 'https://', '/']) ? $company->cover_image : asset('storage/'.ltrim($company->cover_image, '/'))) : null);
    // Titre : la fin passe en orange (dernier mot, ou seconde moitié pour un titre long).
    $trTitle = [$offer->name, ''];
    $trW = preg_split('/\s+/', trim($offer->name));
    if (count($trW) === 2) {
        $trTitle = [$trW[0].' ', $trW[1]];
    } elseif (preg_match('/^(.+?\s(?:de la|de l’|de l\'|du|des|de|d’|au|aux|à la|avec|sans)\s?)(\S.*)$/u', $offer->name, $trM)) {
        $trTitle = [$trM[1], $trM[2]];
    } elseif (count($trW) > 2) {
        $trTitle = [implode(' ', array_slice($trW, 0, (int) ceil(count($trW) / 2))).' ', implode(' ', array_slice($trW, (int) ceil(count($trW) / 2)))];
    }
    $trIcon = ['transfer' => 'plane', 'chauffeur' => 'car', 'rental' => 'car', 'line' => 'bus'][$offer->mode] ?? 'car';
    $trCancelShort = $offer->free_cancellation_hours === null ? null : ($offer->free_cancellation_hours === 0 ? __('Gratuite jusqu\'au départ') : __('Gratuite jusqu\'à :h h avant', ['h' => $offer->free_cancellation_hours]));
    $trKeys = array_values(array_filter([
        $offer->max_passengers ? ['users-group-rounded', __('Passagers'), __(':n max', ['n' => $offer->max_passengers])] : null,
        $offer->max_luggage ? ['suitcase', __('Bagages'), __(':n bagages', ['n' => $offer->max_luggage])] : null,
        $offer->mode === 'transfer' && $offer->free_waiting_minutes ? ['hourglass', __('Attente offerte'), $offer->free_waiting_minutes.' min'] : null,
        $offer->mode === 'line' && $offer->trip_minutes ? ['clock-circle', __('Durée'), __('Environ :h', ['h' => $hrs($offer->trip_minutes)])] : null,
        $offer->mode === 'rental' && $offer->included_km ? ['route', __('Kilométrage'), __(':n km / jour inclus', ['n' => $offer->included_km])] : null,
        ['calendar', __('Réservation'), $offer->bookableOnline() ? __('Confirmation immédiate') : __('Sur demande')],
        $trCancelShort ? ['restart', __('Annulation'), $trCancelShort] : null,
    ]));
    $trKeyTone = ['is-orange', '', 'is-green', 'is-orange', ''];
    $trOptIcon = function (string $label): string {
        $l = mb_strtolower($label);
        return match (true) {
            str_contains($l, 'siège') || str_contains($l, 'enfant') || str_contains($l, 'bébé') => 'accessibility',
            str_contains($l, 'bagage') || str_contains($l, 'valise') => 'suitcase',
            str_contains($l, 'gps') => 'map-point',
            str_contains($l, 'chauffeur') || str_contains($l, 'conducteur') || str_contains($l, 'guide') || str_contains($l, 'bilingue') || str_contains($l, 'accueil') => 'user-id',
            str_contains($l, 'nuit') => 'moon',
            default => 'star',
        };
    };
    $trBookTitle = ['transfer' => __('Réservez votre transfert'), 'chauffeur' => __('Réservez votre chauffeur'), 'rental' => __('Réservez votre véhicule'), 'line' => __('Réservez votre trajet')][$offer->mode] ?? __('Réserver');
    $trWhy = array_values(array_filter([
        $offer->mode === 'transfer' ? __('Prix fixe, sans compteur') : __('Prix connu avant de payer'),
        $offer->bookableOnline() ? __('Confirmation immédiate') : null,
        $offer->vehicle_category ? __('Véhicule : :v', ['v' => __(\App\Models\TransportOffer::VEHICLE_CATEGORIES[$offer->vehicle_category])]) : null,
        $offer->cancellationLabel(),
        __('Paiement Mobile Money, carte ou solde'),
    ]));
@endphp

<div class="tr">
    <section class="tr-hero{{ $trHero ? '' : ' is-plain' }}" aria-labelledby="tr-title">
        @if($trHero)<div class="tr-hero__photo" style="background-image:url('{{ $trHero }}')" role="img" aria-label="{{ $offer->name }}"></div>@endif
        <div class="tr-acts">
            <button type="button" class="tr-round" data-place-share="{{ url()->current() }}" data-place-title="{{ $offer->name }}" aria-label="{{ __('Partager :name', ['name' => $offer->name]) }}" title="{{ __('Partager') }}"><x-icon name="share" /></button>
        </div>
        <div class="tr-hero__in">
            <div class="tr-hero__txt">
                <nav aria-label="{{ __('Fil d\'Ariane') }}">
                    <ol class="tr-crumb">
                        <li><a href="{{ url('/') }}" aria-label="{{ __('Accueil') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9v11h13V9"/><path d="M10 20v-5.5h4V20"/></svg></a></li>
                        <li><a href="{{ route('transport-company.index') }}">{{ __('Transports & Mobilité') }}</a></li>
                        @if($company)<li><a href="{{ route('transport-company.show', $company->slug) }}">{{ $company->name }}</a></li>@endif
                        <li aria-current="page">{{ $offer->name }}</li>
                    </ol>
                </nav>
                <span class="tr-badge"><x-icon name="{{ $trIcon }}" />{{ $offer->modeLabel() }}</span>
                <h1 class="tr-title" id="tr-title">{{ $trTitle[0] }}@if($trTitle[1] !== '')<em>{{ $trTitle[1] }}</em>@endif</h1>
                @if($offer->description)<p class="tr-lead">{{ \Illuminate\Support\Str::limit(strip_tags((string) $offer->description), 140) }}</p>@endif
                <p class="tr-where">
                    @if($company)<a href="{{ route('transport-company.show', $company->slug) }}"><x-icon name="map-point" />{{ $company->name }}</a>@endif
                    @if($offer->mode === 'line')<span><x-icon name="route" />{{ $offer->route_from }} → {{ $offer->route_to }}</span>@endif
                    @if($offer->mode === 'transfer' && $offer->origin_label)<span><x-icon name="plane" />{{ $offer->origin_label }}</span>@endif
                    @if($offer->vehicle_category)<span><x-icon name="car" />{{ __(\App\Models\TransportOffer::VEHICLE_CATEGORIES[$offer->vehicle_category]) }}</span>@endif
                </p>
            </div>
        </div>
    </section>

<div class="tr-wrap">
    <ul class="tr-keys">
        @foreach($trKeys as $i => $k)
            <li class="{{ $trKeyTone[$i % 5] }}"><x-icon name="{{ $k[0] }}" /><span>{{ $k[1] }}<b>{{ $k[2] }}</b></span></li>
        @endforeach
    </ul>

    <nav class="tr-tabs" data-ox-tabs aria-label="{{ __('Sections de la page') }}">
        <a href="#apercu"><x-icon name="info-circle" />{{ __('Aperçu') }}</a>
        @if($zones)<a href="#tarifs"><x-icon name="tag-price" />{{ __('Tarifs') }}</a>@endif
        @if($extras)<a href="#options"><x-icon name="star" />{{ __('Options') }}</a>@endif
        @if($images->isNotEmpty())<a href="#galerie"><x-icon name="gallery" />{{ __('Galerie') }}</a>@endif
        @if($others->isNotEmpty())<a href="#autres"><x-icon name="widget" />{{ __('Autres offres') }}</a>@endif
    </nav>

    <div class="tr-grid">
        <div class="tr-main">
            <section class="tr-sec" id="apercu">
                <h2 class="tr-h2">{{ __('En bref') }}</h2>
                <ul class="tr-hl">
                    @php $hl = fn ($icon, $title, $text = null) => ['i' => $icon, 't' => $title, 'x' => $text]; $trHl = []; @endphp
                    @if($offer->mode === 'transfer')
                        @php
                            $trHl[] = $hl('tag-price', __('Prix fixe, sans compteur'), __('Le prix affiché est celui que vous payez.'));
                            $trHl[] = $hl('plane', __('Suivi de votre vol'), __('Le chauffeur s\'adapte en cas de retard.'));
                            $trHl[] = $hl('user-id', __('Accueil personnalisé'), __('Accueil avec pancarte à votre nom'));
                            if ($offer->free_waiting_minutes) $trHl[] = $hl('hourglass', __('Attente incluse'), __(':n min d\'attente gratuite', ['n' => $offer->free_waiting_minutes]));
                        @endphp
                    @elseif($offer->mode === 'chauffeur')
                        @php
                            $trHl[] = $hl('calculator', __('Prix connu d\'avance'), __('Prix calculé avant de réserver'));
                            if ($offer->half_day_xof) $trHl[] = $hl('clock-circle', __('Demi-journée'), $fmt($offer->half_day_xof));
                            if ($offer->full_day_xof) $trHl[] = $hl('sun', __('Journée'), $fmt($offer->full_day_xof));
                        @endphp
                    @elseif($offer->mode === 'rental')
                        @php
                            $trHl[] = $hl('calendar', __(':a / jour', ['a' => $fmt((int) $offer->price_xof)]), $offer->weekly_daily_xof ? __(':a / jour dès 7 jours', ['a' => $fmt($offer->weekly_daily_xof)]) : null);
                            if ($offer->included_km) $trHl[] = $hl('route', __(':n km / jour inclus', ['n' => $offer->included_km]), $offer->extra_km_xof ? __(':a le km en plus', ['a' => $fmt($offer->extra_km_xof)]) : null);
                            if ($offer->deposit_xof) $trHl[] = $hl('shield-check', __('Caution'), __('Caution de :a au retrait', ['a' => $fmt($offer->deposit_xof)]));
                            $trHl[] = $hl('user-id', __('Permis et pièce d\'identité en ligne'), $offer->min_driver_age ? __('conducteur :n ans min.', ['n' => $offer->min_driver_age]) : null);
                        @endphp
                    @elseif($offer->mode === 'line')
                        @php
                            $trHl[] = $hl('chair', __('Choix du siège'), __('Sur le plan du car, au moment de réserver.'));
                            $trHl[] = $hl('qr-code', __('Billet QR'), __('Billet QR à présenter à l\'embarquement'));
                        @endphp
                    @endif
                    @php if ($offer->night_surcharge_percent) $trHl[] = $hl('moon', __('Tarif de nuit'), __('Nuit (22 h – 6 h) : +:p %', ['p' => $offer->night_surcharge_percent])); @endphp
                    @foreach($trHl as $h)
                        <li><span class="tr-hl__ico"><x-icon name="{{ $h['i'] }}" /></span><span><b>{{ $h['t'] }}</b>@if($h['x'])<small>{{ $h['x'] }}</small>@endif</span></li>
                    @endforeach
                </ul>
            </section>

            @if($zones)
                <section class="tr-sec" id="tarifs">
                    <h2 class="tr-h2">{{ __('Prix fixe par quartier') }}</h2>
                    <div class="tr-route"><span class="tr-route__ico"><x-icon name="plane" /></span><span><b>{{ $offer->origin_label }}</b><small>{{ __('Dans les deux sens, même prix') }}@if($offer->round_trip_discount_percent) · {{ __('Aller-retour : −:p %', ['p' => $offer->round_trip_discount_percent]) }}@endif</small></span></div>
                    <ul class="tr-zones">
                        @foreach($zones as $i => $z)
                            <li><button type="button" class="tr-zone" data-ox-zone="{{ $i }}"><x-icon name="map-point" /><span>{{ $z['label'] }}</span><b>{{ $fmt($z['price_xof']) }}</b></button></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if($extras)
                <section class="tr-sec" id="options">
                    <h2 class="tr-h2">{{ __('Options') }} <small>({{ __('suppléments') }})</small></h2>
                    <ul class="tr-opts">
                        @foreach($extras as $e)
                            <li><span class="tr-opts__ico"><x-icon name="{{ $trOptIcon($e['label']) }}" /></span><span>{{ $e['label'] }}</span><b>{{ $fmt($e['price_xof']) }} <small>{{ $perLabel[$e['per']] }}</small></b></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if($images->isNotEmpty())
                <section class="tr-sec" id="galerie">
                    <h2 class="tr-h2">{{ __('Galerie') }}</h2>
                    <div class="tp-gal is-{{ min($images->count(), 5) }}">@foreach($images->take(5) as $i => $img)<button type="button" data-lb="{{ $i }}" aria-label="{{ __('Agrandir la photo :n', ['n' => $i + 1]) }}"><img src="{{ $img }}" alt="{{ $offer->name }}" loading="lazy">@if($i === 4 && $images->count() > 5)<span class="tp-gal__more">+{{ $images->count() - 5 }}</span>@endif</button>@endforeach</div>
                </section>
            @endif

            @if($others->isNotEmpty())
                <section class="tr-sec" id="autres">
                    <h2 class="tr-h2">{{ __('Autres offres') }}</h2>
                    <div class="tr-others">
                        @foreach($others as $o)
                            @php $oImg = collect($o->images ?? [])->filter()->first(); @endphp
                            <a href="{{ $o->slug ? route('transport-offer.show', $o->slug) : '#' }}" class="tr-other">
                                <span class="tr-other__img">@if($oImg)<img src="{{ $oImg }}" alt="" loading="lazy">@else<i class="fas {{ \App\Models\TransportOffer::MODE_ICONS[$o->mode] ?? 'fa-car-side' }}" aria-hidden="true"></i>@endif</span>
                                <span class="tr-other__body">
                                    <b>{{ $o->name }}</b>
                                    <small>{{ $o->modeLabel() }}</small>
                                    <span class="tr-other__price">{{ $fmt($o->fromPrice()) }}@if($o->mode === 'rental') <small>{{ __('/ jour') }}</small>@endif</span>
                                </span>
                                <span class="tr-other__go"><x-icon name="arrow-right" /></span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>

        <aside class="tr-side w-full" id="reserver">
            <div class="tp-card ox-card tr-book">
                <p class="tr-book__head"><x-icon name="{{ $trIcon === 'plane' ? 'car' : $trIcon }}" /><span>{{ $trBookTitle }}</span></p>
                <div class="tr-book__price">
                    <small>{{ __('À partir de') }}</small>
                    <b>{{ $fmt($offer->fromPrice()) }}@if($offer->mode === 'rental') <small class="inline text-base">{{ __('/ jour') }}</small>@endif</b>
                </div>
                <div class="ox-card__body">
                @if(! $offer->bookableOnline())
                    <p class="tp-note">{{ __('Cette offre se réserve sur demande : la compagnie vous répond avec un prix.') }}</p>
                    @if($company)<a href="{{ route('transport-company.show', $company->slug) }}#reserver" class="tp-submit inline-flex items-center justify-center gap-2"><x-icon name="chat-round-dots" />{{ __('Faire une demande') }}</a>@endif
                @elseif(! $user)
                    <a href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}" class="tp-submit inline-flex items-center justify-center gap-2"><i class="fas fa-right-to-bracket" aria-hidden="true"></i>{{ __('Se connecter pour réserver') }}</a>
                @elseif($user->role !== 'visitor')
                    <p class="tp-note">{{ __('Les réservations se font avec un compte visiteur.') }}</p>
                @else
                    <form method="POST" action="{{ route('transport-offer.book', $offer->slug) }}" id="tx-form" data-quote="{{ route('transport-offer.quote', $offer->slug) }}">
                        @csrf
                        @if($offer->mode === 'transfer')
                            <div class="tx-seg" role="radiogroup" aria-label="{{ __('Sens du transfert') }}">
                                <label><input type="radio" name="direction" value="from" @checked(old('direction', 'from') === 'from')>{{ __('Depuis') }} {{ \Illuminate\Support\Str::limit($offer->origin_label, 18) }}</label>
                                <label><input type="radio" name="direction" value="to" @checked(old('direction') === 'to')>{{ __('Vers') }} {{ \Illuminate\Support\Str::limit($offer->origin_label, 18) }}</label>
                            </div>
                            <label for="tx-zone" class="tp-label">{{ __('Destination') }}</label>
                            <select id="tx-zone" name="zone" class="tp-select">@foreach($offer->zones() as $i => $z)<option value="{{ $i }}" @selected(old('zone') == $i)>{{ $z['label'] }} — {{ $fmt($z['price_xof']) }}</option>@endforeach</select>
                            <label for="tx-addr" class="tp-label">{{ __('Adresse ou hôtel') }}</label>
                            <input id="tx-addr" name="address" maxlength="255" value="{{ old('address') }}" class="tp-input" placeholder="{{ __('ex : Hôtel Ivoire, Cocody') }}">
                            <label for="tx-start" class="tp-label" data-label-from="{{ __('Atterrissage prévu') }}" data-label-to="{{ __('Heure de prise en charge') }}">{{ __('Atterrissage prévu') }}</label>
                            <input id="tx-start" type="datetime-local" name="starts_at" required min="{{ $min }}" value="{{ old('starts_at', $def) }}" class="tp-input">
                            <div id="tx-flight-wrap"><label for="tx-flight" class="tp-label">{{ __('Numéro de vol') }}</label>
                                <input id="tx-flight" name="flight_number" maxlength="12" value="{{ old('flight_number') }}" class="tp-input uppercase" placeholder="AF702"></div>
                            <label class="tp-extra mt-3"><input type="checkbox" name="round_trip" value="1" id="tx-rt" @checked(old('round_trip'))><span>{{ __('Aller-retour') }}@if($offer->round_trip_discount_percent) <small class="text-[#006B3F] font-bold">−{{ $offer->round_trip_discount_percent }} %</small>@endif</span><span></span></label>
                            <div id="tx-return" hidden><label for="tx-ret" class="tp-label">{{ __('Retour le') }}</label><input id="tx-ret" type="datetime-local" name="return_at" min="{{ $min }}" value="{{ old('return_at') }}" class="tp-input"></div>
                        @elseif($offer->mode === 'chauffeur')
                            <div class="tx-seg" role="radiogroup" aria-label="{{ __('Formule') }}">
                                @if($offer->per_km_xof)<label><input type="radio" name="package" value="trip" @checked(old('package', 'trip') === 'trip')>{{ __('Trajet') }}</label>@endif
                                @if($offer->half_day_xof)<label><input type="radio" name="package" value="half_day" @checked(old('package', $offer->per_km_xof ? '' : 'half_day') === 'half_day')>{{ __('Demi-journée') }}</label>@endif
                                @if($offer->full_day_xof)<label><input type="radio" name="package" value="full_day" @checked(old('package') === 'full_day')>{{ __('Journée') }}</label>@endif
                            </div>
                            <div id="tx-map-wrap">
                                <p class="tp-note">{{ __('Touchez la carte : 1er point = départ, 2e point = arrivée.') }} <button type="button" id="tx-map-reset" class="font-bold text-[#B85600]">{{ __('Recommencer') }}</button></p>
                                <div id="tx-map" class="tx-map" role="application" aria-label="{{ __('Carte : choisissez le départ puis l\'arrivée') }}"></div>
                                <input type="hidden" name="pickup_lat" value="{{ old('pickup_lat') }}"><input type="hidden" name="pickup_lng" value="{{ old('pickup_lng') }}">
                                <input type="hidden" name="dropoff_lat" value="{{ old('dropoff_lat') }}"><input type="hidden" name="dropoff_lng" value="{{ old('dropoff_lng') }}">
                            </div>
                            <label for="tx-pl" class="tp-label">{{ __('Adresse de départ') }}</label><input id="tx-pl" name="pickup_label" required maxlength="255" value="{{ old('pickup_label') }}" class="tp-input" placeholder="{{ __('ex : Riviera 2, rue des Jardins') }}">
                            <label for="tx-dl" class="tp-label">{{ __('Adresse d\'arrivée') }}</label><input id="tx-dl" name="dropoff_label" maxlength="255" value="{{ old('dropoff_label') }}" class="tp-input" placeholder="{{ __('ex : Plateau, tour BICICI') }}">
                            <label for="tx-start" class="tp-label">{{ __('Date et heure') }}</label><input id="tx-start" type="datetime-local" name="starts_at" required min="{{ $min }}" value="{{ old('starts_at', $def) }}" class="tp-input">
                        @elseif($offer->mode === 'rental')
                            <label for="tx-start" class="tp-label">{{ __('Retrait') }}</label><input id="tx-start" type="datetime-local" name="starts_at" required min="{{ $min }}" value="{{ old('starts_at', $def) }}" class="tp-input">
                            <label for="tx-ret" class="tp-label">{{ __('Retour') }}</label><input id="tx-ret" type="datetime-local" name="return_at" required min="{{ $min }}" value="{{ old('return_at', now('Africa/Abidjan')->addDays(4)->setTime(10, 0)->format('Y-m-d\TH:i')) }}" class="tp-input">
                            <label for="tx-pl" class="tp-label">{{ __('Lieu de retrait') }}</label><input id="tx-pl" name="pickup_label" maxlength="255" value="{{ old('pickup_label', $company?->adresse) }}" class="tp-input">
                        @elseif($offer->mode === 'line')
                            <span class="tp-label">{{ __('Départ') }}</span>
                            <div class="max-h-80 overflow-y-auto pr-1 -mr-1" role="radiogroup" aria-label="{{ __('Départ') }}">
                            @forelse($trips as $t)
                                @php $left = $t->seatsLeft(); @endphp
                                <label class="tx-trip relative {{ $left < 1 ? 'is-full' : '' }}"><input type="radio" name="trip_id" value="{{ $t->id }}" @disabled($left < 1) @checked(old('trip_id', $loop->first ? $t->id : null) == $t->id)>
                                    <span><b>{{ ucfirst($t->departs_at->timezone('Africa/Abidjan')->locale(app()->getLocale())->isoFormat('ddd D MMM · HH:mm')) }}</b><br><small class="text-[#557466]">{{ $left < 1 ? __('Complet') : trans_choice(':count place libre|:count places libres', $left) }}</small></span>
                                    <b>{{ $fmt($t->price()) }}</b></label>
                            @empty
                                <p class="tp-note">{{ __('Aucun départ programmé pour le moment.') }}</p>
                            @endforelse
                            </div>
                            <span class="tp-label">{{ __('Vos sièges') }}</span>
                            <div class="tx-bus" id="tx-bus" data-url="{{ route('transport-offer.seats', [$offer->slug, '__T__']) }}" role="group" aria-label="{{ __('Plan des sièges') }}"></div>
                            <p class="tp-note"><span class="inline-block w-3 h-3 rounded bg-[#E6F0EA] border border-[#C3DACD] align-middle"></span> {{ __('libre') }} · <span class="inline-block w-3 h-3 rounded bg-[#E6F0EA] align-middle"></span> {{ __('pris') }} · <span class="inline-block w-3 h-3 rounded bg-[#EB6E00] align-middle"></span> {{ __('votre choix') }}</p>
                            <div id="tx-seat-inputs"></div>
                        @endif

                        @if($offer->mode !== 'line' && $offer->mode !== 'rental')
                            <div class="grid grid-cols-2 gap-2">
                                <label class="tp-label">{{ __('Passagers') }}<input type="number" name="passengers" min="1" max="{{ $offer->max_passengers ?: 50 }}" value="{{ old('passengers', 1) }}" class="tp-input mt-1.5" data-quote-input></label>
                                <label class="tp-label">{{ __('Bagages') }}<input type="number" name="luggage" min="0" max="{{ $offer->max_luggage ?: 20 }}" value="{{ old('luggage', 1) }}" class="tp-input mt-1.5"></label>
                            </div>
                        @endif
                        @if($extras)
                            <span class="tp-label">{{ __('Options') }}</span>
                            @foreach($extras as $i => $e)<label class="tp-extra"><input type="checkbox" name="extras[]" value="{{ $i }}" @checked(in_array($i, old('extras', [])))><span>{{ $e['label'] }}</span><span class="font-bold whitespace-nowrap">+ {{ $fmt($e['price_xof']) }} <small class="font-medium text-[#557466]">{{ $perLabel[$e['per']] }}</small></span></label>@endforeach
                        @endif
                        <label for="tx-phone" class="tp-label">{{ __('Téléphone (joignable le jour J)') }}</label><input id="tx-phone" type="tel" name="phone" required maxlength="30" value="{{ old('phone', $user->phone) }}" class="tp-input">
                        <label for="tx-msg" class="tp-label">{{ __('Précisions pour le chauffeur') }}</label><textarea id="tx-msg" name="message" rows="2" maxlength="1000" class="tp-input">{{ old('message') }}</textarea>
                        <span class="tp-label">{{ __('Paiement') }}</span>
                        <div class="tp-choice">
                            <label><input type="radio" name="payment_method" value="cinetpay" @checked(old('payment_method', 'cinetpay') === 'cinetpay')>{{ __('Mobile Money / carte') }}<small>CinetPay</small></label>
                            <label><input type="radio" name="payment_method" value="wallet" @checked(old('payment_method') === 'wallet')>{{ __('Mon solde') }}<small>Trésors d'Ivoire</small></label>
                        </div>
                        <div class="tp-sum" id="tx-sum" aria-live="polite"><p>{{ __('Calcul du prix…') }}</p></div>
                        @if($errors->transport->any())<p class="tp-err">{{ $errors->transport->first() }}</p>@endif
                        <p class="tp-err hidden" id="tx-err"></p>
                        <button type="submit" class="tp-submit" id="tx-submit"><i class="fas fa-lock mr-1.5" aria-hidden="true"></i><span id="tx-label">{{ __('Réserver') }}</span></button>
                        @if($offer->cancellationLabel())<p class="tp-note"><x-icon name="restart" class="text-[#006B3F] mr-1" />{{ $offer->cancellationLabel() }}.</p>@endif
                    </form>
                @endif
                </div>
                @if($offer->cancellationLabel() || $offer->mode === 'transfer')
                    <div class="tr-trust">
                        @if($offer->cancellationLabel())<p><x-icon name="shield-check" /><span>{{ __('Annulation gratuite') }}<small class="block font-medium">{{ $trCancelShort }}</small></span></p>@endif
                        @if($offer->mode === 'transfer')<p><x-icon name="tag-price" /><span>{{ __('Prix fixe garanti') }}</span></p>@endif
                    </div>
                @endif
            </div>
            <div class="tr-why">
                <h3><x-icon name="verified-check" />{{ __('Pourquoi réserver ici ?') }}</h3>
                <ul>
                    @foreach($trWhy as $w)
                        <li><span class="tr-why__tick" aria-hidden="true"><svg viewBox="0 0 12 12" width="11" height="11"><path d="M2.2 6.3 4.8 8.8 9.8 3.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>{{ $w }}</span></li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>
</div>
</div>
@if($offer->bookableOnline())
<div class="ox-bar" data-ox-bar>
    <span><small>{{ __('À partir de') }}</small><b>{{ $fmt($offer->fromPrice()) }}</b></span>
    <a href="#reserver"><x-icon name="calendar" />{{ __('Réserver') }}</a>
</div>
@endif

@if($images->isNotEmpty())
<div class="tp-lb" id="tp-lb" role="dialog" aria-modal="true" aria-label="{{ __('Photos') }}">
    <button type="button" data-lb-close style="top:16px;right:16px" aria-label="{{ __('Fermer') }}"><i class="fas fa-xmark"></i></button>
    <button type="button" data-lb-step="-1" style="left:16px;top:50%" aria-label="{{ __('Photo précédente') }}"><i class="fas fa-chevron-left"></i></button>
    <img src="" alt="{{ $offer->name }}">
    <button type="button" data-lb-step="1" style="right:16px;top:50%" aria-label="{{ __('Photo suivante') }}"><i class="fas fa-chevron-right"></i></button>
</div>
<script>
(function () {
    const photos = @json($images->values());
    const lb = document.getElementById('tp-lb'), lbImg = lb.querySelector('img');
    let at = 0;
    const show = i => { at = (i + photos.length) % photos.length; lbImg.src = photos[at]; };
    document.querySelectorAll('[data-lb]').forEach(b => b.addEventListener('click', () => { show(+b.dataset.lb); lb.classList.add('is-open'); }));
    lb.querySelector('[data-lb-close]').addEventListener('click', () => lb.classList.remove('is-open'));
    lb.querySelectorAll('[data-lb-step]').forEach(b => b.addEventListener('click', () => show(at + (+b.dataset.lbStep))));
    document.addEventListener('keydown', e => { if (lb.classList.contains('is-open') && e.key === 'Escape') lb.classList.remove('is-open'); });
})();
</script>
@endif

{{-- Tarifs par quartier : un clic présélectionne la destination dans le formulaire. --}}
<script>
(function () {
    const sel = document.getElementById('tx-zone'), zones = document.querySelectorAll('[data-ox-zone]');
    const mark = v => zones.forEach(z => z.classList.toggle('is-on', z.dataset.oxZone === String(v)));
    zones.forEach(z => z.addEventListener('click', () => {
        if (sel) { sel.value = z.dataset.oxZone; sel.dispatchEvent(new Event('change', { bubbles: true })); mark(sel.value); }
        document.getElementById('reserver')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));
    if (sel) { mark(sel.value); sel.addEventListener('change', () => mark(sel.value)); }
})();
</script>

@if($offer->mode === 'chauffeur' && $user?->role === 'visitor')<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.min.js"></script>@endif
<script>
(function () {
    const form = document.getElementById('tx-form'); if (!form) return;
    const mode = @json($offer->mode);
    const T = {{ \Illuminate\Support\Js::from(['total' => __('Total'), 'pay' => __('Réserver et payer :a'), 'error' => __('Une erreur est survenue.'), 'deposit' => __('Caution à verser au retrait'), 'vehicle' => __('Véhicule'), 'seat' => __('Siège :n'), 'pickSeat' => __('Choisissez vos sièges sur le plan.'), 'pickMap' => __('Placez le départ puis l\x27arrivée sur la carte pour voir le prix.')]) }};
    const fmt = n => Number(n).toLocaleString('fr-FR') + ' FCFA';
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const sum = document.getElementById('tx-sum'), err = document.getElementById('tx-err'), label = document.getElementById('tx-label'), submit = document.getElementById('tx-submit');
    let seq = 0, timer = null;
    function refresh() { clearTimeout(timer); timer = setTimeout(quote, 250); }
    function quote() {
        if (mode === 'chauffeur' && (form.querySelector('[name=package]:checked') || {}).value === 'trip' && !(form.querySelector('[name=pickup_lat]').value && form.querySelector('[name=dropoff_lat]').value)) {
            seq++; err.classList.add('hidden'); submit.disabled = true; sum.innerHTML = '<p>' + T.pickMap + '</p>'; return;
        }
        const params = new URLSearchParams(new FormData(form)); params.delete('_token');
        const my = ++seq;
        fetch(form.dataset.quote + '?' + params.toString(), { headers: { Accept: 'application/json' } }).then(r => r.json().then(j => [r.ok, j])).then(([ok, q]) => {
            if (my !== seq) return;
            if (!ok || !q.ok) { err.textContent = q.message || T.error; err.classList.remove('hidden'); submit.disabled = true; sum.innerHTML = ''; return; }
            err.classList.add('hidden'); submit.disabled = false;
            sum.innerHTML = q.lines.map(l => '<p><span>' + esc(l.label) + '</span><span>' + (l.amount_xof < 0 ? '−' + fmt(-l.amount_xof) : fmt(l.amount_xof)) + '</span></p>').join('')
                + (q.vehicle ? '<p><span>' + T.vehicle + '</span><span>' + esc(q.vehicle) + '</span></p>' : '')
                + '<p class="is-total"><span>' + T.total + '</span><span>' + fmt(q.total) + '</span></p>'
                + (q.deposit_on_site ? '<p><span>' + T.deposit + '</span><span>' + fmt(q.deposit_on_site) + '</span></p>' : '');
            label.textContent = T.pay.replace(':a', fmt(q.total));
        }).catch(() => { err.textContent = T.error; err.classList.remove('hidden'); });
    }
    form.addEventListener('change', refresh);
    form.addEventListener('input', e => { if (e.target.matches('[data-quote-input], [type=datetime-local]')) refresh(); });

    if (mode === 'transfer') {
        const rt = document.getElementById('tx-rt'), ret = document.getElementById('tx-return'), fw = document.getElementById('tx-flight-wrap'), sl = document.querySelector('label[for=tx-start]');
        const sync = () => { ret.hidden = !rt.checked; const from = form.querySelector('[name=direction]:checked').value === 'from'; fw.hidden = !from; sl.textContent = from ? sl.dataset.labelFrom : sl.dataset.labelTo; };
        form.addEventListener('change', sync); sync();
    }
    if (mode === 'chauffeur' && window.L) {
        const wrap = document.getElementById('tx-map-wrap');
        const map = L.map('tx-map').setView([5.3364, -4.0267], 12);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '&copy; OpenStreetMap' }).addTo(map);
        const f = n => form.querySelector('[name=' + n + ']');
        let a = null, b = null, line = null;
        const draw = () => { if (line) map.removeLayer(line); if (a && b) line = L.polyline([a.getLatLng(), b.getLatLng()], { color: '#EB6E00', dashArray: '6 6' }).addTo(map); };
        const set = (m, p) => { f(p + '_lat').value = m.getLatLng().lat.toFixed(6); f(p + '_lng').value = m.getLatLng().lng.toFixed(6); draw(); refresh(); };
        if (f('pickup_lat').value) { a = L.marker([+f('pickup_lat').value, +f('pickup_lng').value], { draggable: true }).addTo(map).on('dragend', () => set(a, 'pickup')); }
        if (f('dropoff_lat').value) { b = L.marker([+f('dropoff_lat').value, +f('dropoff_lng').value], { draggable: true }).addTo(map).on('dragend', () => set(b, 'dropoff')); draw(); }
        map.on('click', e => {
            if (!a) { a = L.marker(e.latlng, { draggable: true }).addTo(map).bindTooltip('A').on('dragend', () => set(a, 'pickup')); set(a, 'pickup'); }
            else if (!b) { b = L.marker(e.latlng, { draggable: true }).addTo(map).bindTooltip('B').on('dragend', () => set(b, 'dropoff')); set(b, 'dropoff'); }
        });
        document.getElementById('tx-map-reset').addEventListener('click', () => { [a, b, line].forEach(m => m && map.removeLayer(m)); a = b = line = null; ['pickup_lat', 'pickup_lng', 'dropoff_lat', 'dropoff_lng'].forEach(n => f(n).value = ''); refresh(); });
        const syncPkg = () => { const trip = (form.querySelector('[name=package]:checked') || {}).value === 'trip'; wrap.hidden = !trip; if (trip) setTimeout(() => map.invalidateSize(), 50); };
        form.addEventListener('change', syncPkg); syncPkg();
    }
    if (mode === 'line') {
        const bus = document.getElementById('tx-bus'), inputs = document.getElementById('tx-seat-inputs');
        let chosen = @json(array_map('intval', old('seats', [])));
        function loadSeats() {
            const t = form.querySelector('[name=trip_id]:checked'); if (!t) { bus.innerHTML = ''; return; }
            fetch(bus.dataset.url.replace('__T__', t.value), { headers: { Accept: 'application/json' } }).then(r => r.json()).then(s => {
                chosen = chosen.filter(n => !s.taken.includes(n));
                const per = s.per_row, half = Math.floor(per / 2);
                bus.style.gridTemplateColumns = 'repeat(' + (per + 1) + ', minmax(0, 1fr))';
                let html = '';
                for (let n = 1; n <= s.total; n++) {
                    const col = (n - 1) % per;
                    if (col === half) html += '<span class="tx-aisle"></span>';
                    const taken = s.taken.includes(n), on = chosen.includes(n);
                    html += '<button type="button" class="tx-seat' + (on ? ' is-on' : '') + '" data-seat="' + n + '"' + (taken ? ' disabled' : '') + ' aria-pressed="' + on + '" aria-label="' + T.seat.replace(':n', n) + '">' + n + '</button>';
                }
                bus.innerHTML = html; syncInputs();
            });
        }
        function syncInputs() {
            inputs.innerHTML = chosen.map(n => '<input type="hidden" name="seats[]" value="' + n + '">').join('');
            if (!chosen.length) { clearTimeout(timer); seq++; err.classList.add('hidden'); submit.disabled = true; sum.innerHTML = '<p>' + T.pickSeat + '</p>'; return; }
            refresh();
        }
        bus.addEventListener('click', e => { const b = e.target.closest('.tx-seat'); if (!b || b.disabled) return; const n = +b.dataset.seat; chosen = chosen.includes(n) ? chosen.filter(x => x !== n) : chosen.concat(n); b.classList.toggle('is-on'); b.setAttribute('aria-pressed', chosen.includes(n)); syncInputs(); });
        form.addEventListener('change', e => { if (e.target.name === 'trip_id') { chosen = []; loadSeats(); } });
        loadSeats();
    } else { quote(); }
})();
</script>
@include('partials.place-card-script')
@include('partials.homepage-footer')
</body>
</html>
