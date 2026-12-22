<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $activity->name }}@if($place) — {{ $place->name }}@endif — {{ $siteBrand['site_name'] }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $activity->description), 155) }}">
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Montserrat', sans-serif; background: #E6F0EA; color: #111111; }
        .font-serif { font-family: 'Montserrat', serif; }
    </style>
    @include('partials.detail-theme')
    @include('partials.booking-page-theme')
    @include('partials.offer-page-theme')
    <style>
        .lx-date { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 4px; scrollbar-width: thin; }
        .lx-date button { flex: none; width: 58px; padding: 8px 0; border-radius: 14px; border: 1.5px solid #C3DACD; background: #fff; text-align: center; line-height: 1.1; cursor: pointer; }
        .lx-date button small { display: block; font-size: 10.5px; font-weight: 700; text-transform: uppercase; color: #557466; }
        .lx-date button b { display: block; font-size: 17px; color: #111111; }
        .lx-date button.is-active { border-color: #EB6E00; background: #EB6E00; } .lx-date button.is-active * { color: #fff; }
        .lx-date button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
        .lx-slots { display: grid; grid-template-columns: repeat(auto-fill, minmax(86px, 1fr)); gap: 6px; }
        .lx-slot { position: relative; display: flex; flex-direction: column; align-items: center; gap: 1px; padding: 8px 4px; border-radius: 12px; border: 1.5px solid #C3DACD; background: #fff; cursor: pointer; }
        .lx-slot strong { font-size: 14px; font-weight: 800; color: #111111; } .lx-slot small { font-size: 10.5px; font-weight: 600; color: #006B3F; }
        .lx-slot em { position: absolute; top: -7px; right: -4px; padding: 0 5px; border-radius: 999px; font-size: 9.5px; font-style: normal; font-weight: 800; background: #EB6E00; color: #111111; }
        .lx-slot em.is-up { background: #E6F0EA; color: #333333; }
        .lx-slot.is-full { background: #E6F0EA; border-style: dashed; } .lx-slot.is-full strong { color: #8AA99B; text-decoration: line-through; } .lx-slot.is-full small { color: #a3341f; }
        .lx-slot.is-past { opacity: .45; cursor: not-allowed; }
        .lx-slot.is-active { border-color: #EB6E00; background: #EB6E00; } .lx-slot.is-active * { color: #fff !important; }
        .lx-slot:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
        .lx-cond { display: flex; flex-wrap: wrap; gap: 6px; }
        .lx-pk { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 12px; }
        .lx-pk a, .lx-pass { display: flex; flex-direction: column; gap: 6px; padding: 16px; border-radius: 20px; background: #fff; border: 1px solid #C3DACD; color: inherit; }
        .lx-pk a:hover { border-color: #EB6E00; }
        .lx-pk__icon { width: 40px; height: 40px; border-radius: 12px; background: #E6F0EA; color: #EB6E00; display: inline-flex; align-items: center; justify-content: center; }
        .lx-wait { margin-top: 10px; padding: 12px 14px; border-radius: 16px; background: #E6F0EA; border: 1px solid rgba(235,110,0,.6); font-size: 13px; color: #B85600; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
    @include('partials.activity-detail-theme')
    <style>
        /* ═══ Fiche activité — maquette « Séance de relaxation & spa » ═══ */
        body.dx { background: #FFFFFF; }
        .sx { font-family: 'Montserrat', sans-serif; color: #111111; }
        .sx * { box-sizing: border-box; }
        html body .sx i[class*="fa-"], html body .sx i.ico { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; }
        .sx-hero { position: relative; overflow: hidden; min-height: 330px; background: #0A4A2A; color: #fff; }
        .sx-hero__photo { position: absolute; top: 0; right: 0; bottom: 0; left: 40%; background-size: cover; background-position: center; }
        .sx-hero__photo::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #0A4A2A 0%, rgba(10,74,42,.75) 16%, rgba(10,74,42,0) 45%); }
        .sx-hero__motif { position: absolute; left: 0; top: 0; bottom: 0; width: 34px; background: url('{{ asset('images/activity-motif.jpg') }}') repeat-y left top / 34px auto; }
        .sx-hero__in { position: relative; z-index: 1; max-width: 1280px; margin: 0 auto; padding: 18px 32px 84px 56px; }
        .sx-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; margin: 0; padding: 0; list-style: none; font-size: 14px; font-weight: 500; color: #fff; }
        .sx-crumb a { color: #fff !important; } .sx-crumb a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .sx-crumb li + li::before { content: '›'; margin-right: 10px; font-size: 17px; opacity: .85; }
        .sx-title { max-width: 620px; margin: 18px 0 0; font-size: clamp(32px, 2.4vw + 16px, 50px); font-weight: 900; line-height: 1.05; letter-spacing: -.015em; color: #fff !important; }
        .sx-title em { display: block; font-style: normal; color: #EB6E00 !important; }
        .sx-lead { max-width: 470px; margin: 14px 0 0; font-size: 16px; line-height: 1.5; color: rgba(255,255,255,.92); }
        .sx-where { display: flex; align-items: center; gap: 10px; margin: 16px 0 0; font-size: 17px; font-weight: 700; color: #fff; }
        .sx-where a { color: #fff !important; } .sx-where a:hover { text-decoration: underline; }
        .sx-acts { position: absolute; z-index: 2; top: 16px; right: max(24px, calc(50% - 616px)); display: flex; gap: 10px; }
        .sx .sx-round { display: inline-flex; align-items: center; justify-content: center; width: 44px; height: 44px; border: 0; border-radius: 50%; background: #fff; color: #111111 !important; font-size: 17px; cursor: pointer; box-shadow: 0 8px 20px -10px rgba(0,0,0,.5); }
        .sx .sx-round.is-on, .sx .sx-round:hover { color: #EB6E00 !important; }

        .sx-wrap { max-width: 1280px; margin: 0 auto; padding: 0 24px 56px; }
        .sx-facts { position: relative; z-index: 3; display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); margin: -48px 0 0; padding: 14px 8px; list-style: none; border-radius: 18px; background: #fff; box-shadow: 0 18px 40px -24px rgba(17,17,17,.45); border: 1px solid #F1E6D8; }
        .sx-facts li { display: flex; align-items: center; gap: 12px; padding: 4px 14px; font-size: 13.5px; color: #333333; line-height: 1.25; }
        .sx-facts li + li { border-left: 1px solid #EEE4D6; }
        .sx-facts b { display: block; font-size: 15px; font-weight: 800; color: #111111; }
        .sx-facts__ico { flex: none; width: 48px; height: 48px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; color: #fff; background: #EB6E00; }
        .sx-facts .is-green .sx-facts__ico { background: #006B3F; }

        .sx-tabs { display: flex; gap: 6px; margin: 22px 0 0; padding: 8px; overflow-x: auto; scrollbar-width: none; border-radius: 16px; background: #fff; border: 1px solid #EEF0EE; box-shadow: 0 12px 28px -22px rgba(17,17,17,.4); }
        .sx-tabs::-webkit-scrollbar { display: none; }
        .sx-tabs button { flex: 1 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 46px; padding: 0 20px; border: 0; border-radius: 12px; background: transparent; color: #111111; font: inherit; font-size: 15px; font-weight: 700; white-space: nowrap; cursor: pointer; }
        .sx-tabs button i { color: #006B3F; font-size: 17px; }
        .sx-tabs button:hover { background: #F4F8F5; }
        .sx-tabs button.is-active { background: #EB6E00; color: #fff; }
        .sx-tabs button.is-active i { color: #fff; }
        .sx-tabs button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        .sx-grid { display: grid; grid-template-columns: minmax(0, 1fr) 300px; gap: 28px; align-items: start; margin-top: 28px; }
        .sx-sec[hidden] { display: none !important; }
        .sx-main > .sx-sec + .sx-sec { margin-top: 30px; }
        .sx-h2 { margin: 0 0 12px; font-size: 26px; font-weight: 800; color: #111111; }
        .sx-h2 small { font-size: 14px; font-weight: 600; color: #333333; }
        .sx-text { margin: 0; font-size: 15.5px; line-height: 1.6; color: #333333; max-width: 640px; }
        .sx-tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 12px; margin: 18px 0 0; padding: 0; list-style: none; }
        .sx-tiles li { display: flex; flex-direction: column; align-items: center; text-align: center; gap: 6px; padding: 16px 10px; border-radius: 14px; background: #FFF8EF; border: 1px solid #F6E3C9; font-size: 14px; }
        .sx-tiles li.is-green { background: #F1F7F3; border-color: #D4E7DB; }
        html body .sx .sx-tiles li i.sx-tiles__ico { font-size: 30px !important; color: #EB6E00 !important; }
        html body .sx .sx-tiles li.is-green i.sx-tiles__ico { color: #006B3F !important; }
        html body .sx .sx-where .ico { color: #EB6E00 !important; font-size: 22px !important; }
        html body .sx .sx-book__head i { font-size: 24px !important; color: #fff !important; }
        .sx-tiles b { font-weight: 800; color: #111111; line-height: 1.25; }
        .sx-tiles span { font-size: 13px; font-weight: 700; color: #006B3F; }

        .sx-box { padding: 16px 18px; border-radius: 16px; background: #FFF8EF; border: 1px solid #F3E4CF; }
        .sx-box h3 { display: flex; align-items: center; gap: 10px; margin: 0 0 10px; font-size: 17px; font-weight: 800; color: #111111; }
        .sx-box h3 i { color: #006B3F; font-size: 19px; }
        .sx-cond { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; }
        .sx-checks { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 7px; font-size: 13.5px; color: #333333; }
        .sx-checks li { display: flex; align-items: flex-start; gap: 9px; line-height: 1.35; }
        .sx-ok { flex: none; width: 18px; height: 18px; margin-top: 1px; border-radius: 50%; background: #1E9E55; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 9px; }

        .sx-packs { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .sx-pack { display: flex; flex-direction: column; overflow: hidden; border-radius: 14px; background: #fff; border: 1px solid #ECECEC; box-shadow: 0 12px 26px -22px rgba(17,17,17,.45); }
        .sx-pack__img { width: 100%; aspect-ratio: 16 / 7.5; object-fit: cover; display: block; background: #F1F7F3; }
        .sx-pack__img.is-ph { display: flex; align-items: center; justify-content: center; color: #EB6E00; font-size: 34px; background: #FFF3E5; }
        .sx-pack__body { display: flex; flex-direction: column; flex: 1; padding: 14px 14px 16px; }
        .sx-pack h3 { margin: 0; font-size: 17px; font-weight: 800; color: #111111; }
        .sx-pack__desc { margin: 4px 0 0; font-size: 13px; line-height: 1.4; color: #333333; }
        .sx-pack__price { margin: 10px 0 0; font-size: 22px; font-weight: 900; color: #006B3F; }
        .sx-pack__price small { font-size: 13px; font-weight: 600; color: #333333; }
        .sx-pack__tag { align-self: flex-start; margin: 6px 0 0; padding: 3px 10px; border-radius: 999px; background: #E3F3E8; color: #006B3F; font-size: 12px; font-weight: 700; }
        .sx-pack__btn { display: flex; align-items: center; justify-content: center; gap: 8px; height: 40px; margin-top: auto; padding: 0 12px; border: 1.5px solid #EB6E00; border-radius: 10px; color: #EB6E00 !important; font-size: 14px; font-weight: 800; }
        .sx-pack__desc + .sx-pack__price { margin-bottom: 12px; }
        .sx-pack__tag { margin-bottom: 12px; }
        .sx-pack__btn:hover { background: #EB6E00; color: #fff !important; }

        .sx-pass { display: grid; grid-template-columns: 120px minmax(0, 1fr) 240px; gap: 18px; align-items: center; overflow: hidden; border-radius: 16px; background: #FFF6E9; border: 1px solid #F3E1C7; }
        .sx-pass + .sx-pass { margin-top: 14px; }
        .sx-pass__ico { align-self: stretch; display: flex; align-items: center; justify-content: center; min-height: 120px; background: #F7E3C4; color: #B85600; font-size: 42px; }
        .sx-pass__main { padding: 14px 0; }
        .sx-pass h3 { margin: 0; font-size: 20px; font-weight: 900; color: #111111; }
        .sx-pass__main > p { margin: 4px 0 0; font-size: 13px; color: #333333; }
        .sx-pass__main .sx-pass__price { display: inline-flex; margin-top: 10px; padding: 7px 16px; border-radius: 10px; background: #EB6E00; color: #fff; font-size: 19px; font-weight: 900; }
        .sx-pass__buy { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 10px; }
        .sx-pass__buy button { height: 34px; padding: 0 14px; border-radius: 999px; border: 1.5px solid #C3DACD; background: #fff; font-size: 12.5px; font-weight: 700; color: #111111; cursor: pointer; }
        .sx-pass__buy button.is-main { background: #006B3F; border-color: #006B3F; color: #fff; }
        .sx-pass__login { display: inline-block; margin-top: 10px; font-size: 13px; font-weight: 700; color: #B85600 !important; }
        .sx-pass__list { padding: 14px 18px 14px 0; }

        .sx-gal { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 10px; }
        .sx-gal button { padding: 0; border: 0; border-radius: 10px; overflow: hidden; cursor: zoom-in; aspect-ratio: 4 / 3; }
        .sx-gal img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .sx-access p { display: flex; gap: 10px; margin: 0 0 10px; font-size: 14px; color: #333333; }
        .sx-access p i { color: #EB6E00; margin-top: 3px; }
        .sx-access b { color: #111111; }
        .sx-access__btns { display: flex; flex-wrap: wrap; gap: 8px; }
        .sx-access__btns a { display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px; border-radius: 999px; border: 1.5px solid #C3DACD; background: #fff; font-size: 13.5px; font-weight: 700; color: #111111 !important; }
        .sx-access__btns a.is-main { background: #EB6E00; border-color: #EB6E00; color: #fff !important; }

        .sx-side { position: sticky; top: 92px; display: flex; flex-direction: column; gap: 14px; }
        .sx-book { overflow: hidden; border-radius: 16px; background: #fff; border: 1px solid #E5ECE7; box-shadow: 0 18px 40px -26px rgba(17,17,17,.45); }
        .sx-book__head { display: flex; align-items: center; gap: 12px; margin: 0; padding: 16px 20px; background: #006B3F; color: #fff; font-size: 19px; font-weight: 800; }
        .sx-book__head i { font-size: 22px; }
        .sx-book__body { padding: 14px 16px 18px; }
        .sx-book__from { margin: 0; font-size: 13.5px; font-weight: 600; color: #111111; }
        .sx-book__price { margin: 0 0 6px; font-size: 14px; font-weight: 700; color: #111111; }
        .sx-book__price b { font-size: 28px; font-weight: 900; color: #EB6E00; }
        .sx-book .tp-label { display: block; margin: 14px 0 6px; font-size: 14px; font-weight: 800; color: #111111; text-transform: none; letter-spacing: 0; }
        .sx-book .tp-submit { width: 100%; margin-top: 14px; border-radius: 12px; background: #EB6E00; color: #fff; }
        .sx-book .tp-submit:hover { background: #B85600; }
        .sx-sidebox h3 { font-size: 16px; }

        .sx-others { margin-top: 40px; }
        .sx-others__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .sx-other { display: grid; grid-template-columns: 136px minmax(0, 1fr) auto; grid-template-rows: auto auto; gap: 4px 16px; align-items: center; padding: 8px 14px 8px 8px; border-radius: 14px; background: #fff; border: 1px solid #ECECEC; box-shadow: 0 12px 26px -22px rgba(17,17,17,.45); color: #111111 !important; }
        .sx-other:hover { border-color: #EB6E00; }
        .sx-other__img { grid-row: 1 / 3; width: 136px; height: 90px; border-radius: 10px; object-fit: cover; display: flex; align-items: center; justify-content: center; background: #F1F7F3; color: #006B3F; font-size: 30px; }
        .sx-other__body b { display: block; font-size: 17px; font-weight: 800; line-height: 1.25; }
        .sx-other__meta { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: 8px; font-size: 13.5px; color: #333333; }
        .sx-other__meta span { display: inline-flex; align-items: center; gap: 6px; }
        .sx-other__meta i { color: #EB6E00; }
        .sx-other__price { align-self: start; margin-top: 8px; font-size: 18px; font-weight: 900; color: #006B3F; white-space: nowrap; }
        .sx-other__go { grid-column: 3; justify-self: end; width: 38px; height: 38px; border-radius: 50%; background: #EB6E00; color: #fff; display: inline-flex; align-items: center; justify-content: center; }
        .sx-other__body { grid-row: 1 / 3; }

        @media (max-width: 1099px) {
            .sx-facts { grid-template-columns: repeat(3, minmax(0, 1fr)); row-gap: 12px; }
            .sx-facts li:nth-child(4) { border-left: 0; }
            .sx-packs { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .sx-pass { grid-template-columns: 100px minmax(0, 1fr); }
            .sx-pass__list { grid-column: 2; padding: 0 18px 14px 0; }
        }
        @media (max-width: 899px) {
            .sx-grid { grid-template-columns: minmax(0, 1fr); }
            .sx-side { position: static; }
            .sx-others__grid { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 639px) {
            .sx-hero { min-height: 0; }
            .sx-hero__photo { left: 0; opacity: .35; }
            .sx-hero__in { padding: 70px 16px 72px 36px; }
            .sx-wrap { padding: 0 16px 40px; }
            .sx-facts { grid-template-columns: repeat(2, minmax(0, 1fr)); padding: 10px 4px; }
            .sx-facts li { padding: 4px 8px; border-left: 0 !important; font-size: 12.5px; gap: 8px; }
            .sx-facts li:last-child:nth-child(odd) { grid-column: 1 / -1; }
            .sx-facts__ico { width: 38px; height: 38px; font-size: 19px; border-radius: 10px; }
            .sx-tabs button { flex: none; padding: 0 14px; font-size: 14px; }
            .sx-packs { grid-template-columns: minmax(0, 1fr); }
            .sx-pass { grid-template-columns: minmax(0, 1fr); gap: 0; }
            .sx-pass__ico { min-height: 70px; }
            .sx-pass__main { padding: 14px 16px 6px; }
            .sx-pass__list { grid-column: 1; padding: 8px 16px 16px; }
            .sx-other { grid-template-columns: 96px minmax(0, 1fr) auto; }
            .sx-other__img { width: 96px; height: 80px; }
            .sx-other__body b { font-size: 15px; }
            .sx-other__price { font-size: 15px; }
        }
    </style>
</head>
<body class="dx text-[#0E3B2A]">
    @include('partials.page-background')
    @include('partials.public-top-nav')

@php
    $fmt = fn (int $x) => number_format($x, 0, ',', ' ').' FCFA';
    $images = collect($activity->images ?? [])->filter()->values();
    $tiers = $activity->tiers();
    $addons = $activity->addonsList();
    $conds = $activity->conditions();
    $bring = \App\Models\Activity::lines($activity->to_bring);
    $user = auth()->user();
    $placeUrl = $place instanceof \App\Models\LeisureVenue ? route('leisure.show', $place->slug) : ($place ? route('tourist-experience.show', $place->slug) : null);
    $minutes = $activity->duration_minutes;
    $dur = $minutes ? ($minutes >= 60 ? intdiv($minutes, 60).' h'.($minutes % 60 ? ' '.str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) : '') : $minutes.' min') : null;
    $today = now('Africa/Abidjan')->startOfDay();
    $dates = collect(range(0, 20))->map(fn ($i) => $today->copy()->addDays($i))->filter(fn ($d) => $activity->isOpenOn($d))->take(14)->values();
    $startDate = $preDate && \Carbon\Carbon::hasFormat($preDate, 'Y-m-d') ? $preDate : ($dates->first()?->toDateString() ?? $today->toDateString());

    // ── Présentation (maquette) : photo, texte et titre de repli pris sur le lieu ──
    $axSrc = fn ($p) => $p ? (\Illuminate\Support\Str::startsWith($p, ['http://', 'https://', '/', 'data:']) ? $p : asset('storage/'.ltrim($p, '/'))) : null;
    $axHero = $axSrc($images->first()) ?? $axSrc($place?->cover_image) ?? $axSrc($place?->thumbnail);
    $axAbout = $activity->description ?: ($place?->description ?: $place?->short_description);
    $axDur = fn (?int $m) => $m ? ($m >= 60 ? intdiv($m, 60).' h'.($m % 60 ? ' '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : '') : $m.' min') : null;
    // Titre : la fin (après « de la », « du », « des »…) passe en orange, comme sur la maquette.
    $axTitle = [$activity->name, ''];
    if (preg_match('/^(.+?\s(?:de la|de l’|de l\'|du|des|de|d’|au|aux|à la)\s?)(\S.*)$/u', $activity->name, $axM)) {
        $axTitle = [$axM[1], $axM[2]];
    } elseif (count($axW = preg_split('/\s+/', trim($activity->name))) > 2) {
        $axTitle = [implode(' ', array_slice($axW, 0, (int) ceil(count($axW) / 2))).' ', implode(' ', array_slice($axW, (int) ceil(count($axW) / 2)))];
    }
    $axCity = $place?->city?->name;
    $axWhere = $place ? ($axCity && ! \Illuminate\Support\Str::contains($place->name, $axCity) ? $place->name.' — '.$axCity : $place->name) : null;
    $axSection = $place instanceof \App\Models\LeisureVenue ? [__('Loisirs & culture'), route('leisure.index')] : ($place ? [__('Expériences touristiques'), route('tourist-experience.index')] : null);
    $axChips = array_values(array_filter([
        $dur ? ['clock-circle', __('Durée'), $dur] : null,
        $activity->level ? ['star', __('Niveau'), __(\App\Models\Activity::LEVELS[$activity->level] ?? $activity->level)] : null,
        $activity->min_age ? ['accessibility', __('Âge'), __('Dès :n ans', ['n' => $activity->min_age])] : null,
        $activity->slot_capacity ? ['users-group-rounded', __('Par séance'), trans_choice(':count place|:count places', $activity->slot_capacity)] : null,
        ['calendar', __('Réservation'), $activity->bookableOnline() ? __('Billet QR immédiat') : __('Sur demande')],
        $activity->cancellationLabel() ? ['restart', __('Annulation'), $activity->cancellationLabel()] : null,
    ]));
    $axPoints = array_values(array_filter([
        $activity->bookableOnline() ? [__('Confirmation immédiate'), __('Votre billet QR arrive dès le paiement.')] : [__('Sur demande'), __('Le lieu confirme votre créneau.')],
        $dur ? [__('Durée : :d', ['d' => $dur]), null] : null,
        $activity->offpeak_discount_percent ? [__('−:p % en heures creuses', ['p' => $activity->offpeak_discount_percent]), __('Pour les séances avant :h.', ['h' => str_replace(':', ' h ', (string) $activity->offpeak_until)])] : null,
        $activity->slot_capacity ? [__('Petits groupes'), __(':n places par séance', ['n' => $activity->slot_capacity])] : null,
        $activity->cancellationLabel() ? [__('Flexible'), $activity->cancellationLabel()] : null,
        $activity->min_age ? [__('Dès :n ans', ['n' => $activity->min_age]), null] : null,
    ]));
    $axAddress = $place ? trim(implode(', ', array_filter([
        $place->adresse ?? null, $place->quartier ?? null,
        $axCity && ! \Illuminate\Support\Str::contains((string) ($place->adresse ?? ''), $axCity) ? $axCity : null,
    ]))) : '';
    $axMaps = $place && ($place->latitude ?? null) && ($place->longitude ?? null)
        ? 'https://www.google.com/maps/search/?api=1&query='.$place->latitude.','.$place->longitude
        : ($axAddress ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($place->name.', '.$axAddress) : null);
@endphp

@php
    // ── Maquette « Séance de relaxation & spa » ──
    $sxLead = $activity->description
        ? \Illuminate\Support\Str::limit(strip_tags((string) $activity->description), 140)
        : ($place?->short_description ?: null);
    $sxHasCond = $conds || $bring || $activity->requires_waiver || $activity->cancellationLabel();
    $sxTiles = collect($tiers)->map(fn ($t) => ['fa-user-group', $t['label'], $t['price_xof'] > 0 ? $fmt((int) $t['price_xof']) : __('Gratuit')])
        ->merge(collect($addons)->map(fn ($a) => ['fa-circle-plus', $a['label'], '+ '.$fmt((int) $a['price_xof']).($a['per'] === 'booking' ? '' : ' / '.__('pers.'))]))
        ->values();
    $sxFactIcons = ['clock-circle', 'user-rounded', 'users-group-rounded', 'calendar', 'restart', 'star'];
    $sxFacts = collect($axChips)->map(function ($c) use ($activity) {
        if ($c[1] === __('Âge')) { return [$c[0], __('Âge minimum'), __(':n ans', ['n' => $activity->min_age])]; }
        if ($c[1] === __('Par séance')) { return [$c[0], __('Places par séance'), $c[2]]; }
        return $c;
    })->take(5)->values();
    $sxImg = fn ($m) => $axSrc(collect($m->images ?? [])->filter()->first());
@endphp

<div class="sx">
    {{-- ═══ EN-TÊTE ═══ --}}
    <section class="sx-hero" aria-labelledby="sx-title">
        @if($axHero)<div class="sx-hero__photo" style="background-image:url('{{ $axHero }}')" role="img" aria-label="{{ $activity->name }}"></div>@endif
        <span class="sx-hero__motif" aria-hidden="true"></span>
        <div class="sx-acts">
            @include('partials.place-card-fav', ['providerId' => $activity->provider_id, 'name' => $place?->name ?? $activity->name, 'favClass' => 'sx-round'])
            <button type="button" class="sx-round" data-place-share="{{ url()->current() }}" data-place-title="{{ $activity->name }}" aria-label="{{ __('Partager :name', ['name' => $activity->name]) }}" title="{{ __('Partager') }}"><i class="fas fa-share-nodes" aria-hidden="true"></i></button>
        </div>
        <div class="sx-hero__in">
            <nav aria-label="{{ __('Fil d\'Ariane') }}">
                <ol class="sx-crumb">
                    <li><a href="{{ url('/') }}" aria-label="{{ __('Accueil') }}"><i class="fas fa-house" aria-hidden="true"></i></a></li>
                    @if($place)<li>@if($placeUrl)<a href="{{ $placeUrl }}">{{ $place->name }}</a>@else{{ $place->name }}@endif</li>@endif
                    <li>{{ $activity->category?->name_fr ?? __('Activité') }}</li>
                </ol>
            </nav>
            <h1 class="sx-title" id="sx-title">{{ $axTitle[0] }}@if($axTitle[1] !== '')<em>{{ $axTitle[1] }}</em>@endif</h1>
            @if($sxLead)<p class="sx-lead">{{ $sxLead }}</p>@endif
            @if($axWhere)
                <p class="sx-where"><x-icon name="map-point" />@if($placeUrl)<a href="{{ $placeUrl }}">{{ $axWhere }}</a>@else<span>{{ $axWhere }}</span>@endif</p>
            @endif
        </div>
    </section>

    <div class="sx-wrap">
        {{-- ═══ BANDEAU D'INFOS ═══ --}}
        @if($sxFacts->isNotEmpty())
            <ul class="sx-facts">
                @foreach($sxFacts as $i => $f)
                    <li class="{{ $i % 2 ? 'is-green' : 'is-orange' }}"><span class="sx-facts__ico"><x-icon name="{{ $f[0] }}" /></span><span>{{ $f[1] }}<b>{{ $f[2] }}</b></span></li>
                @endforeach
            </ul>
        @endif

        {{-- ═══ ONGLETS (le contenu s'affiche juste en dessous) ═══ --}}
        <div class="sx-tabs" role="tablist" aria-label="{{ __('Sections de la page') }}" data-sx-tabs>
            <button type="button" role="tab" data-sx-tab="apercu" aria-selected="true" class="is-active"><i class="fas fa-spa" aria-hidden="true"></i>{{ __('Aperçu') }}</button>
            @if($sxHasCond)<button type="button" role="tab" data-sx-tab="conditions" aria-selected="false"><i class="far fa-file-lines" aria-hidden="true"></i>{{ __('Conditions') }}</button>@endif
            @if($packages->isNotEmpty())<button type="button" role="tab" data-sx-tab="formules" aria-selected="false"><i class="fas fa-layer-group" aria-hidden="true"></i>{{ __('Formules') }}</button>@endif
            @if($passes->isNotEmpty())<button type="button" role="tab" data-sx-tab="cartes" aria-selected="false"><i class="far fa-credit-card" aria-hidden="true"></i>{{ __('Abonnements') }}</button>@endif
            @if($images->isNotEmpty())<button type="button" role="tab" data-sx-tab="galerie" aria-selected="false"><i class="far fa-image" aria-hidden="true"></i>{{ __('Galerie') }}</button>@endif
            @if($place)<button type="button" role="tab" data-sx-tab="acces" aria-selected="false"><i class="fas fa-location-dot" aria-hidden="true"></i>{{ __('Accès') }}</button>@endif
        </div>

        <div class="sx-grid">
            <div class="sx-main">
                <section class="sx-sec" id="apercu" data-sx-panel="apercu">
                    <h2 class="sx-h2">{{ __('En bref') }}</h2>
                    @if($axAbout)<p class="sx-text">{{ $axAbout }}</p>@endif
                    @if($sxTiles->isNotEmpty())
                        <ul class="sx-tiles">
                            @foreach($sxTiles as $i => $t)
                                <li class="{{ $i % 2 ? 'is-green' : '' }}"><i class="fas {{ $t[0] }} sx-tiles__ico" aria-hidden="true"></i><b>{{ $t[1] }}</b><span>{{ $t[2] }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                </section>

                @if($sxHasCond)
                    <section class="sx-sec" id="conditions" data-sx-panel="conditions" data-sx-only hidden>
                        <h2 class="sx-h2">{{ __('Conditions de participation') }}</h2>
                        <div class="sx-cond">
                            @if($conds)<div class="sx-box"><h3><i class="far fa-clipboard" aria-hidden="true"></i>{{ __('Conditions') }}</h3><ul class="sx-checks">@foreach($conds as $c)<li><span class="sx-ok" aria-hidden="true"><i class="fas fa-check"></i></span>{{ $c }}</li>@endforeach</ul></div>@endif
                            @if($bring)<div class="sx-box"><h3><i class="fas fa-suitcase" aria-hidden="true"></i>{{ __('À prévoir') }}</h3><ul class="sx-checks">@foreach($bring as $c)<li><span class="sx-ok" aria-hidden="true"><i class="fas fa-check"></i></span>{{ $c }}</li>@endforeach</ul></div>@endif
                            @if($activity->cancellationLabel())<div class="sx-box"><h3><i class="fas fa-rotate" aria-hidden="true"></i>{{ __('Annulation') }}</h3><p class="sx-text m-0">{{ $activity->cancellationLabel() }}.</p></div>@endif
                        </div>
                        @if($activity->requires_waiver)
                            <details class="sx-box mt-3"><summary class="cursor-pointer font-bold text-sm"><i class="fas fa-file-signature text-[#EB6E00] mr-1.5" aria-hidden="true"></i>{{ __('Décharge de responsabilité à accepter en réservant') }}</summary><p class="sx-text text-sm mt-2">{{ $activity->waiver_text }}</p></details>
                        @endif
                    </section>
                @endif

                @if($packages->isNotEmpty())
                    <section class="sx-sec" id="formules" data-sx-panel="formules">
                        <h2 class="sx-h2">{{ __('Nos formules') }}</h2>
                        <div class="sx-packs">
                            @foreach($packages as $p)
                                @php $pImg = $sxImg($p); @endphp
                                <article class="sx-pack">
                                    @if($pImg)<img src="{{ $pImg }}" alt="" class="sx-pack__img" loading="lazy">@else<span class="sx-pack__img is-ph" aria-hidden="true"><i class="fas {{ \App\Models\LeisurePackage::KIND_ICONS[$p->kind] ?? 'fa-star' }}"></i></span>@endif
                                    <div class="sx-pack__body">
                                        <h3>{{ $p->name }}</h3>
                                        <p class="sx-pack__desc">{{ $p->kindLabel() }} · {{ __(':n participants inclus', ['n' => $p->included_participants]) }}</p>
                                        <p class="sx-pack__price"><small>{{ __('dès') }}</small> {{ $fmt((int) $p->weekday_price_xof) }}</p>
                                        @if($p->deposit_xof)<p class="sx-pack__tag">{{ __('Acompte :a pour bloquer la date', ['a' => $fmt($p->deposit_xof)]) }}</p>@endif
                                        <a href="{{ route('leisure-package.show', $p->slug) }}" class="sx-pack__btn">{{ __('Choisir cette formule') }}<i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($passes->isNotEmpty())
                    <section class="sx-sec" id="cartes" data-sx-panel="cartes">
                        @foreach($passes as $p)
                            <article class="sx-pass">
                                <span class="sx-pass__ico" aria-hidden="true"><i class="far fa-id-card"></i></span>
                                <div class="sx-pass__main">
                                    <h3>{{ $p->name }}</h3>
                                    @if($p->description)<p>{{ $p->description }}</p>@endif
                                    <p class="sx-pass__price">{{ $fmt((int) $p->price_xof) }}</p>
                                    @if($user?->role === 'visitor')
                                        <form method="POST" action="{{ route('leisure-pass.buy', $p) }}" class="sx-pass__buy">
                                            @csrf
                                            <button name="payment_method" value="cinetpay" class="is-main">{{ __('Acheter') }}</button>
                                            <button name="payment_method" value="wallet">{{ __('Avec mon solde') }}</button>
                                        </form>
                                    @elseif(! $user)
                                        <a href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}" class="sx-pass__login">{{ __('Se connecter pour acheter') }}</a>
                                    @endif
                                </div>
                                <ul class="sx-checks sx-pass__list">
                                    @foreach(explode(' · ', $p->summary()) as $line)<li><span class="sx-ok" aria-hidden="true"><i class="fas fa-check"></i></span>{{ \Illuminate\Support\Str::ucfirst($line) }}</li>@endforeach
                                    <li><span class="sx-ok" aria-hidden="true"><i class="fas fa-check"></i></span>{{ __('Nominative, non remboursable, non cessible.') }}</li>
                                </ul>
                            </article>
                        @endforeach
                    </section>
                @endif

                @if($images->isNotEmpty())
                    <section class="sx-sec" id="galerie" data-sx-panel="galerie">
                        <h2 class="sx-h2">{{ __('Galerie') }} <small>({{ trans_choice(':count photo|:count photos', $images->count()) }})</small></h2>
                        <div class="sx-gal">
                            @foreach($images as $i => $img)
                                <button type="button" data-lb="{{ $i }}" aria-label="{{ __('Agrandir la photo :n', ['n' => $i + 1]) }}"><img src="{{ $axSrc($img) }}" alt="{{ $activity->name }}" loading="lazy"></button>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if($place)
                    <section class="sx-sec" id="acces" data-sx-panel="acces" data-sx-only hidden>
                        <h2 class="sx-h2">{{ __('Accès & localisation') }}</h2>
                        <div class="sx-box sx-access">
                            <p><i class="fas fa-location-dot" aria-hidden="true"></i><span><b>{{ $place->name }}</b>@if($axAddress)<br>{{ $axAddress }}@endif</span></p>
                            @if($place->phone ?? null)<p><i class="fas fa-phone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/[^0-9+]/', '', $place->phone) }}">{{ $place->phone }}</a></p>@endif
                            <div class="sx-access__btns">
                                @if($axMaps)<a href="{{ $axMaps }}" target="_blank" rel="noopener" class="is-main"><i class="fas fa-route" aria-hidden="true"></i>{{ __('Itinéraire') }}</a>@endif
                                @if($placeUrl)<a href="{{ $placeUrl }}">{{ __('Voir le lieu') }}</a>@endif
                            </div>
                        </div>
                    </section>
                @endif
            </div>

            {{-- ═══ COLONNE DE DROITE ═══ --}}
            <aside class="sx-side" id="reserver">
                <div class="sx-book">
                    <p class="sx-book__head"><i class="far fa-calendar-days" aria-hidden="true"></i>{{ __('Réservez votre séance') }}</p>
                    <div class="sx-book__body">
                        <p class="sx-book__from">{{ __('À partir de') }}</p>
                        <p class="sx-book__price"><b>{{ $fmt($activity->fromPrice()) }}</b> / {{ __('pers.') }}</p>
                        @if(session('waitlist_ok'))<p class="lx-wait"><i class="fas fa-bell mr-1" aria-hidden="true"></i>{{ session('waitlist_ok') }}</p>@endif

                @if(! $activity->bookableOnline())
                    <p class="tp-note">{{ __('Cette activité se réserve sur demande auprès du lieu.') }}</p>
                    @if($placeUrl)<a href="{{ $placeUrl }}#reserver" class="tp-submit inline-flex items-center justify-center gap-2"><x-icon name="calendar" />{{ __('Faire une demande') }}</a>@endif
                @elseif(! $user)
                    <p class="tp-note">{{ __('Connectez-vous pour réserver : confirmation immédiate et billet QR.') }}</p>
                    <a href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}" class="tp-submit inline-flex items-center justify-center gap-2"><i class="fas fa-right-to-bracket" aria-hidden="true"></i>{{ __('Se connecter pour réserver') }}</a>
                @elseif($user->role !== 'visitor')
                    <p class="tp-note">{{ __('Les réservations se font avec un compte visiteur.') }}</p>
                @else
                    <form method="POST" action="{{ route('activity.book', $activity->slug) }}" id="lx-form" data-slots="{{ route('activity.slots', $activity->slug) }}">
                        @csrf
                        <input type="hidden" name="date" id="lx-date-input" value="{{ old('date', $startDate) }}">
                        <input type="hidden" name="time" id="lx-time-input" value="{{ old('time', $preTime) }}">
                        <span class="tp-label">{{ __('Date') }}</span>
                        <div class="lx-date" role="radiogroup" aria-label="{{ __('Date') }}">
                            @foreach($dates as $d)
                                <button type="button" data-date="{{ $d->toDateString() }}" role="radio" aria-checked="false" aria-label="{{ $d->locale(app()->getLocale())->isoFormat('dddd D MMMM') }}">
                                    <small>{{ $d->locale(app()->getLocale())->isoFormat('ddd') }}</small><b>{{ $d->format('d') }}</b><small>{{ $d->locale(app()->getLocale())->isoFormat('MMM') }}</small>
                                </button>
                            @endforeach
                        </div>
                        <span class="tp-label">{{ __('Heure') }}</span>
                        <div class="lx-slots" id="lx-slots" role="radiogroup" aria-label="{{ __('Heure') }}"><p class="tp-note m-0">{{ __('Chargement…') }}</p></div>
                        <p class="tp-note" id="lx-slot-note"></p>

                        <span class="tp-label">{{ __('Participants') }}</span>
                        @foreach($tiers as $i => $t)
                            <div class="tp-step"><span>{{ $t['label'] }}<small>{{ $t['price_xof'] > 0 ? $fmt($t['price_xof']) : __('Gratuit') }}</small></span>
                                <span class="tp-step__ctl"><button type="button" data-tier="{{ $i }}" data-d="-1" aria-label="{{ __('Retirer un') }} {{ $t['label'] }}"><i class="fas fa-minus"></i></button><output data-tier-out="{{ $i }}">{{ old('tiers.'.$i, $i === 0 ? 1 : 0) }}</output><button type="button" data-tier="{{ $i }}" data-d="1" aria-label="{{ __('Ajouter un') }} {{ $t['label'] }}"><i class="fas fa-plus"></i></button></span></div>
                            <input type="hidden" name="tiers[{{ $i }}]" value="{{ old('tiers.'.$i, $i === 0 ? 1 : 0) }}" data-tier-input="{{ $i }}">
                        @endforeach

                        @if($addons)
                            <span class="tp-label">{{ __('Options') }}</span>
                            @foreach($addons as $i => $a)
                                <label class="tp-extra"><input type="checkbox" name="addons[]" value="{{ $i }}" @checked(in_array($i, old('addons', []))) data-addon>
                                    <span>{{ $a['label'] }}</span><span class="font-bold whitespace-nowrap">+ {{ $fmt($a['price_xof']) }} <small class="font-medium text-[#557466]">{{ $a['per'] === 'booking' ? __('/ réservation') : __('/ pers.') }}</small></span></label>
                            @endforeach
                        @endif

                        @if($activity->requires_waiver)
                            <span class="tp-label">{{ __('Participants (décharge)') }}</span>
                            <div id="lx-waiver-names" class="space-y-1.5"></div>
                            <label class="tp-extra mt-2" style="grid-template-columns:auto 1fr"><input type="checkbox" name="waiver_accept" value="1" @checked(old('waiver_accept')) required>
                                <span class="text-xs">{{ __('J\'ai lu et j\'accepte la décharge de responsabilité au nom de chaque participant.') }}</span></label>
                        @endif

                        <span class="tp-label">{{ __('Paiement') }}</span>
                        <div class="tp-choice">
                            <label><input type="radio" name="payment_method" value="cinetpay" @checked(old('payment_method', $myPasses->isEmpty() ? 'cinetpay' : 'pass') === 'cinetpay')>{{ __('Mobile Money / carte') }}<small>CinetPay</small></label>
                            <label><input type="radio" name="payment_method" value="wallet" @checked(old('payment_method') === 'wallet')>{{ __('Mon solde') }}<small>Trésors d'Ivoire</small></label>
                            @foreach($myPasses as $mp)
                                <label class="col-span-2"><input type="radio" name="payment_method" value="pass" data-pass="{{ $mp->id }}" @checked(old('payment_method', 'pass') === 'pass' && $loop->first)>{{ $mp->pass_name }}<small>{{ $mp->remaining() === null ? __('Illimitée') : trans_choice(':count séance restante|:count séances restantes', $mp->remaining()) }} · {{ __('jusqu\'au :d', ['d' => $mp->expires_on?->format('d/m/Y')]) }}</small></label>
                            @endforeach
                        </div>
                        <input type="hidden" name="pass_id" id="lx-pass-id" value="{{ old('pass_id', $myPasses->first()?->id) }}">

                        <div class="tp-sum" id="lx-sum" aria-live="polite"></div>
                        @if($errors->leisure->any())<p class="tp-err">{{ $errors->leisure->first() }}</p>@endif
                        <p class="tp-err hidden" id="lx-err"></p>
                        <button type="submit" class="tp-submit" id="lx-submit"><x-icon name="ticket" class="mr-1.5" /><span id="lx-submit-label">{{ __('Réserver') }}</span></button>
                        @if($activity->cancellationLabel())<p class="tp-note"><x-icon name="restart" class="text-[#006B3F] mr-1" />{{ $activity->cancellationLabel() }}.</p>@endif
                    </form>
                    <form method="POST" action="{{ route('activity.waitlist', $activity->slug) }}" id="lx-wait-form" class="lx-wait hidden">
                        @csrf
                        <input type="hidden" name="date"><input type="hidden" name="time"><input type="hidden" name="participants">
                        <p class="m-0 mb-2"><i class="fas fa-bell mr-1" aria-hidden="true"></i><span id="lx-wait-text"></span></p>
                        <button type="submit" class="text-xs font-bold rounded-full bg-[#0E3B2A] text-white px-4 py-2">{{ __('M\'inscrire sur la liste d\'attente') }}</button>
                    </form>
                @endif
                    </div>
                </div>

                @if($conds)
                    <div class="sx-box sx-sidebox">
                        <h3><i class="far fa-clipboard" aria-hidden="true"></i>{{ __('Conditions de participation') }}</h3>
                        <ul class="sx-checks">@foreach($conds as $c)<li><span class="sx-ok" aria-hidden="true"><i class="fas fa-check"></i></span>{{ $c }}</li>@endforeach</ul>
                    </div>
                @endif
                @if($bring)
                    <div class="sx-box sx-sidebox">
                        <h3><i class="fas fa-suitcase" aria-hidden="true"></i>{{ __('À prévoir') }}</h3>
                        <ul class="sx-checks">@foreach($bring as $c)<li><span class="sx-ok" aria-hidden="true"><i class="fas fa-check"></i></span>{{ $c }}</li>@endforeach</ul>
                    </div>
                @endif
            </aside>
        </div>

        @if($others->isNotEmpty())
            <section class="sx-sec sx-others" id="autres">
                <h2 class="sx-h2">{{ __('Autres activités') }}@if($place) {{ __('à') }} {{ $place->name }}@endif</h2>
                <div class="sx-others__grid">
                    @foreach($others as $o)
                        @php $oImg = $sxImg($o) ?? $axHero; @endphp
                        <a href="{{ route('activity.show', $o->slug) }}" class="sx-other">
                            @if($oImg)<img src="{{ $oImg }}" alt="" class="sx-other__img" loading="lazy">@else<span class="sx-other__img is-ph" aria-hidden="true"><i class="fas fa-masks-theater"></i></span>@endif
                            <span class="sx-other__body">
                                <b>{{ $o->name }}</b>
                                <span class="sx-other__meta">
                                    @if($o->duration_minutes)<span><i class="far fa-clock" aria-hidden="true"></i>{{ $axDur((int) $o->duration_minutes) }}</span>@endif
                                    @if($o->min_age)<span><i class="far fa-calendar" aria-hidden="true"></i>{{ __('Dès :n ans', ['n' => $o->min_age]) }}</span>@endif
                                </span>
                            </span>
                            <span class="sx-other__price">{{ $fmt($o->fromPrice()) }}</span>
                            <span class="sx-other__go" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</div>

@if($activity->bookableOnline())
<div class="ox-bar" data-ox-bar>
    <span><small>{{ __('À partir de') }}</small><b>{{ $fmt($activity->fromPrice()) }}</b></span>
    <a href="#reserver"><x-icon name="ticket" />{{ __('Réserver') }}</a>
</div>
@endif

<div class="tp-lb" id="tp-lb" role="dialog" aria-modal="true" aria-label="{{ __('Photos') }}">
    <button type="button" data-lb-close style="top:16px;right:16px" aria-label="{{ __('Fermer') }}"><i class="fas fa-xmark"></i></button>
    <button type="button" data-lb-step="-1" style="left:16px;top:50%" aria-label="{{ __('Photo précédente') }}"><i class="fas fa-chevron-left"></i></button>
    <img src="" alt="{{ $activity->name }}">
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

    const form = document.getElementById('lx-form');
    if (!form) return;
    const tiers = @json($tiers), addons = @json($addons), max = {{ (int) ($activity->max_participants ?: 50) }};
    const waiver = {{ $activity->requires_waiver ? 'true' : 'false' }};
    const oldNames = @json(old('waiver_names', []));
    const T = {{ \Illuminate\Support\Js::from([
        'full' => __('Complet'), 'past' => __('Passé'), 'left' => __('place(s)'), 'last' => __('Dernière place'), 'free' => __('Gratuit'),
        'noSlot' => __('Aucune séance ce jour-là.'), 'closed' => __('Fermé ce jour-là.'), 'pick' => __('Choisissez une heure.'),
        'total' => __('Total'), 'pay' => __('Réserver et payer :a'), 'payPass' => __('Réserver avec ma carte'), 'payFree' => __('Réserver gratuitement'),
        'wait' => __('Le créneau de :t est complet. Inscrivez-vous : nous vous prévenons si une place se libère.'),
        'small' => __('Plus que :n place(s) à :t pour votre groupe.'), 'max' => __('Maximum :n participants par réservation.'),
        'name' => __('Participant :n — nom complet'), 'deal' => __('Tarif réduit'), 'up' => __('Tarif week-end'), 'error' => __('Erreur de chargement des créneaux.'),
    ]) }};
    const fmt = n => Number(n).toLocaleString('fr-FR') + ' FCFA';
    const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const dateInput = document.getElementById('lx-date-input'), timeInput = document.getElementById('lx-time-input');
    const slotsBox = document.getElementById('lx-slots'), note = document.getElementById('lx-slot-note'), sum = document.getElementById('lx-sum');
    const err = document.getElementById('lx-err'), label = document.getElementById('lx-submit-label'), submit = document.getElementById('lx-submit');
    const waitForm = document.getElementById('lx-wait-form');
    let slots = [], adjust = 0;

    const qty = () => tiers.map((t, i) => +form.querySelector('[data-tier-input="' + i + '"]').value || 0);
    const people = () => qty().reduce((a, b) => a + b, 0);

    form.querySelectorAll('[data-tier]').forEach(b => b.addEventListener('click', () => {
        const i = b.dataset.tier, input = form.querySelector('[data-tier-input="' + i + '"]');
        const next = Math.max(0, (+input.value || 0) + (+b.dataset.d));
        if (people() - (+input.value || 0) + next > max) { err.textContent = T.max.replace(':n', max); err.classList.remove('hidden'); return; }
        err.classList.add('hidden'); input.value = next; form.querySelector('[data-tier-out="' + i + '"]').textContent = next;
        renderSlots(); renderNames(); quote();
    }));
    form.querySelectorAll('[data-addon]').forEach(c => c.addEventListener('change', quote));
    form.querySelectorAll('input[name="payment_method"]').forEach(r => r.addEventListener('change', () => { if (r.dataset.pass) document.getElementById('lx-pass-id').value = r.dataset.pass; quote(); }));

    document.querySelectorAll('.lx-date button').forEach(b => b.addEventListener('click', () => pickDate(b.dataset.date)));
    function pickDate(d) {
        dateInput.value = d;
        document.querySelectorAll('.lx-date button').forEach(b => { const on = b.dataset.date === d; b.classList.toggle('is-active', on); b.setAttribute('aria-checked', on ? 'true' : 'false'); });
        loadSlots();
    }
    function loadSlots() {
        fetch(form.dataset.slots + '?date=' + dateInput.value, { headers: { 'Accept': 'application/json' } })
            .then(r => r.json()).then(j => { slots = j.slots || []; renderSlots(); })
            .catch(() => { slotsBox.innerHTML = '<p class="tp-note m-0">' + T.error + '</p>'; });
    }
    function renderSlots() {
        if (!slots.length) { slotsBox.innerHTML = '<p class="tp-note m-0">' + T.noSlot + '</p>'; return; }
        if (slots.every(s => s.closed)) { slotsBox.innerHTML = '<p class="tp-note m-0">' + T.closed + '</p>'; return; }
        const n = Math.max(1, people());
        slotsBox.innerHTML = slots.map(s => {
            const full = !s.past && s.remaining !== null && s.remaining < n;
            const sub = s.past ? T.past : (s.remaining === null ? '' : (s.remaining <= 0 ? T.full : (s.remaining === 1 ? T.last : s.remaining + ' ' + T.left)));
            const pct = s.adjust_percent ? '<em class="' + (s.adjust_percent > 0 ? 'is-up' : '') + '">' + (s.adjust_percent > 0 ? '+' : '−') + Math.abs(s.adjust_percent) + ' %</em>' : '';
            return '<button type="button" class="lx-slot' + (s.past ? ' is-past' : '') + (full ? ' is-full' : '') + (timeInput.value === s.time ? ' is-active' : '') + '" role="radio" aria-checked="' + (timeInput.value === s.time) + '" data-time="' + s.time + '"' + (s.past ? ' disabled' : '') + '><strong>' + s.time.replace(':', ' h ') + '</strong><small>' + sub + '</small>' + pct + '</button>';
        }).join('');
        const cur = slots.find(s => s.time === timeInput.value);
        if (cur && (cur.past || (cur.remaining !== null && cur.remaining < n))) { if (cur.past) timeInput.value = ''; }
        afterPick();
    }
    slotsBox.addEventListener('click', e => {
        const b = e.target.closest('.lx-slot'); if (!b || b.disabled) return;
        timeInput.value = b.dataset.time;
        slotsBox.querySelectorAll('.lx-slot').forEach(x => { x.classList.toggle('is-active', x === b); x.setAttribute('aria-checked', x === b ? 'true' : 'false'); });
        afterPick();
    });
    function afterPick() {
        const s = slots.find(x => x.time === timeInput.value), n = Math.max(1, people());
        adjust = s ? s.adjust_percent : 0;
        waitForm.classList.add('hidden'); note.textContent = ''; submit.disabled = false;
        if (s && s.remaining !== null && s.remaining < n) {
            submit.disabled = true;
            if (s.remaining > 0) note.textContent = T.small.replace(':n', s.remaining).replace(':t', s.time);
            waitForm.querySelector('[name=date]').value = dateInput.value; waitForm.querySelector('[name=time]').value = s.time; waitForm.querySelector('[name=participants]').value = n;
            document.getElementById('lx-wait-text').textContent = T.wait.replace(':t', s.time.replace(':', ' h '));
            waitForm.classList.remove('hidden');
        } else if (!s) { note.textContent = T.pick; }
        quote();
    }
    function renderNames() {
        if (!waiver) return;
        const box = document.getElementById('lx-waiver-names'), n = people();
        const current = Array.from(box.querySelectorAll('input')).map(i => i.value);
        box.innerHTML = Array.from({ length: n }, (_, i) => '<input type="text" name="waiver_names[]" required maxlength="120" class="tp-input" placeholder="' + esc(T.name.replace(':n', i + 1)) + '" aria-label="' + esc(T.name.replace(':n', i + 1)) + '" value="' + esc(current[i] ?? oldNames[i] ?? '') + '">').join('');
    }
    function quote() {
        const q = qty(), lines = [];
        const ap = p => adjust ? Math.round(p * (100 + adjust) / 100) : p;
        tiers.forEach((t, i) => { if (q[i] > 0) lines.push([q[i] + ' × ' + t.label, q[i] * ap(t.price_xof)]); });
        form.querySelectorAll('[data-addon]:checked').forEach(c => { const a = addons[+c.value], k = a.per === 'booking' ? 1 : people(); lines.push([(k > 1 ? k + ' × ' : '') + a.label, k * a.price_xof]); });
        const total = lines.reduce((s, l) => s + l[1], 0);
        const pass = form.querySelector('input[name="payment_method"]:checked')?.value === 'pass';
        sum.innerHTML = lines.map(l => '<p><span>' + esc(l[0]) + '</span><span>' + fmt(l[1]) + '</span></p>').join('')
            + (adjust ? '<p><span>' + (adjust < 0 ? T.deal : T.up) + '</span><span>' + (adjust > 0 ? '+' : '−') + Math.abs(adjust) + ' %</span></p>' : '')
            + '<p class="is-total"><span>' + T.total + '</span><span>' + (pass ? '—' : (total > 0 ? fmt(total) : T.free)) + '</span></p>';
        label.textContent = pass ? T.payPass : (total > 0 ? T.pay.replace(':a', fmt(total)) : T.payFree);
    }
    renderNames();
    pickDate(dateInput.value);
})();
</script>

<script>
(function () {
    // Onglets : « Aperçu » montre la page entière, les autres onglets n'affichent que leur partie, juste en dessous.
    const bar = document.querySelector('[data-sx-tabs]');
    if (!bar) return;
    const tabs = Array.from(bar.querySelectorAll('[data-sx-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-sx-panel]'));
    function open(key, focus) {
        if (!tabs.some(t => t.dataset.sxTab === key)) key = 'apercu';
        tabs.forEach(t => { const on = t.dataset.sxTab === key; t.classList.toggle('is-active', on); t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1; if (on && focus) t.focus(); });
        panels.forEach(p => { p.hidden = key === 'apercu' ? p.hasAttribute('data-sx-only') : p.dataset.sxPanel !== key; });
    }
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => { open(t.dataset.sxTab); history.replaceState(null, '', '#' + t.dataset.sxTab); });
        t.addEventListener('keydown', e => {
            if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
            const n = tabs[(i + (e.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length];
            open(n.dataset.sxTab, true); e.preventDefault();
        });
    });
    const fromHash = () => {
        const h = location.hash.slice(1);
        if (!h || h === 'reserver' || h === 'autres') return;
        open(h);
        const t = tabs.find(x => x.dataset.sxTab === h);
        if (t) requestAnimationFrame(() => bar.scrollIntoView({ block: 'start' }));
    };
    window.addEventListener('hashchange', fromHash);
    fromHash();
})();
</script>

@include('partials.place-card-script')
@include('partials.homepage-footer')
@include('partials.image-protection')
</body>
</html>
