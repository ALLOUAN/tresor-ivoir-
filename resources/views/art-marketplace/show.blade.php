<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $artwork->title }} — {{ __('Art & Créations') }} — {{ $siteBrand['site_name'] }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $artwork->description), 155) }}">
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Montserrat', sans-serif; background: #fff; color: #111111; }
        .font-serif { font-family: 'Montserrat', serif; }
        /* Champs et boutons du module d'achat */
        .field-input { width: 100%; background: #fff; border: 1.5px solid #D9DED9; border-radius: 12px; padding: 11px 13px; font-size: 14px; color: #111111; }
        .field-input:focus { outline: none; border-color: #EB6E00; box-shadow: 0 0 0 3px rgba(235,110,0,.16); }
        .btn-primary { background: #EB6E00; color: #fff; font-weight: 700; }
        .btn-primary:hover { background: #B85600; }

        .awx { position: relative; max-width: 1240px; margin: 0 auto; padding: 18px clamp(16px, 3vw, 28px) 56px; }
        .awx a:focus-visible, .awx button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        /* Fil d'Ariane */
        .awx-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 12px; margin: 0 0 18px; padding: 0; list-style: none; font-size: 14.5px; color: #333; }
        .awx-crumb li { display: inline-flex; align-items: center; gap: 12px; }
        .awx-crumb li + li::before { content: "›"; color: #333; font-size: 18px; line-height: 1; }
        .awx-crumb a { color: #333; } .awx-crumb a:hover { color: #B85600; }
        .awx-crumb [aria-current] { font-weight: 800; color: #111; text-transform: uppercase; }
        .awx-crumb svg { width: 20px; height: 20px; display: block; }

        .awx-flash { margin: 0 0 16px; padding: 12px 16px; border-radius: 14px; font-size: 14px; }

        /* Haut de fiche : galerie + achat */
        .awx-top { display: grid; grid-template-columns: minmax(0, 1.2fr) minmax(0, 1fr); gap: clamp(22px, 3vw, 40px); align-items: start; }
        .awx-gal { display: grid; grid-template-columns: 96px minmax(0, 1fr); gap: 14px; align-items: start; }
        .awx-gal--solo { grid-template-columns: minmax(0, 1fr); }
        .awx-thumbs { display: flex; flex-direction: column; gap: 12px; max-height: 440px; overflow-y: auto; padding: 3px; scrollbar-width: thin; }
        .awx-thumb { flex: none; width: 86px; height: 86px; padding: 0; border: 3px solid transparent; border-radius: 14px; overflow: hidden; background: #F2F2F2; cursor: pointer; box-shadow: 0 4px 12px rgba(0,0,0,.12); }
        .awx-thumb img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .awx-thumb.is-active { border-color: #EB6E00; }

        .awx-frame { padding: 7px; border-radius: 30px; background: linear-gradient(135deg, #006B3F 0 38%, #fff 38% 62%, #EB6E00 62%); box-shadow: 0 22px 44px -26px rgba(0,0,0,.45); }
        .awx-stage { position: relative; aspect-ratio: 4 / 3.3; border-radius: 24px; overflow: hidden; background: #1d2a22; display: flex; align-items: center; justify-content: center; }
        .awx-stage__bg { position: absolute; inset: -30px; width: calc(100% + 60px); height: calc(100% + 60px); object-fit: cover; filter: blur(26px) saturate(1.1); opacity: .75; }
        .awx-stage__img { position: relative; width: 100%; height: 100%; object-fit: contain; cursor: zoom-in; }
        .awx-stage__img { transition: opacity .2s ease; }
        .awx-stage.is-loading .awx-stage__img { opacity: .45; }
        .awx-stage.is-loading::after { content: ''; position: absolute; z-index: 3; left: 50%; top: 50%; width: 46px; height: 46px; margin: -23px 0 0 -23px; border-radius: 999px; border: 4px solid rgba(255,255,255,.35); border-top-color: #EB6E00; animation: awx-spin .8s linear infinite; }
        @keyframes awx-spin { to { transform: rotate(360deg); } }
        .awx-stage__btn { position: absolute; display: inline-flex; align-items: center; justify-content: center; border: 0; cursor: pointer; }
        .awx-stage__zoom { top: 16px; right: 16px; width: 46px; height: 46px; border-radius: 999px; background: #0B3B26; color: #fff; font-size: 17px; box-shadow: 0 6px 16px rgba(0,0,0,.3); }
        .awx-stage__zoom:hover { background: #006B3F; }
        .awx-stage__nav { top: 50%; width: 44px; height: 44px; margin-top: -22px; border-radius: 999px; background: #fff; color: #111; font-size: 15px; box-shadow: 0 6px 16px rgba(0,0,0,.25); }
        .awx-stage__nav:hover { color: #B85600; }
        .awx-stage__nav--prev { left: 16px; } .awx-stage__nav--next { right: 16px; }
        .awx-stage__count { left: 50%; bottom: 14px; transform: translateX(-50%); gap: 7px; height: 32px; padding: 0 14px; border-radius: 999px; background: rgba(255,255,255,.95); color: #111; font-size: 13px; font-weight: 700; cursor: default; }

        .awx-side { position: relative; padding-top: 4px; }
        .awx-mask { position: absolute; top: -18px; right: -6px; width: 118px; height: auto; color: #EB6E00; opacity: .22; pointer-events: none; }
        .awx-badge { display: inline-flex; align-items: center; height: 34px; padding: 0 18px; border: 2px solid #EB6E00; border-radius: 999px; color: #B85600; font-size: 13px; font-weight: 800; letter-spacing: .04em; text-transform: uppercase; background: #fff; }
        .awx-badge--sold { background: #0B3B26; border-color: #0B3B26; color: #fff; margin-left: 6px; }
        .awx-title { position: relative; margin: 16px 0 0; max-width: calc(100% - 110px); font-size: clamp(36px, 3.2vw + 10px, 60px); font-weight: 900; line-height: 1; letter-spacing: -.01em; color: #006B3F; text-transform: uppercase; overflow-wrap: anywhere; }
        .awx-by { display: flex; align-items: center; gap: 10px; margin: 14px 0 0; font-size: 19px; color: #333; }
        .awx-by i { color: #EB6E00; font-size: 20px; }
        .awx-by a { font-weight: 800; color: #111; } .awx-by a:hover { color: #B85600; }
        .awx-price { margin: 14px 0 0; font-size: clamp(34px, 2vw + 16px, 46px); font-weight: 900; color: #EB6E00; line-height: 1.05; letter-spacing: -.01em; }
        .awx-price small { display: block; margin-top: 4px; font-size: 14px; font-weight: 600; color: #333; letter-spacing: 0; }
        .awx-feats { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin: 20px 0 0; padding: 0; list-style: none; }
        .awx-feats li { display: flex; align-items: center; gap: 12px; min-height: 64px; padding: 10px 14px; border-radius: 14px; background: #fff; border: 1px solid #E3E3E3; box-shadow: 0 6px 16px -10px rgba(0,0,0,.3); font-size: 14.5px; font-weight: 700; line-height: 1.2; color: #111; }
        .awx-feats i { flex: none; font-size: 26px; color: #EB6E00; }
        .awx-feats li:last-child i { color: #006B3F; }
        .awx-feats i, .awx-by i { width: auto; height: auto; margin: 0; border: 0; border-radius: 0; background: none; }
        .awx-feats span { min-width: 0; }
        .awx-buy { margin-top: 18px; }
        .awx-buy #acheter { padding: 0; border: 0; background: transparent; border-radius: 0; }
        .awx-buy #acheter > a.btn-primary, .awx-buy #acheter .btn-primary[value="cinetpay"] { display: flex; width: 100%; justify-content: center; align-items: center; gap: 12px; min-height: 58px; border-radius: 14px; font-size: 19px; font-weight: 800; box-shadow: 0 14px 26px -14px rgba(235,110,0,.85); }
        .awx-acts { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-top: 14px; }
        .awx-fav, .awx-share { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 50px; padding: 0 20px; border-radius: 14px; border: 2px solid #006B3F; background: #fff; color: #006B3F; font-size: 14px; font-weight: 700; cursor: pointer; }
        .awx-fav { width: 76px; padding: 0; font-size: 22px; }
        .awx-fav.is-on { background: #006B3F; color: #fff; }
        .awx-fav:hover, .awx-share:hover { background: #E8F3ED; }
        .awx-fav.is-on:hover { background: #02542C; }

        /* À propos / livraison / détails */
        .awx-mid { position: relative; display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); gap: clamp(22px, 3vw, 36px); margin-top: 44px; align-items: start; }
        .awx-mid::before { content: ""; position: absolute; top: -6px; left: calc(50% - 50vw); width: max(0px, calc(50vw - 50% - 14px)); max-width: 90px; height: 260px; background: url("{{ asset('images/deco/kente.svg') }}") center / 90px auto repeat-y; opacity: .5; pointer-events: none; }
        .awx-h2 { margin: 0; font-size: clamp(24px, 1vw + 18px, 30px); font-weight: 800; color: #006B3F; line-height: 1.15; }
        .awx-h2--bar::after { content: none; display: block; width: 52px; height: 5px; margin-top: 8px; border-radius: 99px; background: #EB6E00; }
        .awx-text { margin: 14px 0 0; font-size: 16.5px; line-height: 1.7; color: #333; white-space: pre-line; }
        .awx-card { border-radius: 18px; background: #fff; border: 1px solid #E3E3E3; box-shadow: 0 12px 30px -22px rgba(0,0,0,.4); }
        .awx-ship { margin-top: 26px; padding: 18px 22px 20px; }
        .awx-card__head { display: flex; align-items: center; gap: 14px; }
        .awx-card__head i { font-size: 26px; color: #EB6E00; }
        .awx-ship__grid { display: grid; grid-template-columns: minmax(0, 1.35fr); grid-auto-flow: column; grid-auto-columns: minmax(0, 1fr); margin-top: 14px; }
        .awx-ship__grid > div { display: flex; gap: 12px; padding: 4px 16px; border-left: 1px solid #E3E3E3; font-size: 13.5px; line-height: 1.4; color: #333; }
        .awx-ship__grid > div:first-child { padding-left: 0; border-left: 0; }
        .awx-ship__grid i { flex: none; margin-top: 2px; font-size: 24px; color: #EB6E00; }
        .awx-ship__grid > div:last-child i { color: #EB6E00; }
        .awx-ship__grid b { display: block; margin-bottom: 2px; font-size: 14.5px; color: #111; }
        .awx-specs { padding: 18px 22px 10px; }
        .awx-specs dl { margin: 12px 0 0; }
        .awx-specs dl > div { display: grid; grid-template-columns: 26px minmax(0, .85fr) minmax(0, 1.25fr); gap: 10px; align-items: center; padding: 9px 0; border-top: 1px solid #E8E8E8; font-size: 14.5px; }
        .awx-specs dl > div:first-child { border-top: 0; }
        .awx-specs dl i { color: #EB6E00; font-size: 16px; text-align: center; }
        .awx-specs dt { color: #333; } .awx-specs dd { margin: 0; font-weight: 700; color: #111; overflow-wrap: anywhere; }

        /* Bandeau de l'artiste */
        .awx-artist { position: relative; display: grid; grid-template-columns: 160px minmax(0, 1fr); gap: 28px; align-items: center; margin-top: 44px; padding: 22px 28px; border-radius: 22px; overflow: hidden; background: linear-gradient(100deg, #02542C 0%, #006B3F 55%, #0B7A49 100%); color: #fff; }
        .awx-artist__deco { position: absolute; top: 0; right: 0; bottom: 0; width: 34%; height: 100%; object-fit: cover; -webkit-mask-image: linear-gradient(90deg, transparent, #000 45%); mask-image: linear-gradient(90deg, transparent, #000 45%); pointer-events: none; }
        .awx-artist__photo { position: relative; width: 160px; height: 160px; border-radius: 999px; border: 5px solid #fff; object-fit: cover; background: #E8F3ED; color: #EB6E00; display: flex; align-items: center; justify-content: center; font-size: 46px; box-shadow: 0 10px 24px rgba(0,0,0,.25); }
        .awx-artist__body { position: relative; max-width: 640px; }
        .awx-artist__name { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 16px; margin: 0; font-size: clamp(26px, 1.4vw + 16px, 36px); font-weight: 800; line-height: 1.1; }
        .awx-artist__pill { display: inline-flex; align-items: center; height: 28px; padding: 0 14px; border-radius: 999px; background: #EB6E00; font-size: 13px; font-weight: 700; }
        .awx-artist__bio { margin: 10px 0 0; font-size: 14.5px; line-height: 1.55; color: rgba(255,255,255,.94); }
        .awx-artist__btns { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 16px; }
        .awx-btn { display: inline-flex; align-items: center; gap: 10px; height: 44px; padding: 0 22px; border-radius: 999px; font-size: 14.5px; font-weight: 700; }
        .awx-btn--white { background: #fff; color: #111; } .awx-btn--white:hover { color: #B85600; }
        .awx-btn--line { border: 2px solid #fff; color: #fff; } .awx-btn--line:hover { background: rgba(255,255,255,.12); }

        /* Autres œuvres */
        .awx-more { position: relative; margin-top: 44px; }
        .awx-more__title { display: flex; align-items: center; gap: 12px; margin: 0; font-size: clamp(24px, 1vw + 18px, 30px); font-weight: 800; color: #111; }
        .awx-more__title svg { width: 44px; height: auto; flex: none; }
        .awx-more__wrap { position: relative; margin-top: 20px; padding: 0 56px; }
        .awx-more__row { display: flex; gap: 22px; overflow-x: auto; scroll-snap-type: x mandatory; scrollbar-width: none; padding: 4px 4px 18px; max-width: 880px; }
        .awx-more__row::-webkit-scrollbar { display: none; }
        .awx-work { flex: 0 0 258px; scroll-snap-align: start; display: block; border-radius: 16px; overflow: hidden; background: #fff; border: 1px solid #E3E3E3; box-shadow: 0 12px 24px -18px rgba(0,0,0,.45); transition: transform .15s ease, box-shadow .15s ease; }
        .awx-work:hover { transform: translateY(-3px); box-shadow: 0 18px 30px -18px rgba(0,0,0,.5); }
        .awx-work__img { display: flex; align-items: center; justify-content: center; aspect-ratio: 16 / 11; background: #F2F2F2; overflow: hidden; }
        .awx-work__img img { width: 100%; height: 100%; object-fit: cover; }
        .awx-work__body { display: flex; align-items: center; gap: 10px; padding: 12px 16px 14px; }
        .awx-work__txt { flex: 1; min-width: 0; }
        .awx-work__txt b { display: block; font-size: 15px; font-weight: 800; color: #111; text-transform: uppercase; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .awx-work__txt span { display: block; margin-top: 2px; font-size: 17px; font-weight: 800; color: #EB6E00; }
        .awx-work__go { flex: none; width: 40px; height: 40px; border-radius: 999px; background: #EB6E00; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 15px; }
        .awx-more__nav { position: absolute; top: 50%; margin-top: -30px; width: 40px; height: 40px; border-radius: 999px; border: 0; background: #fff; color: #111; box-shadow: 0 6px 16px rgba(0,0,0,.2); cursor: pointer; }
        .awx-more__nav:hover { color: #B85600; }
        .awx-more__nav--prev { left: 0; } .awx-more__nav--next { left: min(calc(100% - 40px), 952px); }
        .awx-palms { position: absolute; right: 0; bottom: 10px; width: 250px; height: auto; color: #EB6E00; opacity: .2; pointer-events: none; }

        @media (max-width: 1279px) { .awx-mask, .awx-palms, .awx-mid::before { display: none; } .awx-title { max-width: none; } }
        @media (max-width: 1023px) {
            .awx-top, .awx-mid { grid-template-columns: minmax(0, 1fr); }
            .awx-artist__deco { opacity: .35; width: 50%; }
        }
        @media (max-width: 767px) {
            .awx-gal { grid-template-columns: minmax(0, 1fr); }
            .awx-thumbs { order: 2; flex-direction: row; max-height: none; overflow-x: auto; overflow-y: hidden; }
            .awx-thumb { width: 68px; height: 68px; }
            .awx-feats { gap: 8px; }
            .awx-feats li { flex-direction: column; justify-content: center; gap: 6px; padding: 10px 6px; text-align: center; font-size: 12.5px; }
            .awx-feats i { font-size: 22px; }
            .awx-ship__grid { grid-template-columns: minmax(0, 1fr); grid-auto-flow: row; gap: 12px; }
            .awx-ship__grid > div { padding: 0; border-left: 0; }
            .awx-artist { grid-template-columns: minmax(0, 1fr); justify-items: start; padding: 22px 20px; }
            .awx-artist__photo { width: 104px; height: 104px; font-size: 32px; }
            .awx-artist__deco { display: none; }
            .awx-more__wrap { padding: 0; }
            .awx-more__nav { display: none; }
            .awx-work { flex-basis: 78%; }
            .awx-crumb { font-size: 13.5px; }
        }
    </style>
    @include('partials.detail-theme')
    @include('partials.booking-page-theme')
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
</head>
<body class="dx text-[#0E3B2A]">
    @include('partials.page-background')
    @include('partials.public-top-nav')
@php
    $fmt = fn (int $x) => number_format($x, 0, ',', ' ').' FCFA';
    $images = collect($artwork->images ?? [])->filter()->values();
    $profile = $artwork->provider ? \App\Models\ArtistProfile::forProvider($artwork->provider) : null;
    $dims = $artwork->width_cm ? (float) $artwork->width_cm.' × '.(float) $artwork->height_cm.($artwork->depth_cm ? ' × '.(float) $artwork->depth_cm : '').' cm' : $artwork->dimensions;
    $editions = $artwork->editions()->where('is_active', true)->get();
    $sold = $artwork->status === \App\Models\Artwork::STATUS_SOLD;
    $more = \App\Models\Artwork::where('provider_id', $artwork->provider_id)->whereKeyNot($artwork->id)
        ->whereIn('status', [\App\Models\Artwork::STATUS_PUBLISHED, \App\Models\Artwork::STATUS_SOLD])->latest()->take(4)->get();
    $delivery = $profile ? $profile->deliveryOptions($artwork) : [];
    $catName = $artwork->category?->localized('name');
    $copies = $artwork->stock_quantity > 1 ? trans_choice(':count exemplaire|:count exemplaires', $artwork->stock_quantity) : __('Original, pièce unique');
    $bandImg = $images[1] ?? $images[0] ?? null;
@endphp

<main class="awx">
    <nav aria-label="{{ __('Fil d\'Ariane') }}">
        <ol class="awx-crumb">
            <li><a href="{{ url('/') }}" aria-label="{{ __('Accueil') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M10 21v-6h4v6"/></svg></a></li>
            <li><a href="{{ route('art.index') }}">{{ __('Art & Créations') }}</a></li>
            @if($catName)<li><span>{{ $catName }}</span></li>@endif
            <li><span aria-current="page">{{ $artwork->title }}</span></li>
        </ol>
    </nav>

    @if(session('success'))<p class="awx-flash bg-emerald-50 border border-emerald-200 text-emerald-800"><i class="fas fa-circle-check mr-1" aria-hidden="true"></i>{{ session('success') }}</p>@endif
    @if(session('error'))<p class="awx-flash bg-rose-50 border border-rose-200 text-rose-800"><i class="fas fa-circle-exclamation mr-1" aria-hidden="true"></i>{{ session('error') }}</p>@endif

    <div class="awx-top">
        {{-- Galerie --}}
        <div class="awx-gal {{ $images->count() > 1 ? '' : 'awx-gal--solo' }}">
            @if($images->count() > 1)
                <div class="awx-thumbs" id="artwork-thumbs">
                    @foreach($images as $i => $img)
                        <button type="button" class="awx-thumb artwork-thumb {{ $i === 0 ? 'is-active' : '' }}" data-thumb-src="{{ $img }}" aria-label="{{ __('Photo :n', ['n' => $i + 1]) }}"><img src="{{ $img }}" alt="" loading="lazy"></button>
                    @endforeach
                </div>
            @endif
            <div class="awx-frame">
                <div class="awx-stage">
                    @if($images->isNotEmpty())
                        <img class="awx-stage__bg" id="artwork-main-bg" src="{{ $images[0] }}" alt="" aria-hidden="true">
                        <img class="awx-stage__img" id="artwork-main-image" src="{{ $images[0] }}" alt="{{ $artwork->title }}">
                        <button type="button" class="awx-stage__btn awx-stage__zoom" id="aw-zoom" aria-label="{{ __('Agrandir la photo') }}"><i class="fas fa-expand" aria-hidden="true"></i></button>
                        @if($images->count() > 1)
                            <button type="button" class="awx-stage__btn awx-stage__nav awx-stage__nav--prev" data-aw-step="-1" aria-label="{{ __('Photo précédente') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
                            <button type="button" class="awx-stage__btn awx-stage__nav awx-stage__nav--next" data-aw-step="1" aria-label="{{ __('Photo suivante') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
                            <span class="awx-stage__btn awx-stage__count"><i class="fas fa-expand" aria-hidden="true"></i><span><span id="aw-count">1</span> / {{ $images->count() }}</span></span>
                        @endif
                    @else
                        <i class="fas fa-palette text-5xl text-[#EB6E00]" aria-hidden="true"></i>
                    @endif
                </div>
            </div>
        </div>

        {{-- Informations et achat --}}
        <div class="awx-side">
            <svg class="awx-mask" viewBox="0 0 120 170" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M60 4C30 4 12 28 12 64c0 34 14 62 30 84 8 11 13 18 18 18s10-7 18-18c16-22 30-50 30-84C108 28 90 4 60 4Z"/>
                <path d="M24 34c10-8 22-12 36-12s26 4 36 12M20 48h80"/>
                <path d="M28 70c8-7 18-7 26 0M66 70c8-7 18-7 26 0"/><path d="M32 74c6 4 14 4 20 0M68 74c6 4 14 4 20 0"/>
                <path d="M60 64v38M52 104c4 4 12 4 16 0"/><path d="M44 124c10 7 22 7 32 0M48 132h24"/>
                <path d="M20 92l12 6M100 92l-12 6M24 108l10 4M96 108l-10 4"/>
            </svg>
            <span class="awx-badge">{{ $catName ?: __('Œuvre d\'art') }}</span>@if($sold)<span class="awx-badge awx-badge--sold">{{ __('Vendue') }}</span>@endif
            <h1 class="awx-title">{{ $artwork->title }}</h1>
            @if($profile)
                <p class="awx-by"><i class="fas fa-location-dot" aria-hidden="true"></i><span>{{ __('Par') }} <a href="{{ route('artist.show', $profile->slug) }}">{{ $profile->display_name }}</a>@if($profile->city) – {{ $profile->city }}@endif</span></p>
            @endif
            <p class="awx-price">{{ $fmt((int) $artwork->price_xof) }}@if($editions->isNotEmpty())<small>{{ __('tirages dès :a', ['a' => $fmt((int) $editions->min('price_xof'))]) }}</small>@endif</p>

            <ul class="awx-feats">
                <li><i class="far fa-gem" aria-hidden="true"></i><span>{{ $editions->isNotEmpty() ? __('Éditions limitées') : ($artwork->stock_quantity > 1 ? $copies : __('Pièce unique')) }}</span></li>
                <li><i class="far fa-hand" aria-hidden="true"></i><span>{{ $artwork->medium ? \Illuminate\Support\Str::limit($artwork->medium, 30) : __('Fait main') }}</span></li>
                <li><i class="fas fa-award" aria-hidden="true"></i><span>{{ __('Authenticité certifiée') }}</span></li>
            </ul>

            <div class="awx-buy">
                @include('art-marketplace._buy', ['artwork' => $artwork])
            </div>
            <div class="awx-acts">
                @if($profile)
                    @include('partials.place-card-fav', ['providerId' => $artwork->provider_id, 'name' => $profile->display_name, 'favClass' => 'awx-fav'])
                @endif
                @include('art-marketplace._wall', ['artwork' => $artwork])
            </div>
        </div>
    </div>

    {{-- À propos, livraison et fiche technique --}}
    <div class="awx-mid">
        <div class="min-w-0">
            <h2 class="awx-h2 awx-h2--bar">{{ __('À propos de l\'œuvre') }}</h2>
            @if($artwork->description)
                <p class="awx-text">{{ $artwork->description }}</p>
            @elseif($profile?->tagline)
                <p class="awx-text">{{ $profile->tagline }}</p>
            @endif

            <section class="awx-card awx-ship" aria-labelledby="awx-ship-title">
                <div class="awx-card__head"><i class="fas fa-truck-fast" aria-hidden="true"></i><h2 class="awx-h2" id="awx-ship-title">{{ __('Livraison et retours') }}</h2></div>
                <div class="awx-ship__grid">
                    <div><i class="fas fa-box-open" aria-hidden="true"></i><span><b>{{ __('Livraison') }}</b>
                        @forelse($delivery as $key => $opt)
                            {{ \Illuminate\Support\Str::before($opt['label'], ' — ') }} : {{ $opt['fee'] ? $fmt($opt['fee']) : __('Gratuit') }}@if($key === 'pickup' && $profile?->pickup_address) ({{ $profile->pickup_address }})@endif<br>
                        @empty
                            {{ __('Selon l\'adresse de livraison') }}<br>
                        @endforelse
                        <small>{{ __('Assurance transport') }} : {{ __(':p % de la valeur, en option', ['p' => rtrim(rtrim(number_format((float) ($profile?->insurance_percent ?? 2), 2, ',', ''), '0'), ',')]) }}</small>
                    </span></div>
                    @if($profile?->returns_accepted)
                        <div><i class="fas fa-rotate" aria-hidden="true"></i><span><b>{{ __('Retour sous :n jours', ['n' => \App\Models\ArtworkOrder::RETURN_DAYS]) }}</b>{{ __('après réception, œuvre dans son état d\'origine') }}</span></div>
                    @endif
                    <div><i class="fas fa-shield-halved" aria-hidden="true"></i><span><b>{{ __('Paiement protégé') }}</b>{{ __('L\'artiste est payé après la réception') }}</span></div>
                </div>
            </section>
        </div>

        <section class="awx-card awx-specs" aria-labelledby="awx-specs-title">
            <div class="awx-card__head"><i class="far fa-rectangle-list" aria-hidden="true"></i><h2 class="awx-h2" id="awx-specs-title">{{ __('Détails de l\'œuvre') }}</h2></div>
            <dl>
                @if($profile)<div><i class="far fa-user" aria-hidden="true"></i><dt>{{ __('Artiste') }}</dt><dd>{{ $profile->display_name }}</dd></div>@endif
                @if($catName)<div><i class="fas fa-tag" aria-hidden="true"></i><dt>{{ __('Catégorie') }}</dt><dd>{{ $catName }}</dd></div>@endif
                @if($artwork->medium)<div><i class="fas fa-layer-group" aria-hidden="true"></i><dt>{{ __('Technique') }}</dt><dd>{{ $artwork->medium }}</dd></div>@endif
                @if($dims)<div><i class="fas fa-ruler-combined" aria-hidden="true"></i><dt>{{ __('Dimensions') }}</dt><dd>{{ $dims }}</dd></div>@endif
                @if($artwork->year_created)<div><i class="far fa-calendar" aria-hidden="true"></i><dt>{{ __('Année') }}</dt><dd>{{ $artwork->year_created }}</dd></div>@endif
                <div><i class="far fa-clone" aria-hidden="true"></i><dt>{{ __('Exemplaires') }}</dt><dd>{{ $copies }}@if($editions->isNotEmpty()) · {{ trans_choice(':count édition limitée|:count éditions limitées', $editions->count()) }}@endif</dd></div>
                <div><i class="fas fa-certificate" aria-hidden="true"></i><dt>{{ __('Authenticité') }}</dt><dd>{{ __('Certificat numéroté, vérifiable en ligne') }}</dd></div>
            </dl>
        </section>
    </div>

    @if($profile)
        <section class="awx-artist" aria-labelledby="awx-artist-name">
            @if($bandImg)<img class="awx-artist__deco" src="{{ $bandImg }}" alt="" aria-hidden="true" loading="lazy">@endif
            @if($profile->photo || $artwork->provider?->logo_url)
                <img src="{{ $profile->photo ?: $artwork->provider->logo_url }}" alt="{{ $profile->display_name }}" class="awx-artist__photo">
            @else
                <span class="awx-artist__photo"><i class="fas fa-palette" aria-hidden="true"></i></span>
            @endif
            <div class="awx-artist__body">
                <h2 class="awx-artist__name" id="awx-artist-name">{{ $profile->display_name }} <span class="awx-artist__pill">{{ __('Artiste') }}@if($profile->city) – {{ $profile->city }}@endif</span></h2>
                @if($profile->bio)
                    <p class="awx-artist__bio">{{ \Illuminate\Support\Str::limit($profile->bio, 300) }}</p>
                @elseif($profile->tagline)
                    <p class="awx-artist__bio">{{ $profile->tagline }}</p>
                @endif
                <div class="awx-artist__btns">
                    <a href="{{ route('artist.show', $profile->slug) }}" class="awx-btn awx-btn--white">{{ __('Voir la page de l\'artiste') }}<i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                    @if($profile->accepts_commissions)<a href="{{ route('artist.commission', $profile->slug) }}" class="awx-btn awx-btn--line"><i class="far fa-comment-dots" aria-hidden="true"></i>{{ __('Commande sur mesure') }}</a>@endif
                </div>
            </div>
        </section>
    @endif

    @if($more->isNotEmpty())
        <section class="awx-more" aria-labelledby="awx-more-title">
            <h2 class="awx-more__title" id="awx-more-title"><svg viewBox="0 0 48 20" aria-hidden="true"><path d="M2 14C12 4 26 2 46 6 30 6 18 9 8 18Z" fill="#EB6E00"/><path d="M10 18c8-6 18-8 30-7-11 2-19 4-26 9Z" fill="#EB6E00" opacity=".6"/></svg>{{ __('Autres œuvres de l\'artiste') }}</h2>
            <div class="awx-more__wrap">
                <button type="button" class="awx-more__nav awx-more__nav--prev" data-more-step="-1" aria-label="{{ __('Œuvres précédentes') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
                <div class="awx-more__row" id="awx-more-row">
                    @foreach($more as $w)
                        <a href="{{ route('art.show', $w->slug) }}" class="awx-work">
                            <span class="awx-work__img">@if($w->images[0] ?? null)<img src="{{ $w->images[0] }}" alt="{{ $w->title }}" loading="lazy">@else<i class="fas fa-palette text-2xl text-[#EB6E00]" aria-hidden="true"></i>@endif</span>
                            <span class="awx-work__body">
                                <span class="awx-work__txt"><b>{{ $w->title }}</b><span>{{ $w->status === \App\Models\Artwork::STATUS_SOLD ? __('Vendue') : $fmt((int) $w->price_xof) }}</span></span>
                                <span class="awx-work__go" aria-hidden="true"><i class="fas fa-cart-shopping"></i></span>
                            </span>
                        </a>
                    @endforeach
                </div>
                <button type="button" class="awx-more__nav awx-more__nav--next" data-more-step="1" aria-label="{{ __('Œuvres suivantes') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
            </div>
            <svg class="awx-palms" viewBox="0 0 260 200" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M70 196c4-50 8-90 22-128"/><path d="M92 68c-14-14-36-18-54-10 18 0 32 6 42 16M92 68c4-20 20-34 40-36-14 8-24 18-30 32M92 68c18-10 40-8 54 6-18-4-34-2-48 4M92 68c-22-2-40 10-48 28 12-12 28-20 44-22"/>
                <path d="M200 196c-2-44-6-80-18-112"/><path d="M182 84c12-14 32-18 50-10-16 0-30 6-40 16M182 84c-4-18-18-30-36-32 12 8 22 18 26 30M182 84c-16-8-36-6-48 6 16-4 30-2 42 4"/>
                <path d="M110 196v-34M170 196v-34M100 164l40-32 40 32Z"/><path d="M114 164v32M166 164v32M128 196v-22h24v22"/>
                <path d="M10 196h240"/>
            </svg>
        </section>
    @endif
</main>

<div class="tp-lb" id="tp-lb" role="dialog" aria-modal="true" aria-label="{{ __('Photos de l\'œuvre') }}">
    <button type="button" data-lb-close style="top:16px;right:16px" aria-label="{{ __('Fermer') }}"><i class="fas fa-xmark"></i></button>
    <button type="button" data-lb-step="-1" style="left:16px;top:50%" aria-label="{{ __('Photo précédente') }}"><i class="fas fa-chevron-left"></i></button>
    <img src="" alt="{{ $artwork->title }}">
    <button type="button" data-lb-step="1" style="right:16px;top:50%" aria-label="{{ __('Photo suivante') }}"><i class="fas fa-chevron-right"></i></button>
</div>

@include('partials.homepage-footer')
@include('partials.place-card-script')
<script>
(function () {
    const photos = @json($images);
    const main = document.getElementById('artwork-main-image');
    if (!main || !photos.length) return;
    const bg = document.getElementById('artwork-main-bg');
    const thumbs = Array.from(document.querySelectorAll('.artwork-thumb'));
    const count = document.getElementById('aw-count');
    let at = 0;
    // Les images reçoivent des versions allégées (srcset /img/…) côté serveur : changer seulement « src »
    // ne suffit pas, le navigateur garde le srcset de la 1re photo. On reprend le srcset de la miniature.
    const stage = main.closest('.awx-stage');
    function setPhoto(img, k, sizes) {
        const t = thumbs[k]?.querySelector('img');
        if (t && t.getAttribute('srcset')) {
            if (sizes) img.sizes = sizes;
            img.srcset = t.getAttribute('srcset');
            img.src = t.getAttribute('src');
        } else {
            img.removeAttribute('srcset');
            img.src = photos[k];
        }
    }
    let loadTimer;
    const done = () => { clearTimeout(loadTimer); stage?.classList.remove('is-loading'); };
    main.addEventListener('load', done);
    main.addEventListener('error', done);
    function show(i) {
        const prev = at;
        at = (i + photos.length) % photos.length;
        if (at !== prev) {
            stage?.classList.add('is-loading');
            clearTimeout(loadTimer);
            loadTimer = setTimeout(done, 15000);
            setPhoto(main, at);
            if (bg) setPhoto(bg, at);
        }
        if (count) count.textContent = at + 1;
        thumbs.forEach((t, k) => t.classList.toggle('is-active', k === at));
        thumbs[at]?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
    }
    thumbs.forEach((t, k) => t.addEventListener('click', () => show(k)));
    document.querySelectorAll('[data-aw-step]').forEach(b => b.addEventListener('click', () => show(at + (+b.dataset.awStep))));
    const lb = document.getElementById('tp-lb'), lbImg = lb.querySelector('img');
    const open = () => { setPhoto(lbImg, at, '100vw'); lb.classList.add('is-open'); lb.querySelector('[data-lb-close]').focus(); };
    main.addEventListener('click', open);
    document.getElementById('aw-zoom')?.addEventListener('click', open);
    lb.querySelector('[data-lb-close]').addEventListener('click', () => lb.classList.remove('is-open'));
    lb.querySelectorAll('[data-lb-step]').forEach(b => b.addEventListener('click', () => { show(at + (+b.dataset.lbStep)); setPhoto(lbImg, at, '100vw'); }));
    lb.addEventListener('click', e => { if (e.target === lb) lb.classList.remove('is-open'); });
    document.addEventListener('keydown', e => {
        if (!lb.classList.contains('is-open')) return;
        if (e.key === 'Escape') lb.classList.remove('is-open');
        if (e.key === 'ArrowLeft') { show(at - 1); setPhoto(lbImg, at, '100vw'); }
        if (e.key === 'ArrowRight') { show(at + 1); setPhoto(lbImg, at, '100vw'); }
    });
})();
(function () {
    const row = document.getElementById('awx-more-row');
    if (!row) return;
    const navs = document.querySelectorAll('[data-more-step]');
    const sync = () => { const over = row.scrollWidth > row.clientWidth + 4; navs.forEach(n => n.hidden = !over); };
    navs.forEach(n => n.addEventListener('click', () => row.scrollBy({ left: (+n.dataset.moreStep) * 280, behavior: 'smooth' })));
    sync(); window.addEventListener('resize', sync);
})();
</script>
</body>
</html>
