<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $profile->display_name }} — {{ __('Artiste') }} — {{ $siteBrand['site_name'] }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit($profile->tagline ?: strip_tags((string) $profile->bio), 155) }}">
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>body { font-family: 'Montserrat', sans-serif; background: #fff; color: #111111; } html { scroll-behavior: smooth; } @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }</style>
    @include('partials.offer-page-theme')
    <style>
        /* Page artiste selon la maquette « Perlifik » : blanc, vert #006B3F, orange #EB6E00, textes noirs. */
        .ap { max-width: 1280px; margin: 0 auto; padding: 16px 24px 64px; }
        html body .ap i[class*="fa-"], html body .ap .ico { background: none !important; box-shadow: none !important; border: 0 !important; width: auto; height: auto; border-radius: 0; }
        .ap-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin: 0; padding: 0; list-style: none; font-size: 14px; color: #333333; }
        .ap-crumb a { color: #333333; text-decoration: none; }
        .ap-crumb a:hover { color: #EB6E00; }
        .ap-crumb li + li::before { content: '›'; margin-right: 10px; font-size: 17px; color: #111111; }
        .ap-crumb li:last-child { font-weight: 700; color: #111111; }
        .ap-crumb .ap-home { font-size: 20px; color: #006B3F; display: inline-flex; }
        .ap-flash { margin-top: 14px; padding: 12px 16px; border-radius: 14px; background: #E6F0EA; border: 1px solid #C3DACD; color: #006B3F; font-size: 14px; }

        /* ── En-tête ── */
        .ap-hero { display: grid; grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr); gap: 0; margin: 18px 0 0; border-radius: 26px; overflow: hidden; background: linear-gradient(90deg, #fff 0 60%, #FBF4EA 100%); }
        .ap-id { padding: 22px 24px 26px 0; }
        .ap-id__top { display: flex; align-items: center; gap: 24px; }
        .ap-avatar { flex: none; width: 176px; height: 176px; border-radius: 999px; padding: 6px; background: #fff; box-shadow: 0 0 0 4px #EB6E00; }
        .ap-avatar > span, .ap-avatar > img { width: 100%; height: 100%; border-radius: 999px; display: flex; align-items: center; justify-content: center; object-fit: cover; background: #006B3F; color: #fff; font-size: 58px; font-weight: 800; }
        .ap-pill { display: inline-flex; align-items: center; gap: 10px; padding: 4px 16px 4px 4px; border-radius: 999px; border: 1.5px solid #EB6E00; background: #FFF4EA; color: #EB6E00; font-size: 13px; font-weight: 800; letter-spacing: .02em; text-transform: uppercase; }
        html body .ap .ap-pill i { width: 28px !important; height: 28px !important; border-radius: 999px !important; background: #EB6E00 !important; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; }
        .ap-name { display: flex; align-items: center; gap: 12px; margin: 10px 0 0; font-size: clamp(34px, 2.4vw + 18px, 50px); font-weight: 800; line-height: 1.05; letter-spacing: -.01em; color: #111111; }
        .ap-name .ap-ok { flex: none; width: 30px; height: 30px; border-radius: 999px; background: #006B3F; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 17px; }
        .ap-where { display: flex; align-items: center; gap: 8px; margin: 10px 0 0; font-size: 17px; font-weight: 600; color: #111111; }
        .ap-where i { color: #EB6E00; font-size: 20px; }
        .ap-tagline { margin: 12px 0 0; max-width: 34ch; font-size: 17px; line-height: 1.5; color: #333333; }
        .ap-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 22px 0 0; padding: 18px 0 0; list-style: none; border-top: 1px solid #ECE6DC; }
        .ap-stats li { padding: 0 18px; border-left: 1px solid #ECE6DC; }
        .ap-stats li:first-child { padding-left: 20px; border-left: 0; }
        .ap-stats b { display: block; font-size: 26px; font-weight: 800; line-height: 1.1; color: #006B3F; }
        .ap-stats small { display: block; margin-top: 4px; font-size: 14px; color: #333333; }
        .ap-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 14px; margin-top: 24px; }
        .ap-actions form { display: contents; }
        .ap-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; padding: 0 26px; border-radius: 999px; font-size: 15px; font-weight: 700; text-decoration: none; border: 0; cursor: pointer; white-space: nowrap; transition: background .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease; }
        .ap-btn i { font-size: 20px; }
        .ap-btn.is-main { background: #EB6E00; color: #fff; box-shadow: 0 10px 20px -12px rgba(235,110,0,.8); }
        .ap-btn.is-main:hover { background: #C95E00; color: #fff; }
        .ap-btn.is-line { background: #fff; color: #111111; border: 2px solid #006B3F; }
        .ap-btn.is-line i { color: #006B3F; }
        .ap-btn.is-line:hover { background: #E6F0EA; }
        .ap-btn.is-on { background: #E6F0EA; color: #006B3F; border: 2px solid #C3DACD; }
        .ap-btn.is-icon { width: 46px; height: 46px; padding: 0; background: #fff; color: #111111; border: 1.5px solid #DDD6CA; box-shadow: 0 6px 14px -10px rgba(0,0,0,.35); }
        .ap-btn.is-icon:hover { border-color: #EB6E00; }
        .ap-btn:focus-visible, .ap-work:focus-visible, .ap-chip:focus-visible, .ap-cart:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        .ap-feature { position: relative; display: block; min-height: 380px; color: #111111; text-decoration: none; overflow: hidden; }
        .ap-feature__img { position: absolute; inset: 0; clip-path: polygon(14% 0, 100% 0, 100% 100%, 0 100%); border-radius: 0 26px 26px 0; overflow: hidden; background: #E6F0EA; }
        .ap-feature__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .6s ease; }
        .ap-feature:hover .ap-feature__img img { transform: scale(1.03); }
        .ap-feature::before, .ap-feature::after { content: ''; position: absolute; top: 0; bottom: 0; z-index: 1; pointer-events: none; }
        .ap-feature::before { left: 0; width: 15%; background: #EB6E00; clip-path: polygon(92% 0, 100% 0, 8% 100%, 0 100%); }
        .ap-feature::after { left: 2.2%; width: 15%; background: #006B3F; clip-path: polygon(92% 0, 97% 0, 5% 100%, 0 100%); }
        .ap-feature__cap { position: absolute; z-index: 2; left: 10%; right: 22px; bottom: 22px; display: flex; align-items: center; justify-content: space-between; gap: 14px; padding: 28px 22px 16px; border-radius: 18px; background: rgba(255,255,255,.94); box-shadow: 0 16px 30px -20px rgba(0,0,0,.5); }
        .ap-feature__tag { position: absolute; top: -14px; left: 16px; padding: 4px 14px; border-radius: 999px; background: #FFF4EA; border: 1.5px solid #EB6E00; color: #EB6E00; font-size: 12.5px; font-weight: 800; text-transform: uppercase; }
        .ap-feature__cap b { display: block; font-size: 22px; font-weight: 800; line-height: 1.15; text-transform: uppercase; color: #111111; }
        .ap-feature__cap span.ap-sub { display: block; margin-top: 4px; font-size: 14px; color: #333333; }
        .ap-feature__go { flex: none; width: 42px; height: 42px; border-radius: 999px; background: #EB6E00; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .ap-feature.is-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; background: #006B3F; color: #fff; text-align: center; padding: 24px; border-radius: 0 26px 26px 0; }
        .ap-feature.is-empty::before, .ap-feature.is-empty::after { display: none; }
        .ap-feature.is-empty i { font-size: 44px; }
        .ap-feature.is-empty p { margin: 0; font-size: 22px; font-weight: 700; }

        /* ── Onglets ── */
        .ap-tabrow { position: relative; display: flex; align-items: center; justify-content: space-between; gap: 20px; margin-top: 20px; padding-bottom: 14px; border-bottom: 1px solid #ECE6DC; }
        .ap-tabrow .ox-tabs { position: static; margin: 0; padding: 0; gap: 10px; background: transparent; border: 0; box-shadow: none; border-radius: 0; }
        .ap-tabrow .ox-tabs::before { display: none; }
        .ap-tabrow .ox-tabs a { display: inline-flex; align-items: center; gap: 12px; height: 48px; padding: 0 30px; border-radius: 10px; background: #fff; border: 1px solid #ECE6DC; color: #111111; font-size: 16px; font-weight: 600; box-shadow: 0 6px 14px -12px rgba(0,0,0,.35); }
        .ap-tabrow .ox-tabs a i { font-size: 21px; color: #111111; }
        .ap-tabrow .ox-tabs a:hover { background: #FFF4EA; }
        .ap-tabrow .ox-tabs a.is-active { background: #EB6E00; border-color: #EB6E00; color: #fff; }
        .ap-tabrow .ox-tabs a.is-active i { color: #fff; }
        .ap-tabrow .ox-tabs a.is-active::after { display: none; }
        .ap-sky { flex: none; width: 400px; max-width: 36%; height: auto; opacity: .95; }

        /* ── Sections ── */
        .ap-sec { scroll-margin-top: 150px; }
        .ap-main { display: flex; flex-direction: column; gap: 44px; margin-top: 26px; }
        .ap-h2 { position: relative; display: flex; align-items: center; gap: 14px; margin: 0 0 22px; padding-bottom: 10px; font-size: clamp(26px, 1.2vw + 18px, 32px); font-weight: 800; color: #111111; }
        .ap-h2::after { content: none; position: absolute; left: 0; bottom: 0; width: 64px; height: 4px; border-radius: 4px; background: #EB6E00; }
        .ap-h2.has-ico::after { left: 54px; }
        .ap-h2 > i { flex: none; font-size: 34px; color: #EB6E00; }
        .ap-chips { display: flex; gap: 6px; margin: -8px 0 18px; padding: 4px; width: max-content; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; }
        .ap-chip { height: 36px; padding: 0 14px; border-radius: 999px; border: 0; background: transparent; color: #333333; font-size: 13px; font-weight: 700; cursor: pointer; }
        .ap-chip.is-on { background: #006B3F; color: #fff; }

        .ap-showcase { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 34px; align-items: stretch; }
        .ap-works { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; align-content: start; }
        .ap-works.is-wide { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .ap-work { position: relative; display: flex; flex-direction: column; border-radius: 14px; overflow: hidden; background: #fff; border: 1px solid #ECE6DC; color: inherit; text-decoration: none; box-shadow: 0 14px 28px -22px rgba(0,0,0,.45); transition: box-shadow .2s ease, transform .2s ease; }
        .ap-work:hover { box-shadow: 0 20px 34px -22px rgba(0,0,0,.55); transform: translateY(-2px); }
        .ap-work[hidden] { display: none; }
        .ap-work__img { position: relative; aspect-ratio: 25 / 20; background: #E6F0EA; overflow: hidden; display: flex; align-items: center; justify-content: center; color: #EB6E00; font-size: 34px; }
        .ap-work__img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .5s ease; }
        .ap-work:hover .ap-work__img img { transform: scale(1.04); }
        .ap-work__tag { position: absolute; top: 10px; left: 10px; padding: 4px 10px; border-radius: 999px; background: #fff; color: #111111; font-size: 12px; font-weight: 700; box-shadow: 0 4px 10px -6px rgba(0,0,0,.4); }
        .ap-work__tag.is-sold { background: #111111; color: #fff; }
        .ap-work__body { padding: 14px 18px 16px; display: flex; flex-direction: column; gap: 2px; flex: 1; }
        .ap-work__body b { font-size: 17px; font-weight: 800; line-height: 1.25; text-transform: uppercase; color: #111111; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ap-work__body small { font-size: 13px; color: #555555; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ap-work__price { margin-top: auto; padding-top: 10px; display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 21px; font-weight: 800; color: #006B3F; }
        .ap-work__price em { font-style: normal; font-size: 13px; font-weight: 600; color: #555555; }
        .ap-cart { flex: none; width: 36px; height: 36px; border-radius: 999px; background: #EB6E00; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 18px; }
        .ap-empty { padding: 28px; border-radius: 22px; background: #fff; border: 1px dashed #8AA99B; text-align: center; color: #555555; font-size: 14px; }

        .ap-visual { position: relative; min-height: 320px; }
        .ap-visual__mask { position: absolute; left: 0; top: 4%; width: 22%; height: auto; z-index: 0; }
        .ap-visual__img { position: absolute; inset: 0 0 0 22%; overflow: hidden; border-radius: 0 14px 14px 0; clip-path: polygon(30% 0, 100% 0, 100% 100%, 0 100%); }
        .ap-visual__img img { width: 100%; height: 100%; object-fit: cover; }
        .ap-visual::before, .ap-visual::after { content: ''; position: absolute; top: 0; bottom: 0; left: 22%; width: 31%; z-index: 1; pointer-events: none; }
        .ap-visual::before { background: #EB6E00; clip-path: polygon(94% 0, 100% 0, 6% 100%, 0 100%); }
        .ap-visual::after { left: 23.5%; background: #006B3F; clip-path: polygon(96% 0, 99% 0, 3% 100%, 0 100%); }

        .ap-about { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 34px; align-items: start; padding-top: 30px; border-top: 1px solid #ECE6DC; }
        .ap-bio p { margin: 0 0 12px; font-size: 15.5px; line-height: 1.6; color: #111111; }
        .ap-bio.is-raw p { white-space: pre-line; }
        .ap-about__img { width: 100%; aspect-ratio: 470 / 200; object-fit: cover; border-radius: 16px; box-shadow: 0 16px 30px -24px rgba(0,0,0,.6); }
        .ap-quote { position: relative; margin: 0; padding: 28px 28px 26px; border-radius: 20px; background: #006B3F; color: #fff; }
        .ap-quote p { margin: 0; font-size: 19px; line-height: 1.5; white-space: pre-line; }
        .ap-quote footer { margin-top: 14px; font-size: 13px; font-weight: 700; color: #C3DACD; }

        .ap-creations { position: relative; display: flex; align-items: center; gap: 22px; padding: 18px 220px 18px 18px; border-radius: 16px; background: #EEF1E8; overflow: hidden; }
        .ap-creations__zig { flex: none; align-self: stretch; width: 40px; object-fit: cover; opacity: .9; }
        .ap-creations h3 { margin: 0 0 14px; font-size: 24px; font-weight: 800; color: #111111; }
        .ap-creations ul { margin: 0; padding: 0; list-style: none; display: flex; flex-wrap: wrap; gap: 12px 30px; }
        .ap-creations li { display: flex; align-items: center; gap: 10px; font-size: 14.5px; color: #111111; }
        html body .ap .ap-creations li i { width: 22px !important; height: 22px !important; border-radius: 999px !important; background: #006B3F !important; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; }
        .ap-creations__hut { position: absolute; right: 18px; bottom: 0; width: 200px; height: auto; opacity: .95; }

        .ap-path { display: grid; grid-template-columns: minmax(0, 1.3fr) minmax(0, 1fr); gap: 20px; }
        .ap-box { padding: 22px 24px; border-radius: 20px; background: #fff; border: 1px solid #ECE6DC; }
        .ap-box h3 { margin: 0 0 16px; font-size: 16px; font-weight: 800; color: #111111; }
        .ap-tl, .ap-list { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 10px; }
        .ap-tl li { display: grid; grid-template-columns: 56px minmax(0, 1fr); gap: 14px; align-items: start; }
        .ap-tl time { padding: 3px 0; border-radius: 999px; background: #EB6E00; color: #fff; text-align: center; font-size: 12.5px; font-weight: 800; }
        .ap-tl time.is-n { background: #FFF4EA; color: #B85600; }
        .ap-tl span, .ap-list li { font-size: 14.5px; line-height: 1.5; color: #333333; }
        .ap-list li { display: flex; gap: 10px; }
        .ap-list li i { color: #006B3F; }

        /* ── Sur mesure ── */
        .ap-commission { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(0, 1fr); gap: 26px; scroll-margin-top: 150px; }
        .ap-commission__txt { position: relative; padding: 26px 32px 28px; border-radius: 22px; background: #1D6B45; color: #fff; overflow: hidden; }
        .ap-commission__head { display: flex; align-items: flex-start; gap: 18px; }
        .ap-commission__head > i { flex: none; font-size: 46px; color: #F4A24C; }
        .ap-commission__txt h2 { margin: 0; font-size: clamp(24px, 1vw + 18px, 30px); font-weight: 800; color: #fff; }
        .ap-commission__txt p { margin: 8px 0 0; font-size: 15px; line-height: 1.5; color: #F1F7F3; max-width: 52ch; }
        .ap-steps { margin: 22px 0 0; padding: 0; list-style: none; display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .ap-steps li { display: flex; align-items: center; gap: 12px; padding: 12px 14px; border-radius: 12px; background: #fff; color: #111111; font-size: 14.5px; line-height: 1.35; }
        .ap-steps li i { flex: none; font-size: 32px; color: #111111; }
        .ap-commission__side { padding: 26px 32px; border-radius: 22px; background: #FBF4EA; border: 1px solid #F1E4D2; display: flex; flex-direction: column; justify-content: center; gap: 10px; box-shadow: 0 16px 30px -26px rgba(0,0,0,.5); }
        .ap-commission__side h2 { margin: 0 0 6px; font-size: 26px; font-weight: 800; color: #111111; }
        .ap-commission__side .ap-from { margin: 0; font-size: 15px; color: #333333; }
        .ap-commission__side .ap-from b { font-size: 20px; color: #006B3F; }
        .ap-commission__side ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 8px; }
        .ap-commission__side li { display: flex; align-items: center; gap: 10px; font-size: 15px; color: #111111; }
        .ap-commission__side li i { color: #006B3F; font-size: 20px; }
        .ap-commission__side .ap-btn { width: auto; align-self: stretch; height: 52px; margin-top: 8px; font-size: 17px; }

        @media (max-width: 1023px) {
            .ap-hero { grid-template-columns: 1fr; background: #fff; }
            .ap-id { padding-right: 0; }
            .ap-feature { min-height: 0; aspect-ratio: 16 / 10; }
            .ap-feature__img { clip-path: none; border-radius: 22px; }
            .ap-feature::before, .ap-feature::after { display: none; }
            .ap-feature__cap { left: 16px; }
            .ap-sky { display: none; }
            .ap-showcase, .ap-about, .ap-path, .ap-commission { grid-template-columns: 1fr; }
            .ap-visual { display: none; }
            .ap-works.is-wide { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ap-creations { padding-right: 18px; }
            .ap-creations__hut { display: none; }
        }
        @media (max-width: 767px) {
            .ap { padding: 12px 16px 120px; }
            .ap-id__top { flex-direction: column; align-items: flex-start; gap: 16px; }
            .ap-avatar { width: 112px; height: 112px; padding: 4px; }
            .ap-avatar > span { font-size: 40px; }
            .ap-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 14px; }
            .ap-stats li { padding-left: 14px; }
            .ap-stats li:nth-child(odd) { padding-left: 0; border-left: 0; }
            .ap-actions .ap-btn { flex: 1 1 auto; }
            .ap-actions .ap-btn.is-icon { flex: none; }
            .ap-feature { aspect-ratio: 4 / 5; }
            .ap-tabrow .ox-tabs a { padding: 0 18px; height: 44px; font-size: 15px; }
            .ap-works, .ap-works.is-wide { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
            .ap-work__body { padding: 10px 12px 12px; }
            .ap-work__body b { font-size: 14.5px; }
            .ap-work__price { font-size: 16px; }
            .ap-cart { width: 32px; height: 32px; font-size: 16px; }
            .ap-creations { flex-direction: column; align-items: flex-start; padding: 18px; }
            .ap-creations__zig { display: none; }
            .ap-commission__txt, .ap-commission__side { padding: 22px; }
            .ap-steps { grid-template-columns: 1fr; }
        }
        .ox-bar a { white-space: nowrap; }
        @media (prefers-reduced-motion: reduce) { .ap-feature__img img, .ap-work__img img, .ap-work { transition: none; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
</head>
<body class="dx text-[#0E3B2A]">
    @include('partials.page-background')
    @include('partials.public-top-nav')
@php
    $fmt = fn (int $x) => number_format($x, 0, ',', ' ').' FCFA';
    $expos = \App\Models\ArtistProfile::lines($profile->exhibitions);
    $edu = \App\Models\ArtistProfile::lines($profile->education);
    $available = $works->where('status', \App\Models\Artwork::STATUS_PUBLISHED);
    $sold = $works->where('status', \App\Models\Artwork::STATUS_SOLD);
    $featured = $available->first() ?? $works->first();
    $initials = collect(preg_split('/\s+/u', trim((string) $profile->display_name)))
        ->reject(fn ($w) => in_array(mb_strtolower($w), ['atelier', 'studio', 'galerie', 'de', 'du', 'la', 'le', 'les'], true))
        ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: mb_strtoupper(mb_substr((string) $profile->display_name, 0, 1));
    $exposTl = collect($expos)->map(fn ($e) => preg_match('/^\s*(\d{4})\s*[—–\-:]\s*(.+)$/u', $e, $m) ? [$m[1], $m[2]] : [null, $e]);
    $shareUrl = url()->current();
    $provider = $profile->provider;
    $reviewsCount = (int) ($provider?->rating_count ?? 0);
    $ordersCount = \App\Models\ArtworkOrder::where('provider_id', $profile->provider_id)
        ->whereIn('status', [\App\Models\ArtworkOrder::STATUS_PAID, \App\Models\ArtworkOrder::STATUS_RESERVED, \App\Models\ArtworkOrder::STATUS_SHIPPED, \App\Models\ArtworkOrder::STATUS_DELIVERED])->count();

    // Biographie : les lignes « * … » deviennent la liste « Les créations de … » (libellé avant « : »),
    // le reste forme les paragraphes « À propos ».
    $bioLines = collect(preg_split('/\R/u', trim((string) $profile->bio)))->map(fn ($l) => trim($l))->filter(fn ($l) => $l !== '');
    $isBullet = fn ($l) => (bool) preg_match('/^[\*\-•·]\s+/u', $l);
    $creations = $bioLines->filter($isBullet)->map(function ($l) {
        $t = trim(preg_replace('/^[\*\-•·]\s+/u', '', $l));
        $label = trim(\Illuminate\Support\Str::before($t, ':'));
        return \Illuminate\Support\Str::limit($label !== '' ? $label : $t, 60);
    })->values();
    $bioParas = $bioLines->reject($isBullet)
        ->when($creations->isNotEmpty(), fn ($c) => $c->reject(fn ($l) => str_ends_with($l, ':') || (mb_strlen($l) <= 30 && ! preg_match('/[.!?]$/u', $l))))
        ->values();

    // Photos réelles des œuvres pour les visuels d'ambiance (aucune image inventée).
    $used = collect($works->map(fn ($w) => $w->images[0] ?? null))->filter();
    $pool = $works->flatMap(fn ($w) => array_slice((array) $w->images, 1))->filter()->reject(fn ($u) => $used->contains($u))->values();
    $visualImg = $pool->get(0);
    $aboutImg = $profile->studio_photo ?: $pool->get(1);
    $showVisual = $works->count() > 0 && $works->count() <= 4 && $visualImg;
@endphp
<main class="ap">
    <ol class="ap-crumb" aria-label="{{ __('Fil d\'Ariane') }}">
        <li><a href="{{ url('/') }}" class="ap-home" aria-label="{{ __('Accueil') }}"><i class="fas fa-house" aria-hidden="true"></i></a></li>
        <li><a href="{{ route('art.index') }}">{{ __('Art & Créations') }}</a></li>
        <li>{{ $profile->display_name }}</li>
    </ol>
    @if(session('success'))<p class="ap-flash" role="status">{{ session('success') }}</p>@endif

    {{-- ══ EN-TÊTE ══ --}}
    <header class="ap-hero">
        <div class="ap-id">
            <div class="ap-id__top">
                <div class="ap-avatar">@if($profile->photo)<img src="{{ $profile->photo }}" alt="{{ $profile->display_name }}">@else<span aria-hidden="true">{{ $initials }}</span>@endif</div>
                <div class="min-w-0">
                    <span class="ap-pill"><x-icon name="palette" />{{ __('Artiste') }}</span>
                    <h1 class="ap-name">{{ $profile->display_name }}@if($provider?->is_verified)<span class="ap-ok" title="{{ __('Prestataire vérifié') }}"><i class="fas fa-check" aria-hidden="true"></i></span>@endif</h1>
                    @if($profile->city)<p class="ap-where"><x-icon name="map-point" />{{ $profile->city }}, {{ __('Côte d\'Ivoire') }}</p>@endif
                    @if($profile->tagline)<p class="ap-tagline">{{ $profile->tagline }}</p>@endif
                </div>
            </div>
            <ul class="ap-stats">
                <li><b>{{ $available->count() }}</b><small>{{ trans_choice('Œuvre en ligne|Œuvres en ligne', $available->count()) }}</small></li>
                <li><b>{{ $reviewsCount }}</b><small>{{ trans_choice('Évaluation|Évaluations', $reviewsCount) }}</small></li>
                <li><b>{{ $followers }}</b><small>{{ __('Abonné(s)') }}</small></li>
                <li><b>{{ $ordersCount }}</b><small>{{ __('Commande(s)') }}</small></li>
            </ul>
            <div class="ap-actions">
                @auth
                    <form method="POST" action="{{ route('artist.follow', $profile->slug) }}">@csrf
                        <button class="ap-btn {{ $following ? 'is-on' : 'is-main' }}"><i class="fas {{ $following ? 'fa-check-circle' : 'fa-user-plus' }}" aria-hidden="true"></i>{{ $following ? __('Abonné') : __('Suivre l\'artiste') }}</button>
                    </form>
                @else
                    <a href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}" class="ap-btn is-main"><i class="fas fa-user-plus" aria-hidden="true"></i>{{ __('Suivre l\'artiste') }}</a>
                @endauth
                @if($profile->accepts_commissions)
                    <a href="{{ route('artist.commission', $profile->slug) }}" class="ap-btn is-line"><i class="fas fa-box-open" aria-hidden="true"></i>{{ __('Commande sur mesure') }}</a>
                @endif
                <button type="button" class="ap-btn is-icon" data-ap-share title="{{ __('Partager') }}" aria-label="{{ __('Partager') }}"><x-icon name="share" /></button>
            </div>
        </div>

        @if($featured)
            <a href="{{ route('art.show', $featured->slug) }}" class="ap-feature">
                <span class="ap-feature__img">@if($featured->images[0] ?? null)<img src="{{ $featured->images[0] }}" alt="{{ $featured->title }}" decoding="async">@endif</span>
                <span class="ap-feature__cap">
                    <span class="ap-feature__tag">{{ __('Œuvre à la une') }}</span>
                    <span class="min-w-0">
                        <b>{{ $featured->title }}</b>
                        <span class="ap-sub">{{ collect([$featured->medium, $featured->status === \App\Models\Artwork::STATUS_SOLD ? __('Vendue') : $fmt((int) $featured->price_xof)])->filter()->implode(' – ') }}</span>
                    </span>
                    <span class="ap-feature__go" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                </span>
            </a>
        @else
            <div class="ap-feature is-empty"><x-icon name="palette" /><p>{{ __('Nouvelles œuvres bientôt') }}</p></div>
        @endif
    </header>

    <div class="ap-tabrow">
        <nav class="ox-tabs" data-ox-tabs aria-label="{{ __('Sections de la page') }}">
            <a href="#oeuvres"><i class="fas fa-images" aria-hidden="true"></i>{{ __('Œuvres') }}</a>
            @if($profile->bio || $profile->statement)<a href="#a-propos"><i class="fas fa-user" aria-hidden="true"></i>{{ __('À propos') }}</a>@endif
            @if($expos || $edu)<a href="#parcours"><i class="fas fa-shapes" aria-hidden="true"></i>{{ __('Parcours') }}</a>@endif
            @if($profile->accepts_commissions)<a href="#sur-mesure"><i class="fas fa-gear" aria-hidden="true"></i>{{ __('Sur mesure') }}</a>@endif
        </nav>
        <img src="{{ asset('images/artist/skyline.png') }}" alt="" class="ap-sky" aria-hidden="true">
    </div>

    <div class="ap-main">
        {{-- ══ ŒUVRES ══ --}}
        <section class="ox-sec ap-sec" id="oeuvres">
            <h2 class="ap-h2 has-ico"><i class="fas fa-shapes" aria-hidden="true"></i>{{ __('Œuvres de :a', ['a' => $profile->display_name]) }}</h2>
            @if($available->isNotEmpty() && $sold->isNotEmpty())
                <div class="ap-chips" role="group" aria-label="{{ __('Filtrer les œuvres') }}">
                    <button type="button" class="ap-chip is-on" data-ap-filter="all" aria-pressed="true">{{ __('Toutes') }} ({{ $works->count() }})</button>
                    <button type="button" class="ap-chip" data-ap-filter="available" aria-pressed="false">{{ __('Disponibles') }} ({{ $available->count() }})</button>
                    <button type="button" class="ap-chip" data-ap-filter="sold" aria-pressed="false">{{ __('Vendues') }} ({{ $sold->count() }})</button>
                </div>
            @endif
            @if($works->isEmpty())
                <p class="ap-empty">{{ __('Aucune œuvre publiée pour le moment.') }}</p>
            @else
                <div class="{{ $showVisual ? 'ap-showcase' : '' }}">
                    <div class="ap-works {{ $showVisual ? '' : 'is-wide' }}">
                        @foreach($works as $w)
                            @php $isSold = $w->status === \App\Models\Artwork::STATUS_SOLD; @endphp
                            <a href="{{ route('art.show', $w->slug) }}" class="ap-work" data-ap-status="{{ $isSold ? 'sold' : 'available' }}">
                                <span class="ap-work__img">
                                    @if($w->images[0] ?? null)<img src="{{ $w->images[0] }}" alt="{{ $w->title }}" loading="lazy" decoding="async">@else<x-icon name="palette" />@endif
                                    @if($isSold)<span class="ap-work__tag is-sold">{{ __('Vendue') }}</span>@elseif($w->created_at && $w->created_at->gt(now()->subDays(30)))<span class="ap-work__tag">{{ __('Nouveauté') }}</span>@endif
                                </span>
                                <span class="ap-work__body">
                                    <b>{{ $w->title }}</b>
                                    <small>{{ collect([$w->medium, $w->year_created ? __('Édition :y', ['y' => $w->year_created]) : null])->filter()->implode(' – ') ?: __('Œuvre originale') }}</small>
                                    <span class="ap-work__price">
                                        @if($isSold)<em>{{ __('Collection privée') }}</em>@else{{ $fmt((int) $w->price_xof) }}@endif
                                        <span class="ap-cart" aria-hidden="true"><i class="fas fa-bag-shopping"></i></span>
                                    </span>
                                </span>
                            </a>
                        @endforeach
                    </div>
                    @if($showVisual)
                        <div class="ap-visual" aria-hidden="true">
                            <img src="{{ asset('images/artist/masque.png') }}" alt="" class="ap-visual__mask">
                            <span class="ap-visual__img"><img src="{{ $visualImg }}" alt="" loading="lazy" decoding="async"></span>
                        </div>
                    @endif
                </div>
            @endif
        </section>

        {{-- ══ À PROPOS ══ --}}
        @if($profile->bio || $profile->statement)
            <section class="ox-sec ap-sec" id="a-propos">
                <div class="ap-about">
                    <div>
                        <h2 class="ap-h2 has-ico"><i class="fas fa-user" aria-hidden="true"></i>{{ __('À propos de l\'artiste') }}</h2>
                        @if($bioParas->isNotEmpty())
                            <div class="ap-bio">@foreach($bioParas as $para)<p>{{ $para }}</p>@endforeach</div>
                        @endif
                    </div>
                    @if($profile->statement)
                        <blockquote class="ap-quote">
                            <p>{{ $profile->statement }}</p>
                            <footer>— {{ $profile->display_name }}, {{ __('Démarche') }}</footer>
                        </blockquote>
                    @elseif($aboutImg)
                        <img src="{{ $aboutImg }}" alt="{{ $profile->studio_photo ? __('Atelier de :a', ['a' => $profile->display_name]) : '' }}" class="ap-about__img" loading="lazy" decoding="async">
                    @endif
                </div>
            </section>
        @endif

        @if($creations->isNotEmpty())
            <section class="ap-creations" aria-labelledby="ap-creations-title">
                <img src="{{ asset('images/artist/frise.png') }}" alt="" class="ap-creations__zig" aria-hidden="true">
                <div>
                    <h3 id="ap-creations-title">{{ __('Les créations de :a', ['a' => $profile->display_name]) }}</h3>
                    <ul>@foreach($creations as $c)<li><i class="fas fa-check" aria-hidden="true"></i>{{ $c }}</li>@endforeach</ul>
                </div>
                <img src="{{ asset('images/artist/paillote.png') }}" alt="" class="ap-creations__hut" aria-hidden="true">
            </section>
        @endif

        {{-- ══ PARCOURS ══ --}}
        @if($expos || $edu)
            <section class="ox-sec ap-sec" id="parcours">
                <h2 class="ap-h2 has-ico"><i class="fas fa-shapes" aria-hidden="true"></i>{{ __('Expositions & formation') }}</h2>
                <div class="ap-path">
                    @if($expos)
                        <div class="ap-box">
                            <h3>{{ __('Expositions') }}</h3>
                            <ol class="ap-tl">
                                @foreach($exposTl as [$year, $label])
                                    <li><time class="{{ $year ? '' : 'is-n' }}">{{ $year ?? '•' }}</time><span>{{ $label }}</span></li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                    @if($edu)
                        <div class="ap-box">
                            <h3>{{ __('Formation') }}</h3>
                            <ul class="ap-list">@foreach($edu as $e)<li><x-icon name="verified-check" />{{ $e }}</li>@endforeach</ul>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        {{-- ══ SUR MESURE ══ --}}
        @if($profile->accepts_commissions)
            <section class="ap-commission ox-sec" id="sur-mesure">
                <div class="ap-commission__txt">
                    <div class="ap-commission__head">
                        <i class="fas fa-gem" aria-hidden="true"></i>
                        <div>
                            <h2>{{ __('Une œuvre pensée pour vous') }}</h2>
                            <p>{{ __('Décrivez votre projet : format, couleurs, lieu d\'accrochage. :a vous répond avec une proposition et un devis.', ['a' => $profile->display_name]) }}</p>
                        </div>
                    </div>
                    <ol class="ap-steps">
                        <li><i class="fas fa-pen" aria-hidden="true"></i>{{ __('Vous décrivez votre idée') }}</li>
                        <li><i class="fas fa-gear" aria-hidden="true"></i>{{ __('L\'artiste propose un devis') }}</li>
                        <li><i class="fas fa-box-open" aria-hidden="true"></i>{{ __('Acompte, création, livraison') }}</li>
                    </ol>
                </div>
                <div class="ap-commission__side" id="reserver">
                    <h2>{{ __('Commandez sur mesure') }}</h2>
                    <p class="ap-from">@if($profile->commission_from_xof){{ __('À partir de') }} <b>{{ $fmt($profile->commission_from_xof) }}</b>@else<b>{{ __('Sur devis') }}</b>@endif</p>
                    <ul>
                        @if($profile->commission_deposit_percent)<li><x-icon name="check-circle" />{{ __('Acompte de :p %', ['p' => $profile->commission_deposit_percent]) }}</li>@endif
                        @if($profile->returns_accepted)<li><x-icon name="check-circle" />{{ __('Retours acceptés') }}</li>@endif
                        @if($profile->abidjan_delivery_xof !== null)<li><x-icon name="check-circle" />{{ __('Livraison à Abidjan') }}</li>@endif
                    </ul>
                    <a href="{{ route('artist.commission', $profile->slug) }}" class="ap-btn is-main"><i class="fas fa-bag-shopping" aria-hidden="true"></i>{{ __('Demander un devis') }}</a>
                </div>
            </section>
        @endif
    </div>
</main>

{{-- Barre mobile --}}
<div class="ox-bar" data-ox-bar>
    <span><small>{{ __('Artiste') }}</small><b>{{ \Illuminate\Support\Str::limit($profile->display_name, 22) }}</b></span>
    @if($profile->accepts_commissions)
        <a href="{{ route('artist.commission', $profile->slug) }}"><x-icon name="palette" />{{ __('Sur mesure') }}</a>
    @else
        <a href="#oeuvres"><x-icon name="gallery" />{{ __('Œuvres') }}</a>
    @endif
</div>

@include('partials.homepage-footer')
<script>
(function () {
    // Filtre Toutes / Disponibles / Vendues
    const chips = document.querySelectorAll('[data-ap-filter]');
    chips.forEach(chip => chip.addEventListener('click', () => {
        const f = chip.dataset.apFilter;
        chips.forEach(c => { const on = c === chip; c.classList.toggle('is-on', on); c.setAttribute('aria-pressed', on ? 'true' : 'false'); });
        document.querySelectorAll('[data-ap-status]').forEach(w => { w.hidden = f !== 'all' && w.dataset.apStatus !== f; });
    }));
    // Partage natif, sinon copie du lien
    const share = document.querySelector('[data-ap-share]');
    share?.addEventListener('click', async () => {
        const data = { title: @js($profile->display_name), url: @js($shareUrl) };
        try {
            if (navigator.share) { await navigator.share(data); return; }
            await navigator.clipboard.writeText(data.url);
            share.title = @js(__('Lien copié'));
            share.classList.add('is-on');
            setTimeout(() => share.classList.remove('is-on'), 1600);
        } catch (e) {}
    });
})();
</script>
</body>
</html>
