<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="scroll-smooth overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if(!empty($siteBrand['favicon_url']))
        <link rel="icon" href="{{ $siteBrand['favicon_url'] }}" type="image/png">
    @endif
    <title>{{ $siteBrand['site_name'] }} — {{ __('Magazine Culturel & Touristique Premium') }}</title>
    @include('partials.share-meta', [
        'title' => $siteBrand['site_name'].' — '.__('Tourisme, culture et patrimoine de Côte d\'Ivoire'),
        'description' => $siteBrand['site_description'] ?: __('Découvrez la Côte d\'Ivoire à travers ses richesses culturelles, touristiques et patrimoniales. Grand reportage, adresses choisies, art de vivre ivoirien.'),
        'image' => 'images/og-home.jpg',
        'url' => route('home'),
    ])
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
        @include('partials.icon-styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
        <style>
        * { box-sizing: border-box; }

        /* ── Typography ─────────────────────────────────────── */
        .font-serif   { font-family: 'Montserrat', Georgia, serif; }
        .font-elegant { font-family: 'Montserrat', Georgia, serif; }

        /* ── Hero background ─────────────────────────────────── */
        .hero-bg {
            background-image:
                linear-gradient(rgba(14,59,42, 0.74), rgba(14,59,42, 0.74)),
                url('/images/hero-bg.jpg');
            background-size: cover;
            background-position: center 30%;
        }
        /* Fallback when no image */
        .hero-bg-fallback {
            background: #ffffff;
            position: relative;
            overflow: hidden;
        }
        .hero-bg-fallback::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(transparent, transparent),
                        linear-gradient(transparent, transparent);
            pointer-events: none;
        }
        .hero-bg-fallback::after {
            content: '';
            position: absolute;
            inset: 0;
            background-image:
                linear-gradient(rgba(235,110,0, 0.01), rgba(235,110,0, 0.01)),
                linear-gradient(rgba(235,110,0, 0.01), rgba(235,110,0, 0.01));
            pointer-events: none;
        }
        .hero-viewport { min-height: auto; }
        #hero.hero-bg-fallback,
        #hero .hero-viewport {
            min-height: auto !important;
        }
        #hero > .hero-viewport {
            display: block;
        }
        #hero-bg-carousel.hero-viewport {
            position: relative;
            inset: auto;
            width: 100%;
            height: auto;
            min-height: 0;
            aspect-ratio: 16 / 8.5;
        }
        #hero-bg-carousel .hero-bg-layer,
        #hero-bg-carousel picture,
        #hero-bg-carousel img,
        #hero-bg-carousel video {
            height: 100%;
            object-fit: cover;
        }
        #hero-bg-carousel img   { object-position: 52% 42%; }
        #hero-bg-carousel video { object-position: center center; }
        #hero-bg-carousel .hero-bg-layer { background:#C3DACD; }
        #hero .hero-editorial-content {
            display: block;
            flex: none;
            align-items: flex-start;
        }
        #hero .hero-editorial-copy {
            max-width: 100%;
            padding-top: 1.25rem;
            padding-bottom: 2.25rem;
        }
        #hero .hero-bg-controls { bottom: 0.9rem; }
        #hero .hero-scroll-indicator { display: none; }

        @media (max-width: 639px) {
            #hero-bg-carousel.hero-viewport { aspect-ratio: 16 / 8.5; }
        }
        @media (min-width: 640px) and (max-width: 1023px) {
            #hero-bg-carousel.hero-viewport { aspect-ratio: 16 / 8; }
            #hero-bg-carousel img { object-position: 54% 40%; }
            #hero .hero-editorial-copy {
                padding-top: 1.75rem;
                padding-bottom: 2.75rem;
                max-width: min(92%, 44rem);
            }
            #hero .hero-bg-controls { bottom: 1rem; }
        }
        @media (min-width: 1024px) and (max-width: 1439px) {
            #hero-bg-carousel.hero-viewport { aspect-ratio: 16 / 7; }
            #hero-bg-carousel img { object-position: 50% 42%; }
            #hero .hero-editorial-copy {
                max-width: min(92vw, 48rem);
                padding-top: 2rem;
                padding-bottom: 3.25rem;
            }
            #hero .hero-bg-controls { bottom: 1.25rem; }
        }
        @media (min-width: 1440px) {
            #hero-bg-carousel.hero-viewport { aspect-ratio: 16 / 6.4; }
            #hero-bg-carousel img { object-position: center center; }
            #hero .hero-editorial-copy {
                max-width: 52rem;
                padding-top: 2.25rem;
                padding-bottom: 3.5rem;
            }
            #hero .hero-bg-controls { bottom: 1.5rem; }
        }
        /* Téléphone/petite tablette tenus en paysage : la fenêtre est courte
           en hauteur, donc un ratio pensé pour du portrait (16/8.5 etc.)
           donne un hero bien trop haut par rapport à l'écran visible. On
           réduit le ratio spécifiquement dans ce cas (après les règles par
           largeur ci-dessus, pour les surclasser à égalité de spécificité
           quand les deux s'appliquent). */
        @media (max-height: 500px) and (orientation: landscape) {
            #hero-bg-carousel.hero-viewport { aspect-ratio: 16 / 5; }
        }

        /* ── Scrollbar ───────────────────────────────────────── */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background:#C3DACD; }
        ::-webkit-scrollbar-thumb { background: #EB6E00; border-radius: 3px; }

        /* ── Gold line decoration ────────────────────────────── */
        .gold-line::after {
            content: '';
            display: block;
            width: 60px;
            height: 2px;
            background: #EB6E00;
            margin-top: 12px;
        }
        .gold-line-center::after { margin-left: auto; margin-right: auto; }

        /* ── Card hover effect ───────────────────────────────── */
        .article-card:hover .article-img { transform: scale(1.05); }
        .article-img { transition: transform .6s ease; }
        /* « À la une » : les cartes ont un cadre blanc (ui-kit) — marge intérieure pour que
           le texte ne touche pas la bordure, image arrondie à l'intérieur du cadre. */
        #articles .article-card { padding: 12px 12px 14px; border-radius: 16px; }
        #articles .article-card > .relative:first-child { border-radius: 10px; }

        /* ── Animate on scroll ───────────────────────────────── */
        .reveal { opacity: 0; transform: translateY(28px); transition: opacity .7s ease, transform .7s ease; }
        .reveal.visible { opacity: 1; transform: translateY(0); }

        /* ── Mobile menu ─────────────────────────────────────── */
        #mobile-menu { display: none; }
        #mobile-menu.open { display: block; animation: slideDown .3s ease; }

        /* ── Partners horizontal carousel ────────────────────── */
        .partners-marquee {
            position: relative;
            overflow: hidden;
            padding-block: 10px 18px; /* place pour le soulèvement et l'ombre des cartes au survol */
        }
        .partners-track {
            display: flex;
            width: max-content;
            gap: 1rem;
            animation: partnersScroll 28s linear infinite;
            will-change: transform;
        }
        .partners-marquee:hover .partners-track {
            animation-play-state: paused;
        }
        .ti-partner { width: 240px; flex-shrink: 0; }
        @keyframes partnersScroll {
            from { transform: translateX(0); }
            to { transform: translateX(-50%); }
        }
        @media (max-width: 640px) {
            .partners-track { animation-duration: 16s; gap: 10px; }
            /* Section et cartes plus compactes sur mobile (elles prenaient presque tout l'écran). */
            #partenaires { padding-top: 28px; padding-bottom: 28px; }
            #partenaires .text-center.mb-12 { margin-bottom: 14px; }
            #partenaires .text-center h2 { font-size: 22px; margin-bottom: 6px; }
            #partenaires .text-center p.text-xl { font-size: 14px; line-height: 1.4; }
            #partenaires .text-center p.mb-3 { margin-bottom: 4px; font-size: 11px; }
            #partenaires .ti-partner { width: 128px; gap: 6px; padding: 10px 10px 9px; border-radius: 14px; }
            #partenaires .ti-partner__mono { width: 30px; height: 30px; border-radius: 9px; font-size: 11px; }
            #partenaires .ti-partner__logo { height: 32px; }
            #partenaires .ti-partner__name { min-height: 0; font-size: 12px; line-height: 1.25; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            #partenaires .ti-partner__type { height: 18px; padding: 0 6px; gap: 4px; font-size: 8.5px; }
            #partenaires .ti-partner__type i { font-size: 8px; }
            #partenaires .ti-partner__visit { font-size: 10.5px; gap: 4px; }
            #partenaires .ti-partner__visit i { font-size: 9px; }
        }

        /* ── Featured section title (special design) ───────── */
        .featured-title-wrap {
            position: relative;
            display: flex;
            align-items: center;
            gap: 0.9rem;
        }
        .featured-title-line {
            flex: 1;
            height: 1px;
            background: rgba(235,110,0, 0.23);
        }
        .featured-title-line.reverse {
            background: rgba(235,110,0, 0.23);
        }
        .featured-title-badge {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            padding: 0.55rem 1.2rem;
            border-radius: 9999px;
            border: 1px solid rgba(235,110,0,0.38);
            background:
                linear-gradient(rgba(255,255,255, 0.11), rgba(255,255,255, 0.11)),
                rgba(255, 255, 255,0.84);
            box-shadow: 0 10px 24px rgba(14,59,42,0.26), inset 0 1px 0 rgba(255,255,255,0.08);
            backdrop-filter: blur(8px);
        }
        .featured-title-dot {
            width: 0.42rem;
            height: 0.42rem;
            border-radius: 9999px;
            background: #EB6E00;
            box-shadow: 0 0 10px rgba(235,110,0,0.65);
        }
        .featured-title-text {
            font-family: 'Montserrat', Georgia, serif;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.25em;
            text-transform: uppercase;
            color: #FFFFFF;
        }

        /* Section Annuaire : onglets « secteur » (le pont de thème clair réécrit les
           couleurs de texte, l'état actif est donc fixé explicitement ici). */
        [data-annuaire-panel][hidden] { display: none !important; }
        .annuaire-tab { width: 100%; cursor: pointer; }
        .annuaire-tab.is-active { background: #E6F0EA; }
        .annuaire-tab.is-active .annuaire-tab-icon { border-color: #8AA99B; background: #ffffff; }
        .annuaire-tab.is-active .annuaire-tab-label { color: #111111 !important; }
        .annuaire-tab.is-active .annuaire-tab-chevron { opacity: 1; transform: none; color: #EB6E00; }
        /* Secteurs aux couleurs du logo (coucher de soleil, soleil, palmier, lagune, anneau doré, mer, brun du texte) */
        .annuaire-tab { --c: #B85600; --t: #E6F0EA; }
        .annuaire-tab[data-annuaire-tab="hotels"] { --c: #EB6E00; --t: #E6F0EA; }
        .annuaire-tab[data-annuaire-tab="restaurants"] { --c: #EB6E00; --t: #E6F0EA; }
        .annuaire-tab[data-annuaire-tab="sites-touristiques"] { --c: #006B3F; --t: #E6F0EA; }
        .annuaire-tab[data-annuaire-tab="agences-voyages"] { --c: #006B3F; --t: #E6F0EA; }
        .annuaire-tab[data-annuaire-tab="loisirs-culture"] { --c: #EB6E00; --t: #E6F0EA; }
        .annuaire-tab[data-annuaire-tab="transports"] { --c: #006B3F; --t: #e6f0f5; }
        #annuaire-tabs .annuaire-tab .annuaire-tab-icon { width: 36px; height: 36px; border-radius: 12px; background: var(--t) !important; border: 1px solid color-mix(in srgb, var(--c) 22%, transparent) !important; transition: background .2s ease, border-color .2s ease; }
        #annuaire-tabs .annuaire-tab .annuaire-tab-icon i { color: var(--c) !important; font-size: 14px; }
        #annuaire-tabs .annuaire-tab:hover { background: var(--t) !important; }
        #annuaire-tabs .annuaire-tab:hover .annuaire-tab-label { color: #111111 !important; }
        #annuaire-tabs .annuaire-tab:hover .annuaire-tab-chevron { color: var(--c) !important; }
        #annuaire-tabs .annuaire-tab.is-active { background: var(--t) !important; box-shadow: inset 3px 0 0 var(--c); }
        #annuaire-tabs .annuaire-tab.is-active .annuaire-tab-icon { background: var(--c) !important; border-color: var(--c) !important; }
        #annuaire-tabs .annuaire-tab.is-active .annuaire-tab-icon i { color: #fff !important; }
        #annuaire-tabs .annuaire-tab.is-active .annuaire-tab-chevron { color: var(--c) !important; }
        #annuaire-tabs .annuaire-tab-label { color: #111111 !important; }
        #annuaireSearchInput { background: #fff !important; border: 1.5px solid #C3DACD !important; color: #111111 !important; }
        #annuaireSearchInput:focus { border-color: #EB6E00 !important; box-shadow: 0 0 0 4px rgba(235,110,0,.12); }
        #annuaireSearchWrap .fa-magnifying-glass { color: #EB6E00 !important; }
        /* ── Annuaire : bloc d'accroche redessiné (charte « Le Joyau ») ──────────────
           Bandeau vert + titre blanc, recherche flottante, secteurs en tuiles sur 2 colonnes,
           secteur actif en orange plein, preuves de confiance, appel à l'action. Aplats, aucun dégradé. */
        #annuaire .anx { border-radius: 28px; background: #fff; box-shadow: 0 24px 48px -32px rgba(14,59,42,.45); }
        #annuaire .anx-head { position: relative; overflow: hidden; padding: 28px 28px 52px; border-radius: 28px 28px 0 0; background: #006B3F; color: #fff; }
        #annuaire .anx-head .ivm-g { opacity: .08 !important; }
        #annuaire .anx-head .ivm-g > * { stroke: #fff !important; }
        #annuaire .anx-head > :not(.ivm) { position: relative; z-index: 1; }
        #annuaire .anx-kicker { display: inline-flex; align-items: center; gap: 8px; margin: 0; padding: 6px 12px; border-radius: 999px; background: rgba(255,255,255,.14); font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #fff; }
        #annuaire .anx-kicker i { color: #FFFFFF; }
        #annuaire .anx-title { margin: 14px 0 0; font-size: clamp(26px, 2.4vw, 34px); font-weight: 800; line-height: 1.12; letter-spacing: -.015em; color: #fff !important; }
        #annuaire .anx-title span { display: block; color: #FFFFFF; }
        #annuaire .anx-lead { margin: 10px 0 0; font-size: 15px; line-height: 1.6; color: #DFF0E7; }
        #annuaire .anx-body { padding: 0 24px 26px; }
        #annuaire #annuaireSearchWrap { position: relative; z-index: 5; margin: -28px 0 22px !important; }
        #annuaire .anx-search { display: flex; align-items: center; gap: 8px; height: 58px; padding: 0 6px 0 18px; border-radius: 999px; background: #fff; border: 1.5px solid #C3DACD; box-shadow: 0 14px 28px -18px rgba(14,59,42,.5); transition: border-color .15s ease, box-shadow .15s ease; }
        #annuaire .anx-search:focus-within { border-color: #EB6E00; box-shadow: 0 0 0 4px rgba(235,110,0,.14); }
        #annuaire .anx-search__pin { color: #006B3F !important; font-size: 15px; }
        #annuaire .anx-search input { flex: 1; min-width: 0; height: 100%; border: 0 !important; background: transparent !important; box-shadow: none !important; outline: none; padding: 0 !important; font-size: 14.5px; font-weight: 500; color: #111111 !important; }
        #annuaire .anx-search input::placeholder { color: #557466; }
        #annuaire .anx-search__go { flex: none; width: 46px; height: 46px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; cursor: pointer; transition: background .15s ease; }
        #annuaire .anx-search__go:hover { background: #B85600; }
        #annuaire .anx-search__go i { color: #fff !important; }
        #annuaire .anx-label { margin: 0 0 10px; font-size: 11.5px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #557466; }
        #annuaire .anx-tabs { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-bottom: 20px; }
        #annuaire .anx-tabs .annuaire-tab, #annuaire .anx-tabs > a { display: flex; flex-direction: column; align-items: flex-start; gap: 10px; min-height: 92px; padding: 14px !important; border-radius: 18px !important; border: 1.5px solid #C3DACD; background: #fff !important; box-shadow: none !important; transition: border-color .15s ease, transform .15s ease, background .15s ease; }
        #annuaire .anx-tabs > :first-child { grid-column: 1 / -1; flex-direction: row; align-items: center; min-height: 0; }
        #annuaire .anx-tabs .annuaire-tab:hover { border-color: var(--c); transform: translateY(-2px); }
        #annuaire .anx-tabs .annuaire-tab-label { flex: none !important; font-size: 13.5px !important; font-weight: 700 !important; line-height: 1.25; letter-spacing: 0 !important; }
        #annuaire .anx-tabs .annuaire-tab-chevron { display: none; }
        #annuaire .anx-tabs .annuaire-tab.is-active { background: #EB6E00 !important; border-color: #EB6E00; }
        #annuaire .anx-tabs .annuaire-tab.is-active .annuaire-tab-label { color: #fff !important; }
        #annuaire .anx-tabs .annuaire-tab.is-active .annuaire-tab-icon { background: rgba(255,255,255,.2) !important; border-color: transparent !important; }
        #annuaire .anx-trust { display: flex; flex-wrap: wrap; gap: 6px 18px; margin: 0 0 16px; padding: 0; list-style: none; font-size: 13px; font-weight: 600; color: #333333; }
        #annuaire .anx-trust li { display: inline-flex; align-items: center; gap: 7px; }
        #annuaire .anx-trust i { color: #006B3F; }
        #annuaire .anx-trust li + li i { color: #EB6E00; }
        #annuaire .anx-cta { display: flex; align-items: center; justify-content: center; gap: 10px; height: 54px; border-radius: 999px; background: #006B3F; color: #fff !important; font-size: 15px; font-weight: 700; text-decoration: none; transition: background .15s ease; }
        #annuaire .anx-cta:hover { background: #00552F; }
        #annuaire .anx-cta i { transition: transform .15s ease; }
        #annuaire .anx-cta:hover i { transform: translateX(3px); }
        @media (max-width: 640px) {
            #annuaire .anx-head { padding: 22px 20px 46px; }
            #annuaire .anx-body { padding: 0 16px 20px; }
            #annuaire .anx-tabs .annuaire-tab, #annuaire .anx-tabs > a { min-height: 84px; padding: 12px !important; }
        }
        #annuaire .anx-tabs > :first-child { min-height: 0 !important; }
        #annuaire .anx-trust li > i { width: auto !important; height: auto !important; margin: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; font-size: 14px !important; }
        @media (prefers-reduced-motion: reduce) { #annuaire .anx-tabs .annuaire-tab, #annuaire .anx-cta i { transition: none; } }

        /* ══ Modèle « annuaire » (déc. 2026), reproduit d'après la maquette fournie : bandeau avec photo de plage,
           colonne verte « Affiner ma recherche », secteurs en tuiles, « Nos adresses à la une » en cartes à 3 colonnes.
           Les règles des cartes sont limitées à #annuaire (la page /nos-etablissements garde les siennes). ══ */
        #annuaire.anx2-section { background: #FFFFFF; }
        #annuaire.anx2-section > .section-watermark-bg { display: none; }
        #annuaire .anx2 { max-width: 1280px; margin: 0 auto; padding: 0 32px; }
        #annuaire .anx-hero { position: relative; display: flex; align-items: center; min-height: 290px; margin-bottom: 8px; }
        #annuaire .anx-hero__photo { position: absolute; top: -64px; bottom: -24px; right: 0; width: 66%; background-size: cover; background-position: 50% 62%;
            -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 30%, #000 90%, transparent 100%), linear-gradient(180deg, #000 72%, transparent 100%); -webkit-mask-composite: source-in;
            mask-image: linear-gradient(90deg, transparent 0, #000 30%, #000 90%, transparent 100%), linear-gradient(180deg, #000 72%, transparent 100%); mask-composite: intersect; }
        #annuaire .anx-hero__txt { position: relative; z-index: 1; max-width: 700px; padding: 0 0 30px; }
        #annuaire .anx-badge { display: inline-flex; align-items: center; gap: 9px; margin: 0; padding: 7px 18px 7px 13px; border-radius: 999px; background: #EB6E00; color: #fff !important; font-size: 14px; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; }
        #annuaire .anx-badge svg { width: 19px; height: 19px; }
        #annuaire .anx-h { margin: 16px 0 0; font-size: clamp(32px, 2.3vw + 14px, 56px); font-weight: 800; line-height: 1.06; letter-spacing: -.02em; color: #111111 !important; }
        #annuaire .anx-h em { font-style: normal; color: #111111 !important; }
        #annuaire .anx-h__line { display: inline-block; width: 3.6em; height: .42em; margin-left: .3em; vertical-align: middle; color: #EB6E00; }
        #annuaire .anx-lead2 { margin: 18px 0 0; font-size: 17px; font-weight: 500; line-height: 1.6; color: #111111 !important; }

        #annuaire .anx-grid { position: relative; z-index: 1; display: grid; grid-template-columns: 395px minmax(0, 1fr); gap: 28px; align-items: start; }
        #annuaire .anx-side { position: sticky; top: 112px; overflow: visible; padding: 28px 28px 32px; border-radius: 26px; background: #006B3F;
            background-image: radial-gradient(circle at 100% 0, rgba(255,255,255,.08) 0 54px, transparent 55px), radial-gradient(circle at 100% 0, rgba(255,255,255,.05) 0 92px, transparent 93px), radial-gradient(circle at 100% 100%, rgba(255,255,255,.06) 0 80px, transparent 81px);
            box-shadow: 0 26px 50px -30px rgba(12,40,26,.65); }
        #annuaire .anx-side__title { display: flex; align-items: center; gap: 10px; margin: 0 0 20px !important; font-size: 21px; font-weight: 700; line-height: 1.3; color: #fff !important; }
        #annuaire .anx-side__title svg { width: 25px; height: 25px; color: #EB6E00; }
        #annuaire .anx-form #annuaireSearchWrap { margin: 0 !important; }
        #annuaire .anx-field { position: relative; display: flex; align-items: center; gap: 11px; height: 52px; padding: 0 16px; border-radius: 999px; background: #fff; }
        #annuaire .anx-field:focus-within { box-shadow: 0 0 0 3px rgba(235,110,0,.6); }
        #annuaire .anx-field__ico { flex: none; width: 22px; height: 22px; color: #EB6E00; }
        #annuaire .anx-field--search .anx-field__ico { color: #111111; }
        #annuaire .anx-field__ico svg, #annuaire .anx-field__chev svg { display: block; width: 100%; height: 100%; }
        #annuaire .anx-field input, #annuaire .anx-field select { flex: 1; min-width: 0; height: 100%; padding: 0 !important; border: 0 !important; outline: none; background: transparent !important; box-shadow: none !important; font-size: 15.5px; font-weight: 500; color: #111111 !important; -webkit-appearance: none; appearance: none; }
        #annuaire .anx-field select { cursor: pointer; padding-right: 26px !important; }
        #annuaire .anx-field input::placeholder { color: #3B4A42; }
        #annuaire .anx-field__chev { position: absolute; right: 16px; width: 20px; height: 20px; color: #111111; pointer-events: none; }
        #annuaire .anx-side__label { display: block; float: none; margin: 22px 0 10px; padding: 0; font-size: 18px; font-weight: 700; color: #fff !important; }
        #annuaire .anx-budget { min-width: 0; margin: 22px 0 0; padding: 0; border: 0; }
        #annuaire .anx-budget > legend { margin: 0 0 10px; }
        #annuaire .anx-check { position: relative; display: flex; align-items: center; gap: 12px; margin: 0 0 11px; font-size: 17.5px; font-weight: 500; color: #fff !important; cursor: pointer; }
        #annuaire .anx-check input { position: absolute; width: 1px; height: 1px; opacity: 0; }
        #annuaire .anx-check__box { flex: none; display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border: 2px solid #fff; border-radius: 5px; }
        #annuaire .anx-check input:checked + .anx-check__box { background: #EB6E00; border-color: #EB6E00; }
        #annuaire .anx-check input:checked + .anx-check__box::after { content: ''; width: 6px; height: 11px; margin-top: -2px; border: solid #fff; border-width: 0 2.5px 2.5px 0; transform: rotate(45deg); }
        #annuaire .anx-check input:focus-visible + .anx-check__box { outline: 3px solid #EB6E00; outline-offset: 2px; }
        #annuaire .anx-submit { display: flex; align-items: center; justify-content: center; gap: 12px; width: 100%; height: 60px; margin-top: 24px; border: 0; border-radius: 999px; background: linear-gradient(180deg, #EB6E00, #EB6E00); color: #fff !important; font-size: 21px; font-weight: 800; cursor: pointer; box-shadow: 0 14px 26px -12px rgba(0,0,0,.5); }
        #annuaire .anx-submit:hover { background: #B85600; }
        #annuaire .anx-submit svg { width: 25px; height: 25px; }
        #annuaire .anx-submit:focus-visible { outline: 3px solid #fff; outline-offset: 3px; }

        #annuaire .anx-main { min-width: 0; }
        #annuaire .anx-tiles { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 16px; margin: 0 0 34px; padding: 4px; }
        #annuaire .anx-tile { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; width: 100%; min-height: 118px; padding: 16px 8px; border: 0; border-radius: 18px; background: #fff !important; box-shadow: 0 10px 26px -14px rgba(12,40,26,.42); text-align: center; text-decoration: none; cursor: pointer; transition: transform .15s ease, box-shadow .15s ease; }
        #annuaire .anx-tile__ico { width: 40px; height: 40px; color: #EB6E00; }
        #annuaire .anx-tile__ico svg { display: block; width: 100%; height: 100%; }
        #annuaire .anx-tile__label { font-size: 15.5px; font-weight: 700; line-height: 1.22; color: #111111 !important; }
        #annuaire .anx-tile:hover { transform: translateY(-2px); box-shadow: 0 14px 30px -14px rgba(235,110,0,.6); }
        #annuaire .anx-tile.is-active { background: linear-gradient(180deg, #EB6E00, #EB6E00) !important; box-shadow: 0 14px 28px -12px rgba(235,110,0,.8); }
        #annuaire .anx-tile.is-active .anx-tile__ico, #annuaire .anx-tile.is-active .anx-tile__label { color: #fff !important; }
        #annuaire .anx-tile:focus-visible { outline: 3px solid #006B3F; outline-offset: 3px; }
        #annuaire .anx-feat-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin: 0 0 20px; }
        #annuaire .anx-feat-title { position: relative; margin: 0; padding-left: 18px; font-size: clamp(24px, 1vw + 14px, 31px); font-weight: 800; color: #111111 !important; }
        #annuaire .anx-feat-title::before { content: ''; position: absolute; left: 0; top: 4px; bottom: 4px; width: 5px; border-radius: 3px; background: #EB6E00; }
        #annuaire .anx-all { display: inline-flex; align-items: center; gap: 8px; font-size: 19px; font-weight: 700; color: #EB6E00 !important; text-decoration: none; white-space: nowrap; }
        #annuaire .anx-all svg { width: 22px; height: 22px; transition: transform .15s ease; }
        #annuaire .anx-all:hover svg { transform: translateX(3px); }
        #annuaire .anx-cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 26px; }
        #annuaire .anx-empty { grid-column: 1 / -1; }
        #annuaire .anx-more { display: inline-flex; align-items: center; gap: 8px; margin-top: 20px; font-size: 15px; font-weight: 700; color: #EB6E00 !important; }

        /* Cartes « à la une » */
        #annuaire .ti-place-card { padding: 0; border: 0; border-radius: 18px; overflow: hidden; box-shadow: 0 16px 36px -22px rgba(12,40,26,.5); }
        #annuaire .ti-place-card:hover, #annuaire .ti-place-card:focus-within { transform: translateY(-4px); box-shadow: 0 24px 46px -24px rgba(12,40,26,.55); }
        #annuaire .ti-place-card__media { aspect-ratio: auto; height: 200px; border-radius: 0; }
        #annuaire .ti-place-card__top { top: 12px; left: 12px; right: 12px; }
        #annuaire .ti-place-card__pill { height: 36px; gap: 8px; padding: 0 14px 0 4px; border-radius: 999px; background: #fff; color: #111111; font-size: 15px; font-weight: 600; box-shadow: 0 6px 14px -8px rgba(0,0,0,.4); }
        #annuaire .ti-place-card__pill i { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border: 0 !important; border-radius: 50% !important; background: #EB6E00 !important; color: #fff !important; font-size: 14px; }
        #annuaire .ti-place-card__pill.is-ok, #annuaire .ti-place-card__bottom { display: none; }
        #annuaire .ti-place-card__fav { width: 40px; height: 40px; background: transparent; border: 0; box-shadow: none; }
        #annuaire .ti-place-card__fav i { color: #fff; font-size: 27px; filter: drop-shadow(0 1px 3px rgba(0,0,0,.5)); }
        #annuaire .ti-place-card__fav.is-on i, #annuaire .ti-place-card__fav:hover i { color: #ff4d57; }
        #annuaire .ti-place-card__body { gap: 6px; padding: 16px 22px 4px; }
        #annuaire .ti-place-card__row { display: contents; }
        #annuaire .ti-place-card__sector { display: none; }
        #annuaire .ti-place-card__name { order: 1; margin: 0; font-size: 21px; font-weight: 700; line-height: 1.25; color: #111111; }
        #annuaire .ti-place-card__location { order: 2; font-size: 16px; color: #333333; }
        /* Adresse sur 2 lignes au plus, au lieu d'une ligne coupée par « … » */
        #annuaire .ti-place-card__location { align-items: flex-start; white-space: normal; overflow: visible; line-height: 1.35; }
        #annuaire .ti-place-card__location i { margin-top: 2px; }
        #annuaire .ti-place-card__footer { flex-direction: column; align-items: flex-start; gap: 10px; }
        #annuaire .ti-place-card__loc-txt { min-width: 0; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        #annuaire .ti-place-card__location i { width: auto; height: auto; border: 0 !important; border-radius: 0 !important; background: none !important; color: #EB6E00 !important; font-size: 17px; }
        #annuaire .ti-place-card__text, #annuaire .ti-place-card__amenities { order: 3; margin-top: 4px; }
        #annuaire .ti-place-card__text { font-size: 15.5px; line-height: 1.5; color: #333333; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        #annuaire .ti-place-card__trust { order: 4; }
        #annuaire .ti-place-card__rate { position: absolute; z-index: 3; top: 154px; right: 12px; display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 13px; border-radius: 999px; background: rgba(18,24,21,.74) !important; color: #fff !important; font-size: 15px; font-weight: 600; }
        #annuaire .ti-place-card__rate i { color: #F5B800 !important; font-size: 14px; }
        #annuaire .ti-place-card__rate small { color: #fff !important; font-size: 15px; font-weight: 500; }
        #annuaire .ti-place-card__footer { margin: 8px 22px 20px; padding-top: 8px; border-top: 0; }
        #annuaire .ti-place-card__price small { font-size: 14.5px; font-weight: 500; color: #333333; }
        #annuaire .ti-place-card__price strong { font-size: 21px; font-weight: 800; color: #111111; }
        #annuaire .ti-place-card__price em { font-size: 14px; color: #333333; }
        #annuaire .ti-place-card__more { gap: 10px; height: 46px; padding: 0 20px; background: linear-gradient(180deg, #EB6E00, #EB6E00); font-size: 16.5px; font-weight: 800; }
        #annuaire .ti-place-card__more i { width: auto; height: auto; background: none; font-size: 15px; }
        #annuaire .ti-place-card:hover .ti-place-card__more { background: #B85600; }

        @media (min-width: 0px) { /* contenu limité à 1280 px : version compacte à toutes les largeurs */
            #annuaire .anx-grid { grid-template-columns: 350px minmax(0, 1fr); gap: 24px; }
            #annuaire .anx-tiles { gap: 12px; }
            #annuaire .anx-tile { min-height: 108px; padding: 14px 6px; }
            #annuaire .anx-tile__ico { width: 34px; height: 34px; }
            #annuaire .anx-tile__label { font-size: 13.5px; }
            #annuaire .anx-cards { gap: 18px; }
            #annuaire .ti-place-card__body { padding: 14px 16px 4px; }
            #annuaire .ti-place-card__footer { margin: 8px 16px 16px; }
            #annuaire .ti-place-card__name { font-size: 18.5px; }
            #annuaire .ti-place-card__price strong { font-size: 18px; }
            #annuaire .ti-place-card__more { height: 42px; padding: 0 15px; font-size: 14.5px; }
        }
        @media (max-width: 1279px) {
            #annuaire .anx-grid { grid-template-columns: 320px minmax(0, 1fr); }
            #annuaire .anx-tiles { grid-template-columns: none; grid-auto-flow: column; grid-auto-columns: 132px; overflow-x: auto; scrollbar-width: none; padding-bottom: 14px; margin-bottom: 22px; }
            #annuaire .anx-tiles::-webkit-scrollbar { display: none; }
            #annuaire .anx-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            #annuaire .anx-side { padding: 24px 22px 26px; }
        }
        @media (max-width: 1023px) {
            #annuaire .anx2 { padding: 0 20px; }
            #annuaire .anx-grid { grid-template-columns: minmax(0, 1fr); }
            #annuaire .anx-side { position: relative; top: 0; }
            #annuaire .anx-hero__photo { width: 75%; }
        }
        @media (max-width: 639px) {
            #annuaire .anx2 { padding: 0 14px; }
            #annuaire .anx-hero { min-height: 0; padding-top: 150px; }
            #annuaire .anx-hero__photo { top: -48px; bottom: auto; height: 230px; width: auto; left: calc(50% - 50vw); right: calc(50% - 50vw); -webkit-mask-image: linear-gradient(180deg, #000 55%, transparent); mask-image: linear-gradient(180deg, #000 55%, transparent); -webkit-mask-composite: source-over; mask-composite: add; }
            #annuaire .anx-badge { font-size: 12px; }
            #annuaire .anx-lead2 { font-size: 15px; }
            #annuaire .anx-h__line { width: 2.4em; }
            #annuaire .anx-tiles { grid-auto-columns: 118px; gap: 10px; }
            #annuaire .anx-tile { min-height: 100px; }
            #annuaire .anx-cards { grid-template-columns: minmax(0, 1fr); }
            #annuaire .anx-feat-title { font-size: 22px; }
            #annuaire .anx-all { font-size: 16px; }
        }

        @media (prefers-reduced-motion: reduce) {
            .social-icon-ultra,
            .social-icon-ultra::before,
            .social-icon-ultra i,
            .footer-logo-ring,
            .footer-logo-ring::before,
            .home-provider-card-bg {
                transition: none;
                animation: none;
            }
        }

        /* ── Light mode: body & textes ──────────────────── */
        html:not(.dark) body           { background-color:#C3DACD!important; color:#111111!important; }
        html:not(.dark) .text-white    { color:#111111!important; }
        html:not(.dark) .text-gray-100 { color:#111111!important; }
        html:not(.dark) .text-gray-200 { color:#111111!important; }
        html:not(.dark) .text-gray-300 { color:#333333!important; }
        html:not(.dark) .text-gray-400 { color:#333333!important; }
        html:not(.dark) .text-gray-500 { color:#557466!important; }
        html:not(.dark) .text-slate-400 { color:#333333!important; }
        html:not(.dark) .text-slate-500 { color:#557466!important; }

        /* ── Light mode: custom dark palette ────────────── */
        html:not(.dark) .bg-dark-900  { background-color:#C3DACD!important; }
        html:not(.dark) .bg-dark-800  { background-color:#E6F0EA!important; }
        html:not(.dark) .bg-dark-700  { background-color:#8AA99B!important; }

        /* ── Light mode: borders ────────────────────────── */
        html:not(.dark) .border-white\/5           { border-color:rgba(14,59,42,0.05)!important; }
        html:not(.dark) .border-white\/10          { border-color:rgba(14,59,42,0.08)!important; }
        html:not(.dark) .border-white\/20          { border-color:rgba(14,59,42,0.12)!important; }
        html:not(.dark) .border-white\/\[0\.07\]   { border-color:rgba(14,59,42,0.07)!important; }
        html:not(.dark) .bg-white\/\[0\.04\]       { background-color:rgba(14,59,42,0.04)!important; }

        /* ── Light mode: cartes & sections ─────────────── */
        html:not(.dark) .bg-green-900    { background-color:#C3DACD!important; }
        html:not(.dark) .bg-slate-800    { background-color:#C3DACD!important; }
        html:not(.dark) .border-slate-800 { border-color:#8AA99B!important; }
        html:not(.dark) .hero-bg-fallback {
            background: #FFFFFF;
        }
        html:not(.dark) .featured-title-line {
            background: rgba(235,110,0, 0.2);
        }
        html:not(.dark) .featured-title-line.reverse {
            background: rgba(235,110,0, 0.2);
        }
        html:not(.dark) .featured-title-badge {
            border-color: rgba(235,110,0,0.35);
            background:
                linear-gradient(rgba(255,255,255, 0.5), rgba(255,255,255, 0.5)),
                rgba(255,255,255,0.92);
            box-shadow: 0 10px 20px rgba(235,110,0,0.12), inset 0 1px 0 rgba(255,255,255,0.95);
        }
        html:not(.dark) .featured-title-text { color:#B85600; }
        html:not(.dark) .featured-title-dot { box-shadow: 0 0 8px rgba(235,110,0,0.45); }

        .event-price-badge {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(235,110,0,0.35);
            background: rgba(255,255,255, 0.13);
            box-shadow: 0 8px 20px rgba(14,59,42,0.22), inset 0 1px 0 rgba(255,255,255,0.12);
            animation: eventPricePulse 2.8s ease-in-out infinite;
        }
        .event-price-badge::after {
            content: '';
            position: absolute;
            inset: 0;
            transform: translateX(-120%);
            background: rgba(255, 255, 255, 0.12);
            animation: eventPriceShine 2.4s ease-in-out infinite;
            pointer-events: none;
        }
        .group:hover .event-price-badge {
            transform: translateY(-1px) scale(1.02);
            box-shadow: 0 12px 24px rgba(235,110,0,0.22), inset 0 1px 0 rgba(255,255,255,0.16);
        }
        @keyframes eventPricePulse {
            0%, 100% { filter: brightness(1); }
            50% { filter: brightness(1.08); }
        }
        @keyframes eventPriceShine {
            0%, 20% { transform: translateX(-120%); }
            60%, 100% { transform: translateX(130%); }
        }
        html:not(.dark) .event-price-badge {
            border-color: rgba(235,110,0,0.32);
            background: rgba(255,255,255, 0.57);
            color: #B85600;
        }

        .event-cta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.6rem;
            margin-top: 0.85rem;
            padding: 0.38rem;
            border-radius: 0.9rem;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(10px);
            animation: ctaRowIn .55s cubic-bezier(.2,.8,.2,1) both;
        }
        .event-price-badge-modern {
            display: inline-flex;
            align-items: center;
            gap: 0.38rem;
            min-height: 2rem;
            padding: 0.38rem 0.7rem;
            border-radius: 0.7rem;
            border: 1px solid rgba(235,110,0,0.35);
            background: rgba(235,110,0,0.16);
            color: #FFFFFF;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.02em;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.16), 0 8px 18px rgba(14,59,42,0.25);
            animation: pricePulseSoft 2.7s ease-in-out infinite;
        }
        .event-price-badge-modern i {
            font-size: 10px;
            opacity: 0.95;
        }
        .event-ticket-btn-modern {
            position: relative;
            overflow: hidden;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            min-height: 2rem;
            padding: 0.38rem 0.78rem;
            border-radius: 0.65rem;
            font-size: 11px;
            font-weight: 800;
            color: #111111;
            background: #EB6E00;
            box-shadow: 0 10px 20px rgba(235,110,0,0.28);
            transition: transform .22s ease, box-shadow .22s ease, filter .22s ease;
        }
        .event-ticket-btn-modern:hover {
            transform: translateY(-1px);
            filter: brightness(1.03);
            box-shadow: 0 14px 24px rgba(235,110,0,0.35);
        }
        .group:hover .event-cta-row {
            border-color: rgba(235,110,0,0.35);
            box-shadow: 0 10px 22px rgba(14,59,42,0.24), inset 0 1px 0 rgba(255,255,255,0.08);
            transform: translateY(-1px);
        }
        .event-cta-ghost {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            min-height: 2rem;
            padding: 0.38rem 0.78rem;
            border-radius: 0.65rem;
            font-size: 11px;
            font-weight: 700;
            color: #E6F0EA;
            border: 1px solid rgba(255,255,255,0.14);
            background: rgba(195,218,205, 0.05);
            transition: background-color .2s ease, border-color .2s ease, transform .2s ease;
        }
        .event-cta-ghost:hover {
            transform: translateY(-1px);
            border-color: rgba(235,110,0,0.45);
            background: rgba(235,110,0,0.14);
        }
        @keyframes ctaRowIn {
            0% {
                opacity: 0;
                transform: translateY(8px) scale(0.985);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }
        @keyframes pricePulseSoft {
            0%, 100% { box-shadow: inset 0 1px 0 rgba(255,255,255,0.16), 0 8px 18px rgba(14,59,42,0.25); }
            50% { box-shadow: inset 0 1px 0 rgba(255,255,255,0.22), 0 10px 22px rgba(235,110,0,0.22); }
        }
        html:not(.dark) .event-cta-row {
            border-color: rgba(14,59,42,0.08);
            background: rgba(255,255,255, 0.94);
        }
        html:not(.dark) .event-price-badge-modern {
            border-color: rgba(235,110,0,0.28);
            background: rgba(255,255,255,0.92);
            color: #B85600;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.95), 0 8px 16px rgba(235,110,0,0.14);
        }
        html:not(.dark) .event-cta-ghost {
            color: #1f2937;
            border-color: rgba(14,59,42,0.12);
            background: rgba(195,218,205, 0.85);
        }

        /* ── Categories bar (chips) — repris du modèle de /articles ──────── */
        .category-chip {
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.1);
            background: rgba(255, 255, 255, 0.04);
            color: rgba(203, 213, 225, 0.9);
            transition: transform .2s ease, border-color .2s ease, background-color .2s ease, color .2s ease, box-shadow .2s ease;
        }
        .category-chip::before {
            content: '';
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.05);
            transform: translateX(-130%);
            transition: transform .45s ease;
            pointer-events: none;
        }
        .category-chip::after {
            content: '';
            position: absolute;
            left: 50%;
            bottom: 0;
            transform: translateX(-50%);
            width: 0;
            height: 2px;
            border-radius: 2px;
            background: #EB6E00;
            transition: width .24s ease;
            box-shadow: 0 0 10px rgba(235,110,0,0.45);
        }
        .category-chip:hover {
            transform: translateY(-1px);
            color: #ffffff;
            border-color: rgba(235,110,0,0.3);
            background: rgba(255, 255, 255, 0.07);
            box-shadow: 0 0 14px rgba(235,110,0,0.14);
        }
        .category-chip:hover::before {
            transform: translateX(130%);
        }
        .category-chip:hover::after {
            width: 72%;
        }
        .category-chip.is-active {
            border-color: rgba(235,110,0,0.52);
            background: #EB6E00;
            color: #111111;
            box-shadow: 0 8px 20px rgba(235,110,0,0.3);
        }
        .category-chip.is-active::after {
            width: 76%;
            background: rgba(14,59,42,0.8);
            box-shadow: none;
        }
        .categories-strip {
            position: relative;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 9999px;
            background: rgba(14,59,42,0.38);
            backdrop-filter: blur(10px) saturate(120%);
            padding: 0.45rem;
            scrollbar-width: none;
            -ms-overflow-style: none;
        }
        .categories-strip::-webkit-scrollbar {
            display: none;
        }
        .categories-strip {
            -webkit-mask-image: none;
                    mask-image: none;
        }

        /* ── Rubriques de l'accueil : capsule blanche, pastille de couleur par rubrique, compteur en badge,
              rubrique active en vert forêt. Prime sur les réglages génériques de partials.ui-kit. ── */
        .hm-cats { --hm-forest: #006B3F; --hm-line: #C3DACD; }
        .hm-cats .t0 { --dot: 235,110,0; } .hm-cats .t1 { --dot: 0,107,63; } .hm-cats .t2 { --dot: 235,110,0; }
        .hm-cats .t3 { --dot: 0,107,63; } .hm-cats .t4 { --dot: 235,110,0; } .hm-cats .t5 { --dot: 184,86,0; }
        html .hm-cats .categories-strip {
            -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 28px, #000 calc(100% - 44px), transparent 100%);
                    mask-image: linear-gradient(90deg, transparent 0, #000 28px, #000 calc(100% - 44px), transparent 100%);
            padding: 6px; gap: 6px; border-radius: 999px;
            background: rgba(255,255,255,.92) !important; border: 1px solid var(--hm-line) !important;
            box-shadow: 0 14px 30px -24px rgba(14,59,42,.5) !important; backdrop-filter: blur(10px);
        }
        html .hm-cats .categories-strip.is-start { -webkit-mask-image: linear-gradient(90deg, #000 calc(100% - 44px), transparent 100%); mask-image: linear-gradient(90deg, #000 calc(100% - 44px), transparent 100%); }
        html .hm-cats .categories-strip.is-end { -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 28px); mask-image: linear-gradient(90deg, transparent 0, #000 28px); }
        html .hm-cats .categories-strip.is-start.is-end { -webkit-mask-image: none; mask-image: none; }
        html .hm-cats .category-chip {
            --dot: 0,107,63;
            display: inline-flex; align-items: center; gap: 8px; height: 40px; padding: 0 16px 0 14px;
            border-radius: 999px; border: 1px solid transparent !important; background: transparent !important;
            color: #333333 !important; font-size: 14px; font-weight: 600; letter-spacing: 0; white-space: nowrap;
            box-shadow: none !important; transform: none !important; overflow: visible;
            transition: background .18s ease, color .18s ease, border-color .18s ease;
        }
        html .hm-cats .category-chip::before, html .hm-cats .category-chip::after { display: none !important; }
        html .hm-cats .category-chip:hover { background: #E6F0EA !important; border-color: var(--hm-line) !important; color: #111111 !important; }
        html .hm-cats .category-chip:focus-visible { outline: 3px solid rgba(235,110,0,.45); outline-offset: 1px; }
        .hm-cats__dot { width: 8px; height: 8px; flex: none; border-radius: 999px; background: rgb(var(--dot)); box-shadow: 0 0 0 3px rgba(var(--dot), .16); }
        .hm-cats__ic { font-size: 12px; color: var(--hm-forest); }
        .hm-cats__n { min-width: 22px; height: 22px; padding: 0 7px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; background: rgba(var(--dot), .12); color: rgb(var(--dot)); font-size: 11.5px; font-weight: 800; }
        html .hm-cats .category-chip.is-active { background: var(--hm-forest) !important; border-color: var(--hm-forest) !important; color: #fff !important; }
        html .hm-cats .category-chip.is-active .hm-cats__ic { color: #fff !important; }
        html .hm-cats .categories-nav-arrow { width: 36px; height: 36px; background: #fff !important; color: #B85600 !important; border: 1px solid var(--hm-line) !important; box-shadow: 0 8px 18px -10px rgba(14,59,42,.45) !important; }
        html .hm-cats .categories-nav-arrow:hover { background: #EB6E00 !important; border-color: #EB6E00 !important; color: #fff !important; }
        html .hm-cats .categories-nav-arrow--left { left: 4px; } html .hm-cats .categories-nav-arrow--right { right: 4px; }
        @media (max-width: 640px) {
            html .hm-cats .category-chip { height: 36px; padding: 0 12px 0 11px; font-size: 13px; gap: 7px; }
            .hm-cats__n { min-width: 20px; height: 20px; font-size: 11px; }
        }
        .categories-nav-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            z-index: 5;
            width: 34px; height: 34px;
            border-radius: 999px;
            display: inline-flex; align-items: center; justify-content: center;
            background: rgba(14,59,42,0.9);
            color: #fff;
            border: 1px solid rgba(255,255,255,0.16);
            box-shadow: 0 8px 18px rgba(14,59,42,0.4);
            cursor: pointer;
            font-size: 12px;
            transition: background .2s ease, transform .2s ease, opacity .2s ease;
        }
        .categories-nav-arrow:hover { background: #EB6E00; transform: translateY(-50%) scale(1.06); }
        .categories-nav-arrow--left { left: -4px; }
        .categories-nav-arrow--right { right: -4px; }
        .categories-nav-arrow[hidden] { display: none; }
        html:not(.dark) .categories-strip {
            border-color: rgba(14,59,42,0.1);
            background: rgba(195,218,205, 0.92);
            box-shadow: 0 8px 20px rgba(14,59,42,0.05);
        }
        html:not(.dark) .categories-nav-arrow {
            background: rgba(255,255,255,0.96);
            color: #111111;
            border-color: rgba(14,59,42,0.1);
            box-shadow: 0 8px 18px rgba(14,59,42,0.12);
        }
        html:not(.dark) .categories-nav-arrow:hover { background: #EB6E00; color: #fff; }
        html:not(.dark) .category-chip {
            border-color: rgba(14,59,42,0.12);
            background: rgba(195,218,205, 0.9);
            color: #111111;
        }
        html:not(.dark) .category-chip:hover {
            color: #111111;
            border-color: rgba(235,110,0,0.35);
            background: rgba(235,110,0,0.10);
            box-shadow: 0 0 14px rgba(235,110,0,0.12);
        }
        html:not(.dark) .category-chip.is-active {
            border-color: rgba(235,110,0,0.45);
            background: #EB6E00;
            color: #111111;
            box-shadow: 0 8px 18px rgba(235,110,0,0.2);
        }

    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-2a1bc571.css') }}?v={{ @filemtime(public_path('css/tw-2a1bc571.css')) }}">
</head>
<body class="relative bg-dark-900 text-white antialiased font-sans">
    @include('partials.page-background')
@php
    $topContact = $siteBrand['contact'] ?? [];
    $topPhoneDisplay = !empty($topContact['phone_1']) ? $topContact['phone_1'] : '+225 27 22 48 36 90';
    $topPhoneHref = 'tel:'.preg_replace('/[^\d+]/', '', $topPhoneDisplay);
    $infoPages = $informationPages ?? collect();
    $infoGuide = $infoPages->firstWhere('slug', 'user-guide');
    $infoFaq = $infoPages->firstWhere('slug', 'faq');
    $infoLegal = $infoPages->firstWhere('slug', 'legal-notice');
@endphp

@include('partials.public-top-nav')

{{-- ══════════════════════════════════════════════════════════
     HERO
══════════════════════════════════════════════════════════ --}}
<section class="hero-bg-fallback hero-viewport relative flex flex-col overflow-hidden" id="hero">
    {{-- Titre principal de la page (lu par les moteurs de recherche et les lecteurs d'écran). --}}
    <h1 class="sr-only">{{ $siteBrand['site_name'] }} — {{ __('Tourisme, culture et patrimoine de Côte d\'Ivoire') }}</h1>

    {{-- Decorative orbs --}}

    {{-- Content : carousel plein écran (slides responsives) --}}
    <div class="hero-viewport relative z-10 flex w-full flex-1 flex-col sm:min-h-[min(100svh,900px)]">
        @if($heroSlides->isNotEmpty())
            <div id="hero-bg-carousel" class="hero-viewport pointer-events-none absolute inset-0 z-0 h-full w-full overflow-hidden">
                @foreach($heroSlides as $idx => $slide)
                    @if($slide->isVideo())
                        @php
                            $vDesktop = trim((string) $slide->video_desktop_url);
                            $vTablet  = trim((string) ($slide->video_tablet_url  ?: $slide->video_desktop_url));
                            $vMobile  = trim((string) ($slide->video_mobile_url  ?: $slide->video_tablet_url ?: $slide->video_desktop_url));
                        @endphp
                        @if($vDesktop !== '')
                            <div class="hero-bg-layer absolute inset-0 bg-green-950 transition-opacity duration-700 ease-out {{ $idx === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' }}"
                                 data-hero-bg-layer="{{ $idx }}"
                                 data-slide-type="video">
                                <video
                                    class="absolute inset-0 h-full w-full object-cover object-center"
                                    autoplay muted playsinline
                                    preload="{{ $idx === 0 ? 'auto' : 'none' }}"
                                    @if($idx === 0) src="{{ $vDesktop }}" @endif
                                    data-hero-video
                                    data-src-desktop="{{ $vDesktop }}"
                                    data-src-tablet="{{ $vTablet }}"
                                    data-src-mobile="{{ $vMobile }}"
                                ></video>
                            </div>
                        @endif
                    @else
                        @php
                            $desktop = trim((string) $slide->desktop_image_url);
                            $tablet  = trim((string) ($slide->tablet_image_url  ?: $slide->desktop_image_url));
                            $mobile  = trim((string) ($slide->mobile_image_url  ?: $slide->tablet_image_url ?: $slide->desktop_image_url));
                            $src     = $mobile !== '' ? $mobile : ($tablet !== '' ? $tablet : $desktop);
                        @endphp
                        @if($src !== '')
                            <div class="hero-bg-layer absolute inset-0 bg-green-950 transition-opacity duration-700 ease-out {{ $idx === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' }}"
                                 data-hero-bg-layer="{{ $idx }}"
                                 data-slide-type="image">
                                <picture class="absolute inset-0 block h-full w-full">
                                    @if($desktop !== '')
                                        <source media="(min-width: 1024px)" srcset="{{ $desktop }}">
                                    @endif
                                    @if($tablet !== '')
                                        <source media="(min-width: 640px)" srcset="{{ $tablet }}">
                                    @endif
                                    <img
                                        src="{{ $src }}"
                                        alt=""
                                        @if($idx > 0) loading="lazy" @endif
                                        @if($idx === 0) fetchpriority="high" @endif
                                        decoding="async"
                                        class="h-full w-full object-cover object-center sm:object-[58%_center] lg:object-center"
                                    />
                                </picture>
                            </div>
                        @endif
                    @endif
                @endforeach

                @if($heroSlides->count() > 1)
                    {{-- Flèches latérales (desktop & tablette) --}}
                    <button type="button" id="hero-bg-prev"
                            class="hero-bg-arrow hero-bg-arrow-prev pointer-events-auto absolute left-3 sm:left-5 top-1/2 -translate-y-1/2 z-30 hidden sm:flex items-center justify-center w-11 h-11 rounded-full bg-green-950/45 border border-white/20 text-white hover:bg-gold-500/90 hover:text-dark-900 hover:border-gold-400 transition shadow-lg shadow-green-950/40 backdrop-blur-sm"
                            aria-label="{{ __('Slide précédent') }}">
                        <i class="fas fa-chevron-left text-sm"></i>
                    </button>
                    <button type="button" id="hero-bg-next"
                            class="hero-bg-arrow hero-bg-arrow-next pointer-events-auto absolute right-3 sm:right-5 top-1/2 -translate-y-1/2 z-30 hidden sm:flex items-center justify-center w-11 h-11 rounded-full bg-green-950/45 border border-white/20 text-white hover:bg-gold-500/90 hover:text-dark-900 hover:border-gold-400 transition shadow-lg shadow-green-950/40 backdrop-blur-sm"
                            aria-label="{{ __('Slide suivant') }}">
                        <i class="fas fa-chevron-right text-sm"></i>
                    </button>

                    {{-- Barre de contrôles (mobile + dots desktop) --}}
                    <div class="hero-bg-controls absolute inset-x-0 bottom-3 sm:bottom-4 z-30 flex items-center justify-center gap-2 sm:gap-3 pointer-events-none px-4">
                        <button type="button" id="hero-bg-prev-mobile"
                                class="pointer-events-auto sm:hidden w-9 h-9 rounded-full bg-green-950/55 border border-white/25 text-white hover:bg-gold-500/90 hover:text-dark-900 hover:border-gold-400 transition flex items-center justify-center backdrop-blur-sm"
                                aria-label="{{ __('Slide précédent') }}">
                            <i class="fas fa-chevron-left text-xs"></i>
                        </button>
                        <div class="flex items-center gap-2 pointer-events-auto rounded-full bg-green-950/35 border border-white/10 px-3 py-1.5 backdrop-blur-sm" id="hero-bg-dots" role="tablist" aria-label="{{ __('Choisir un slide') }}">
                            @foreach($heroSlides as $idx => $slide)
                                <button type="button"
                                        class="hero-bg-dot h-2 rounded-full transition-all {{ $idx === 0 ? 'w-6 bg-gold-400' : 'w-2 bg-white/35 hover:bg-white/60' }}"
                                        data-hero-bg-dot="{{ $idx }}"
                                        aria-label="Slide {{ $idx + 1 }}"
                                        aria-selected="{{ $idx === 0 ? 'true' : 'false' }}"></button>
                            @endforeach
                        </div>
                        <button type="button" id="hero-bg-next-mobile"
                                class="pointer-events-auto sm:hidden w-9 h-9 rounded-full bg-green-950/55 border border-white/25 text-white hover:bg-gold-500/90 hover:text-dark-900 hover:border-gold-400 transition flex items-center justify-center backdrop-blur-sm"
                                aria-label="{{ __('Slide suivant') }}">
                            <i class="fas fa-chevron-right text-xs"></i>
                        </button>
                    </div>
                @endif
            </div>
        @endif

    </div>

    {{-- Categories bar --}}
    <div class="relative z-10 border-t border-white/8 bg-dark-900/60 backdrop-blur-md">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-3">
            <div class="categories-nav hm-cats relative">
                <button type="button" class="categories-nav-arrow categories-nav-arrow--left" data-dir="-1" aria-label="{{ __('Catégories précédentes') }}" hidden>
                    <i class="fas fa-chevron-left"></i>
                </button>
                <div class="categories-strip flex items-center gap-2 overflow-x-auto scrollbar-none">
                    <a href="{{ route('articles.index') }}"
                       class="category-chip {{ !request('categorie') && request()->routeIs('home') ? 'is-active' : '' }} shrink-0">
                        <i class="fas fa-border-all hm-cats__ic" aria-hidden="true"></i>{{ __('Tous') }}
                    </a>
                    @foreach($homeCategories as $cat)
                    <a href="{{ route('articles.index', ['categorie' => $cat->slug]) }}"
                       class="category-chip shrink-0 t{{ $loop->index % 6 }}">
                        <span class="hm-cats__dot" aria-hidden="true"></span>{{ $cat->localized('name') }}
                        @if($cat->articles_count > 0)
                        <span class="hm-cats__n" aria-label="{{ trans_choice(':count article|:count articles', $cat->articles_count) }}">{{ $cat->articles_count }}</span>
                        @endif
                    </a>
                    @endforeach
                </div>
                <button type="button" class="categories-nav-arrow categories-nav-arrow--right" data-dir="1" aria-label="{{ __('Catégories suivantes') }}">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Scroll indicator --}}
    <a href="#articles"
       class="hero-scroll-indicator absolute bottom-28 md:bottom-36 right-6 sm:right-10 w-12 h-12 rounded-full border border-gold-400/30 bg-dark-800/60 backdrop-blur flex items-center justify-center text-gold-400 hover:bg-gold-500 hover:text-dark-900 hover:border-gold-500 transition-all duration-300 animate-bounce z-10">
        <i class="fas fa-chevron-down text-sm"></i>
    </a>
</section>

{{-- ══════════════════════════════════════════════════════════
     SECTION: À LA UNE
══════════════════════════════════════════════════════════ --}}
<section id="articles" class="pt-6 pb-14 sm:py-20 bg-dark-900 relative overflow-hidden"
    @if($articlesImage && $articlesImage->isVisible())
        style="--articles-bg-image: url('{{ $articlesImage->image_url }}');"
    @endif
>
    <div class="section-watermark-bg"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 relative">

        {{-- ── En-tête centré style presse ── --}}
        <div class="featured-title-wrap mb-6 sm:mb-12 reveal">
            <div class="featured-title-line"></div>
            <div class="featured-title-badge shrink-0">
                <span class="featured-title-dot"></span>
                <span class="featured-title-text">{{ __('À la une') }}</span>
                <span class="featured-title-dot"></span>
            </div>
            <div class="featured-title-line reverse"></div>
        </div>

        @if(($homeArticles ?? collect())->isNotEmpty())
        @php
            $mainArt  = $homeArticles->first();
            $listArts = $homeArticles->slice(1, 5)->values();
            // Pictogramme de rubrique (aussi utilisé quand l'article n'a pas d'image).
            $artIcon = fn ($art) => match (true) {
                ! $art->category => 'fa-newspaper',
                str_contains($art->category->slug, 'nature') => 'fa-leaf',
                str_contains($art->category->slug, 'gastro') => 'fa-utensils',
                str_contains($art->category->slug, 'destination') => 'fa-location-dot',
                str_contains($art->category->slug, 'portrait') => 'fa-user',
                str_contains($art->category->slug, 'art') => 'fa-shirt',
                str_contains($art->category->slug, 'culture') => 'fa-landmark',
                default => 'fa-newspaper',
            };
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-[1.55fr_1fr] gap-6 lg:gap-8 items-start">

            {{-- Article à la une --}}
            @if($mainArt)
            @php
                // Comme sur la page article : le compte « Super Admin » n'est jamais affiché publiquement,
                // et l'auteur n'est pas répété parmi les contributeurs.
                $isSuperAdmin = fn ($u) => strcasecmp(trim((string) ($u?->full_name ?? '')), 'Super Admin') === 0;
                $mainPeople = collect([$mainArt->author])->merge($mainArt->display_uploaders)
                    ->filter()->reject($isSuperAdmin)->unique('id')->values();
                $mainAuthor = $mainPeople->first();
                $mainContributors = $mainPeople->slice(1);
            @endphp
            <article class="ti-feat group reveal">
                <div class="ti-feat__media">
                    @if($mainArt->cover_url)
                        <img src="{{ $mainArt->cover_url }}" alt="{{ $mainArt->cover_alt ?: $mainArt->localized('title') }}" decoding="async">
                    @else
                        <span class="ti-feat__placeholder" aria-hidden="true"><i class="fas {{ $artIcon($mainArt) }}"></i></span>
                    @endif
                    <div class="ti-feat__top">
                        <span class="ti-feat__hot"><i class="fas fa-wand-magic-sparkles" aria-hidden="true"></i>{{ __('Dernier paru') }}</span>
                        <div class="ti-feat__actions">
                            @include('partials.place-card-fav', ['providerId' => $mainArt->id, 'name' => $mainArt->localized('title'), 'favType' => 'article', 'favIcon' => 'bookmark', 'favClass' => 'ti-round'])
                            <button type="button" class="ti-round" data-place-share="{{ route('articles.show', $mainArt->slug_fr) }}" data-place-title="{{ $mainArt->localized('title') }}" aria-label="{{ __('Partager :name', ['name' => $mainArt->localized('title')]) }}" title="{{ __('Partager') }}"><i class="fas fa-share-nodes" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    @if($mainArt->reading_time)
                        <span class="ti-feat__time"><i class="far fa-clock" aria-hidden="true"></i>{{ trans_choice(':count min de lecture|:count min de lecture', $mainArt->reading_time) }}</span>
                    @endif
                </div>
                <div class="ti-feat__body">
                    <p class="ti-feat__meta">
                        @if($mainArt->category)
                            <span class="ti-feat__cat"><i class="fas {{ $artIcon($mainArt) }}" aria-hidden="true"></i>{{ $mainArt->category->localized('name') }}</span>
                        @endif
                        @if($mainArt->published_at)
                            <span><i class="far fa-calendar" aria-hidden="true"></i>{{ $mainArt->published_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                        @endif
                        @if($mainArt->views_count)
                            <span><i class="far fa-eye" aria-hidden="true"></i>{{ trans_choice(':count lecture|:count lectures', $mainArt->views_count) }}</span>
                        @endif
                    </p>
                    <h2 class="ti-feat__title"><a href="{{ route('articles.show', $mainArt->slug_fr) }}" class="ti-feat__link">{{ $mainArt->localized('title') }}</a></h2>
                    @if($mainArt->excerpt_fr)
                        <p class="ti-feat__excerpt">{{ $mainArt->localized('excerpt') }}</p>
                    @endif
                </div>
                <div class="ti-feat__foot">
                    @if($mainAuthor)
                        <span class="ti-feat__author">
                            <span class="ti-feat__avatar" aria-hidden="true">{{ $mainAuthor->initials }}</span>
                            <span>{{ $mainAuthor->full_name }}
                                @if($mainContributors->isNotEmpty())<small>{{ __('avec') }} {{ $mainContributors->take(2)->pluck('first_name')->join(', ') }}</small>@endif
                            </span>
                        </span>
                    @else
                        <span></span>
                    @endif
                    <span class="ti-cta" aria-hidden="true">{{ __('Lire l\'article') }}<i class="fas fa-arrow-right"></i></span>
                </div>
            </article>
            @endif

            {{-- À lire aussi --}}
            <aside class="ti-readlist reveal" aria-labelledby="ti-readlist-title">
                <div class="ti-readlist__head">
                    <h3 id="ti-readlist-title"><i class="fas fa-book-open" aria-hidden="true"></i>{{ __('À lire aussi') }}</h3>
                </div>
                @forelse($listArts as $i => $art)
                    <a href="{{ route('articles.show', $art->slug_fr) }}" class="ti-readlist__item group">
                        <span class="ti-readlist__num" aria-hidden="true">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="min-w-0">
                            @if($art->category)<span class="ti-readlist__cat">{{ $art->category->localized('name') }}</span>@endif
                            <span class="ti-readlist__title">{{ $art->localized('title') }}</span>
                            <span class="ti-readlist__meta">
                                @if($art->reading_time){{ $art->reading_time }} {{ __('min') }} · @endif{{ $art->published_at?->locale(app()->getLocale())->translatedFormat('j M') }}
                            </span>
                        </span>
                        <span class="ti-readlist__thumb">
                            @if($art->cover_url)
                                <img src="{{ $art->cover_url }}" alt="" loading="lazy" decoding="async">
                            @else
                                <i class="fas {{ $artIcon($art) }}" aria-hidden="true"></i>
                            @endif
                        </span>
                    </a>
                @empty
                    <p class="text-[#557466] text-sm py-4">{{ __('Aucun article supplémentaire.') }}</p>
                @endforelse
                <a href="{{ route('articles.index') }}" class="ti-outline-btn">
                    {{ __('Voir tous les articles') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </a>
            </aside>
        </div>
        @include('partials.place-card-script')

        @else
        {{-- Fallback : aucun article --}}
        <div class="text-center py-16 rounded-2xl border border-dashed border-white/10 bg-dark-800/40">
            <i class="fas fa-newspaper text-dark-600 text-5xl mb-4"></i>
            <p class="text-gray-500 font-elegant text-lg mb-4">{{ __('Aucun article publié pour le moment.') }}</p>
            <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl btn-primary font-bold text-sm">
                <i class="fas fa-plus text-xs"></i> {{ __('Publier le premier article') }}
            </a>
        </div>
        @endif

    </div>
</section>

{{-- « Autour de moi » : lieux proches et ouverts, liste + carte (remplace la sélection « À découvrir en Côte d'Ivoire »). --}}
@include('partials.nearby-explorer', ['embedded' => true])

{{-- ══════════════════════════════════════════════════════════
     SECTION : ANNUAIRE PRESTATAIRES
══════════════════════════════════════════════════════════ --}}
<section id="annuaire" class="anx2-section py-12 sm:py-16 relative overflow-clip"
    @if($annuaireImage && $annuaireImage->isVisible())
        style="--annuaire-bg-image: url('{{ $annuaireImage->image_url }}');"
    @endif
>
    <div class="section-watermark-bg"></div>
    @php
        // Modèle « annuaire » (déc. 2026) : icônes dessinées pour la section, une par secteur.
        $anxSvg = fn (string $body, bool $stroke = false) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"'
            .($stroke ? ' fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"' : ' fill="currentColor" fill-rule="evenodd"').'>'.$body.'</svg>';
        $anxIco = [
            'all' => $anxSvg('<rect x="3.2" y="3.2" width="7.3" height="7.3" rx="2.2"/><rect x="13.5" y="3.2" width="7.3" height="7.3" rx="2.2"/><rect x="3.2" y="13.5" width="7.3" height="7.3" rx="2.2"/><rect x="13.5" y="13.5" width="7.3" height="7.3" rx="2.2"/>', true),
            'hotels' => $anxSvg('<path d="M3 5.5v14M3 14.5h18v5M21 14.5v-2.6a3 3 0 0 0-3-3h-7.4v5.6"/><circle cx="6.9" cy="10.6" r="2.1"/>', true),
            'restaurants' => $anxSvg('<path d="M5 2.8v5.4a2.7 2.7 0 0 0 2.7 2.7v0a2.7 2.7 0 0 0 2.7-2.7V2.8M7.7 2.8v18.4M18.4 21.2V2.8c-2.6.9-4 3.6-4 7.4v3.6h4"/>', true),
            'sites-touristiques' => $anxSvg('<path d="M8.9 4.5h6.2l1.4 2.2h3.2a1.8 1.8 0 0 1 1.8 1.8v9.3a1.8 1.8 0 0 1-1.8 1.8H4.3a1.8 1.8 0 0 1-1.8-1.8V8.5a1.8 1.8 0 0 1 1.8-1.8h3.2l1.4-2.2z"/><circle cx="12" cy="12.9" r="3.6"/>', true),
            'agences-voyages' => $anxSvg('<path d="M17.2 2.8a4.3 4.3 0 0 0-4.3 4.3c0 3 4.3 7 4.3 7s4.3-4 4.3-7a4.3 4.3 0 0 0-4.3-4.3z"/><circle cx="17.2" cy="7.1" r="1.5"/><path d="M2.5 15.6l3.1-1.2c1-.4 2.1-.3 3 .2l2.7 1.6h2.8a1.4 1.4 0 0 1 0 2.8h-3.6M2.5 20.8l4-1.4 6 1.6 7.5-3.8a1.5 1.5 0 0 0-1.4-2.6l-4.2 1.9"/>', true),
            'loisirs-culture' => $anxSvg('<path d="M6 4.5h12l-1.3 4.2a7.2 7.2 0 0 1-9.4 0L6 4.5zM8.2 11.3 9.5 20h5l1.3-8.7M9.5 4.5v3.2M14.5 4.5v3.2M12 4.5v3.6M9.2 14.6h5.6M9.6 17.3h4.8"/>', true),
            'transports' => $anxSvg('<path d="M5.4 10.2 7 5.9A2 2 0 0 1 8.9 4.6h6.2A2 2 0 0 1 17 5.9l1.6 4.3M3.6 17.6v-4.9a2.5 2.5 0 0 1 2.5-2.5h11.8a2.5 2.5 0 0 1 2.5 2.5v4.9zM6 17.6v2.1M18 17.6v2.1"/><circle cx="7.4" cy="13.9" r="1" fill="currentColor"/><circle cx="16.6" cy="13.9" r="1" fill="currentColor"/>', true),
            'pin' => $anxSvg('<path d="M12 1.8a7.7 7.7 0 0 0-7.7 7.7c0 5.5 6.2 11.7 7 12.4.4.4 1 .4 1.4 0 .8-.7 7-6.9 7-12.4A7.7 7.7 0 0 0 12 1.8zm0 4.8a2.9 2.9 0 1 1 0 5.8 2.9 2.9 0 0 1 0-5.8z"/>'),
            'search' => $anxSvg('<circle cx="10.8" cy="10.8" r="6.8"/><path d="M16 16l4.8 4.8"/>', true),
            'chev' => $anxSvg('<path d="M5.5 9l6.5 6.5L18.5 9"/>', true),
            'arrow' => $anxSvg('<path d="M4.5 12h14.5M13.5 6l6 6-6 6"/>', true),
        ];
        $anxCities = \App\Models\Provider::where('status', 'active')->whereNotNull('city')->where('city', '!=', '')->distinct()->orderBy('city')->pluck('city');
        $anxBudgets = ['budget' => __('Économique'), 'mid' => __('Standard'), 'premium' => __('Premium')];
    @endphp
    <div class="anx2 relative">
        {{-- Bandeau : badge, titre (« Côte d'Ivoire » en orange, trait orange), accroche ; photo de plage à droite. --}}
        @include('partials.home.section-banner', [
            'uid' => 'anx',
            'titleSize' => 3.3,
            'bannerKey' => 'annuaire',
            'photo' => \App\Models\HomeSectionBanner::urlFor('annuaire'),
            'photoPos' => '50% 55%',
            'badgeIcon' => $anxIco['all'],
            'badge' => __('Annuaire des prestataires'),
            'titleA' => __('Les meilleures adresses'),
            'titleB' => __('de Côte d\'Ivoire'),
            'lead1' => __('Hôtels, restaurants, guides touristiques, artisans…'),
            'lead2' => __('Découvrez notre sélection d\'adresses de qualité, vérifiées et notées.'),
            'stats' => array_merge(
                [['icon' => $anxIco['pin'], 'value' => \App\Models\Provider::where('status', 'active')->count(), 'label' => \App\Models\HomeSectionBanner::text('annuaire', 'stat_label', __('Adresses vérifiées')), 'url' => route('providers.index')]],
                ($homeProviderCategories ?? collect())->take(3)->map(fn ($pc) => [
                    'icon' => $anxIco[$pc->slug] ?? $anxIco['all'],
                    'label' => $pc->localized('name'),
                    'url' => route('providers.index', ['categorie' => $pc->slug]),
                ])->all()
            ),
            'btnLabel' => __('Explorer l\'annuaire'),
            'btnUrl' => route('providers.index'),
            'arrow' => $anxIco['arrow'],
        ])

        <div class="anx-grid">
            {{-- Colonne verte « Affiner ma recherche » : envoie vers l'annuaire avec les filtres qu'il accepte (q, categorie, ville, prix). --}}
            {{-- Mobile et tablette : le panneau de filtres reste replié derrière ce bouton. --}}
            <button type="button" class="anx-filter-btn" id="anx-filter-btn" aria-expanded="false" aria-controls="anx-side">{!! $anxIco['search'] !!}{{ __('Filtres') }}<span class="anx-filter-btn__chev" aria-hidden="true">{!! $anxIco['chev'] !!}</span></button>
            <aside class="anx-side reveal" id="anx-side">
                <form method="GET" action="{{ route('providers.index') }}" role="search" class="anx-form">
                    <p class="anx-side__title">{!! $anxIco['pin'] !!}{{ __('Affiner ma recherche') }}</p>
                    <div class="relative" id="annuaireSearchWrap">
                        <div class="anx-field anx-field--search">
                            <span class="anx-field__ico">{!! $anxIco['search'] !!}</span>
                            <label for="annuaireSearchInput" class="sr-only">{{ __('Rechercher une adresse') }}</label>
                            <input type="text" name="q" id="annuaireSearchInput" autocomplete="off" placeholder="{{ __('Adresse, établissement, ville…') }}">
                        </div>
                        <div id="annuaireSearchResults"
                             class="hidden absolute z-30 top-full left-0 right-0 mt-2 rounded-xl border border-white/10 bg-dark-800 shadow-2xl shadow-green-950/40 overflow-hidden max-h-80 overflow-y-auto"></div>
                    </div>

                    <label class="anx-side__label" for="anx-cat">{{ __('Catégorie') }}</label>
                    <div class="anx-field">
                        <span class="anx-field__ico">{!! $anxIco['all'] !!}</span>
                        <select name="categorie" id="anx-cat">
                            <option value="">{{ __('Toutes les catégories') }}</option>
                            @foreach(($homeProviderCategories ?? collect()) as $pc)
                                <option value="{{ $pc->slug }}">{{ $pc->localized('name') }}</option>
                            @endforeach
                        </select>
                        <span class="anx-field__chev">{!! $anxIco['chev'] !!}</span>
                    </div>

                    <label class="anx-side__label" for="anx-city">{{ __('Ville / Région') }}</label>
                    <div class="anx-field">
                        <span class="anx-field__ico is-pin">{!! $anxIco['pin'] !!}</span>
                        <select name="ville" id="anx-city">
                            <option value="">{{ __('Toutes les villes') }}</option>
                            @foreach($anxCities as $cityName)
                                <option value="{{ $cityName }}">{{ $cityName }}</option>
                            @endforeach
                        </select>
                        <span class="anx-field__chev">{!! $anxIco['chev'] !!}</span>
                    </div>

                    {{-- Budget : l'annuaire filtre sur une seule gamme ; un second clic sur la case cochée la décoche. --}}
                    <fieldset class="anx-budget">
                        <legend class="anx-side__label">{{ __('Budget') }}</legend>
                        @foreach($anxBudgets as $value => $label)
                            <label class="anx-check"><input type="radio" name="prix" value="{{ $value }}" data-anx-uncheck><span class="anx-check__box" aria-hidden="true"></span>{{ $label }}</label>
                        @endforeach
                    </fieldset>

                    <button type="submit" class="anx-submit">{!! $anxIco['search'] !!}{{ __('Rechercher') }}</button>
                </form>
            </aside>

            <div class="anx-main">
                {{-- Secteurs en tuiles : la grille du dessous affiche sur place les adresses du secteur choisi. --}}
                <nav class="anx-tiles" id="anx-tiles" @if(($homeProviderCategories ?? collect())->isNotEmpty()) role="tablist" aria-label="{{ __('Secteurs de l\'annuaire') }}" @endif>
                    @if(($homeProviderCategories ?? collect())->isNotEmpty())
                        <button type="button" role="tab" id="annuaire-tab-all" aria-selected="true" aria-controls="annuaire-panel-all" data-annuaire-tab="all" class="annuaire-tab anx-tile is-active">
                            <span class="anx-tile__ico">{!! $anxIco['all'] !!}</span><span class="anx-tile__label">{{ \App\Models\HomeSectionBanner::text('annuaire', 'all_label', __('Toutes les adresses')) }}</span>
                        </button>
                        @foreach($homeProviderCategories as $pc)
                            <button type="button" role="tab" id="annuaire-tab-{{ $pc->slug }}" aria-selected="false" aria-controls="annuaire-panel-{{ $pc->slug }}" data-annuaire-tab="{{ $pc->slug }}" class="annuaire-tab anx-tile">
                                <span class="anx-tile__ico">{!! $anxIco[$pc->slug] ?? $anxIco['all'] !!}</span><span class="anx-tile__label">{{ $pc->localized('name') }}</span>
                            </button>
                        @endforeach
                    @else
                        <a href="{{ route('providers.index') }}" class="anx-tile"><span class="anx-tile__ico">{!! $anxIco['all'] !!}</span><span class="anx-tile__label">{{ __('Explorer l\'annuaire') }}</span></a>
                    @endif
                </nav>

                <div class="anx-feat-head">
                    <h3 class="anx-feat-title">{{ \App\Models\HomeSectionBanner::text('annuaire', 'featured_title', __('Nos adresses à la une')) }}</h3>
                    <a href="{{ route('establishments.index') }}" class="anx-all">{{ __('Voir tout') }}{!! $anxIco['arrow'] !!}</a>
                </div>

            <div class="reveal scroll-mt-24" id="annuaire-panels">
                {{-- Panneau « Tous » : l'établissement mis en avant de chaque secteur (mêmes données que les pages /residences-hotels, /restaurants…) --}}
                <div id="annuaire-panel-all" role="tabpanel" aria-labelledby="annuaire-tab-all" data-annuaire-panel="all">
                    <div class="anx-cards">
                        {{-- Offres de chaque secteur (chambres, plats, activités, circuits, trajets), pas l'annuaire des prestataires. --}}
                        @forelse(($homeSectorFeatured ?? collect()) as $it)
                            @include('partials.home-sector-card', ['it' => $it, 'showSector' => true])
                        @empty
                            <div class="anx-empty text-center text-gray-500 text-sm py-10 rounded-2xl border border-dashed border-white/10 bg-dark-800/40">
                                {{ __('Aucune offre pour le moment.') }}
                            </div>
                        @endforelse
                    </div>
                </div>

                {{-- Un panneau par secteur (masqués tant que l'onglet n'est pas choisi) --}}
                @foreach(($homeProviderCategories ?? collect()) as $pc)
                <div id="annuaire-panel-{{ $pc->slug }}" role="tabpanel" aria-labelledby="annuaire-tab-{{ $pc->slug }}" data-annuaire-panel="{{ $pc->slug }}" hidden>
                    @php $showcase = $homeSectorShowcase[$pc->slug] ?? null; @endphp
                    <div class="anx-cards">
                        @if($showcase)
                            @forelse($showcase['items'] as $it)
                                @include('partials.home-sector-card', ['it' => $it])
                            @empty
                            <div class="anx-empty text-center text-gray-500 text-sm py-10 rounded-2xl border border-dashed border-white/10 bg-dark-800/40">
                                {{ __('Aucune offre dans «') }} {{ $pc->localized('name') }} {{ __('» pour le moment.') }}
                            </div>
                            @endforelse
                        @else
                            @forelse(($homeProvidersBySector[$pc->slug] ?? collect()) as $p)
                                @include('partials.home-provider-card', ['p' => $p])
                            @empty
                            <div class="anx-empty text-center text-gray-500 text-sm py-10 rounded-2xl border border-dashed border-white/10 bg-dark-800/40">
                                {{ __('Aucun prestataire actif dans «') }} {{ $pc->localized('name') }} {{ __('» pour le moment.') }}
                            </div>
                            @endforelse
                        @endif
                    </div>
                    <a href="{{ $showcase['index_url'] ?? route('providers.index', ['categorie' => $pc->slug]) }}"
                       class="anx-more">
                        {{ __('Voir tout :') }} {{ $pc->localized('name') }} <i class="fas fa-arrow-right text-xs"></i>
                    </a>
                </div>
                @endforeach
            </div>
            </div>
        </div>
    </div>
</section>

{{-- Bannière publicitaire (Administration › Bannières publicitaires) --}}
@include('partials.home-promo-banner', ['placement' => 'after_annuaire'])

<script>
(function () {
    // Bouton « Filtres » (mobile et tablette) : ouvre ou ferme le panneau de recherche.
    const sec = document.getElementById('annuaire');
    const btn = document.getElementById('anx-filter-btn');
    const side = document.getElementById('anx-side');
    if (!sec || !btn || !side) return;
    sec.classList.add('anx-js');
    btn.addEventListener('click', function () {
        const open = !side.classList.contains('is-open');
        side.classList.toggle('is-open', open);
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
})();
(function () {
    const tabs = document.querySelectorAll('[data-annuaire-tab]');
    const panels = document.querySelectorAll('[data-annuaire-panel]');
    const wrap = document.getElementById('annuaire-panels');
    if (!tabs.length || !panels.length) return;

    function select(key, scroll) {
        tabs.forEach(function (t) {
            const on = t.getAttribute('data-annuaire-tab') === key;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach(function (p) {
            p.hidden = p.getAttribute('data-annuaire-panel') !== key;
        });
        // Sur mobile / tablette la grille est sous le menu : on l'amène à l'écran.
        if (scroll && wrap && window.innerWidth < 1024) {
            wrap.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    tabs.forEach(function (t) {
        t.addEventListener('click', function () { select(t.getAttribute('data-annuaire-tab'), true); });
    });
})();
// Budget : cases à choix unique qui se décochent d'un second clic (aucune gamme = tous les budgets).
document.querySelectorAll('[data-anx-uncheck]').forEach(function (r) {
    r.addEventListener('mousedown', function () { r.dataset.was = r.checked ? '1' : ''; });
    r.addEventListener('click', function () { if (r.dataset.was) { r.checked = false; r.dataset.was = ''; } });
});
</script>

<script>
(function () {
    const input = document.getElementById('annuaireSearchInput');
    const results = document.getElementById('annuaireSearchResults');
    if (!input || !results) return;

    const suggestionsUrl = @json(route('search.suggestions'));
    let debounceTimer = null;
    let controller = null;

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[c]));
    }

    function renderResults(items) {
        if (!items.length) {
            results.innerHTML = '<p class="px-4 py-3.5 text-gray-500 text-sm">Aucun résultat.</p>';
            results.classList.remove('hidden');
            return;
        }
        results.innerHTML = items.map((item) => `
            <a href="${item.url}" class="flex items-center gap-3 px-4 py-3 hover:bg-white/5 transition border-b border-white/5 last:border-0">
                <span class="w-8 h-8 shrink-0 rounded-lg bg-gold-500/10 border border-gold-500/20 flex items-center justify-center">
                    <i class="fas fa-location-dot text-gold-400/80 text-xs"></i>
                </span>
                <span class="min-w-0">
                    <span class="block text-white text-sm font-semibold truncate">${escapeHtml(item.name)}</span>
                    <span class="block text-gray-500 text-xs truncate">${escapeHtml([item.category, item.city].filter(Boolean).join(' · ') || {{ \Illuminate\Support\Js::from(__('Établissement')) }})}</span>
                </span>
            </a>
        `).join('');
        results.classList.remove('hidden');
    }

    function search(q) {
        if (controller) controller.abort();
        controller = new AbortController();

        fetch(`${suggestionsUrl}?q=${encodeURIComponent(q)}`, { signal: controller.signal, headers: { 'Accept': 'application/json' } })
            .then((r) => r.json())
            .then((data) => renderResults(data.results || []))
            .catch((e) => { if (e.name !== 'AbortError') results.classList.add('hidden'); });
    }

    input.addEventListener('input', () => {
        const q = input.value.trim();
        clearTimeout(debounceTimer);
        if (q.length < 2) {
            results.classList.add('hidden');
            return;
        }
        debounceTimer = setTimeout(() => search(q), 250);
    });

    input.addEventListener('focus', () => {
        if (input.value.trim().length >= 2 && results.innerHTML) results.classList.remove('hidden');
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('#annuaireSearchWrap')) results.classList.add('hidden');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') results.classList.add('hidden');
    });
})();
</script>

{{-- ══════════════════════════════════════════════════════════
     BANNER : DÉCOUVERTES
══════════════════════════════════════════════════════════ --}}
{{-- [COMMENTÉ] section #decouvertes --}}
{{-- <section id="decouvertes" class="py-16 sm:py-24 bg-dark-800 relative overflow-hidden">
    <div class="absolute inset-0 opacity-5" style="background-color: rgba(235,110,0, 0.5); background-size: 20px 20px;"></div>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 relative">
        <div class="text-center max-w-2xl mx-auto mb-12 sm:mb-16 reveal">
            <p class="text-gold-400 text-xs tracking-[.25em] uppercase font-elegant mb-3">Explorer par thème</p>
            <h2 class="font-serif text-3xl sm:text-4xl font-bold mb-4">Nos rubriques</h2>
            <p class="text-[#0E3B2A] font-elegant text-xl font-light">Plongez dans la richesse et la diversité de la Côte d'Ivoire à travers nos sélections thématiques.</p>
        </div>

        @php
            $defaultCatIcons = ['fa-landmark','fa-palette','fa-leaf','fa-utensils','fa-map-location-dot','fa-gem','fa-camera','fa-music','fa-heart','fa-star'];
            $defaultCatColors = [
                'from-orange-900/40 to-orange-800/10 border-orange-700/20',
                'from-rose-900/30 to-rose-800/10 border-rose-700/20',
                'from-green-900/40 to-green-800/10 border-green-700/20',
                'from-orange-900/30 to-orange-800/10 border-orange-700/20',
                'from-green-900/30 to-green-800/10 border-green-700/20',
                'from-green-900/30 to-green-800/10 border-green-700/20',
                'from-green-900/30 to-green-800/10 border-green-700/20',
                'from-green-900/30 to-green-800/10 border-green-700/20',
            ];
        @endphp

        @if(($homeCategories ?? collect())->isNotEmpty())
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach($homeCategories->take(6) as $i => $cat)
            @php
                $catIcon  = $cat->icon ?: ($defaultCatIcons[$i % count($defaultCatIcons)]);
                $catColor = $defaultCatColors[$i % count($defaultCatColors)];
            @endphp
            <a href="{{ route('articles.index', ['categorie' => $cat->slug]) }}"
               class="group {{ $catColor }} border rounded-2xl p-5 text-center hover:scale-105 transition-all duration-300 reveal">
                <div class="w-12 h-12 rounded-xl bg-white/5 group-hover:bg-gold-500/15 flex items-center justify-center mx-auto mb-3 transition">
                    <i class="fas {{ $catIcon }} text-gold-400 text-lg group-hover:scale-110 transition-transform"></i>
                </div>
                <p class="text-white text-sm font-semibold font-serif">{{ $cat->localized('name') }}</p>
                <p class="text-gray-500 text-xs mt-1">
                    {{ $cat->articles_count > 0 ? $cat->articles_count.' article'.($cat->articles_count > 1 ? 's' : '') : __('Bientôt') }}
                </p>
            </a>
            @endforeach
        </div>
        @else
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            @foreach([__('Patrimoine'),__('Art & Culture'),__('Nature'),__('Gastronomie'),__('Destinations'),__('Art de vivre')] as $i => $label)
            @php $colors = ['from-orange-900/40 to-orange-800/10 border-orange-700/20','from-rose-900/30 to-rose-800/10 border-rose-700/20','from-green-900/40 to-green-800/10 border-green-700/20','from-orange-900/30 to-orange-800/10 border-orange-700/20','from-green-900/30 to-green-800/10 border-green-700/20','from-green-900/30 to-green-800/10 border-green-700/20']; $icons = ['fa-landmark','fa-palette','fa-leaf','fa-utensils','fa-map-location-dot','fa-gem']; @endphp
            <a href="{{ route('articles.index') }}" class="group {{ $colors[$i] }} border rounded-2xl p-5 text-center hover:scale-105 transition-all duration-300 reveal">
                <div class="w-12 h-12 rounded-xl bg-white/5 group-hover:bg-gold-500/15 flex items-center justify-center mx-auto mb-3 transition">
                    <i class="fas {{ $icons[$i] }} text-gold-400 text-lg group-hover:scale-110 transition-transform"></i>
                </div>
                <p class="text-white text-sm font-semibold font-serif">{{ $label }}</p>
                <p class="text-gray-500 text-xs mt-1">Bientôt</p>
            </a>
            @endforeach
        </div>
        @endif
    </div>
</section> --}}

{{-- ══════════════════════════════════════════════════════════
     SECTION : RÉGIONS TOURISTIQUES
══════════════════════════════════════════════════════════ --}}
@if(($homeTouristCities ?? collect())->isNotEmpty())
<style>
/* ════════════════════════════════════════════════════════════
   RÉGIONS TOURISTIQUES — Design asymétrique cinématique
   ════════════════════════════════════════════════════════════ */

/* Entrée hero (gauche) */
@@keyframes rt2-hero-in {
    from { opacity:0; transform: translateX(-50px) scale(.97); }
    to   { opacity:1; transform: translateX(0)     scale(1);   }
}
/* Entrée cards droite (stagger) */
@@keyframes rt2-side-in {
    from { opacity:0; transform: translateX(40px); }
    to   { opacity:1; transform: translateX(0);    }
}
/* Entrée strip bas */
@@keyframes rt2-strip-in {
    from { opacity:0; transform: translateY(30px); }
    to   { opacity:1; transform: translateY(0);    }
}
/* Shimmer sweep */
@@keyframes rt2-sweep {
    from { left: -60%; }
    to   { left: 130%; }
}
/* Pulsation dorée badge */
@@keyframes rt2-pulse {
    0%,100% { box-shadow: 0 0 0 0 rgba(235,110,0,.55); }
    60%     { box-shadow: 0 0 0 8px rgba(235,110,0,0); }
}
/* Ligne dorée animée (hero) */
@@keyframes rt2-line {
    from { width: 0; opacity:0; }
    to   { width: 3rem; opacity:1; }
}
/* Scroll indicator bounce */
@@keyframes rt2-bounce-x {
    0%,100% { transform: translateX(0); }
    50%     { transform: translateX(5px); }
}

/* ── Images de fond configurables (back-office) des 6 sections d'accueil ──
   Rôle visuel commun aux 6 : simple filigrane texturé derrière le contenu,
   jamais un visuel « héros » à cadrer précisément — d'où le voile crème à
   55% qui les recouvre systématiquement, quel que soit l'écran.
   `background-size: cover` : remplit toute la section sans aucune bande
   crème résiduelle en haut/bas (le souci d'espace entre sections observé
   en production avec `contain`). Contrepartie assumée (demande explicite) :
   sur les sections plus hautes que larges, `cover` recadre les bords
   gauche/droite de l'image — les montages qui ont leur sujet sur les bords
   (ex. collage régions touristiques) perdent alors ce sujet, ne laissant
   que le filigrane central quasi invisible. */
.section-watermark-bg {
    position: absolute;
    inset: 0;
    background-repeat: no-repeat;
    /* Largeur fixée à 1920px (comme la largeur native des images) sur toutes
       les sections : avec `cover` seul, une section dont la hauteur diffère
       lègèrement de l'image (ex. Articles, 864px de haut réel vs ~883px de
       section) force un zoom horizontal légèrement différent des autres
       sections, ce qui décale les motifs de bordure (zigzags, rayures) d'une
       section à l'autre. Fixer la largeur à 1920px garde le même recadrage
       partout ; seule la hauteur continue de s'adapter à la section. */
    background-size: max(100%, 1920px) 100%, max(100%, 1920px) 100% !important;
    background-position: center center;
    pointer-events: none;
}
#regions-touristiques .section-watermark-bg {
    background-image:
        linear-gradient(rgba(255,255,255, 0.7), rgba(255,255,255, 0.7)), var(--regions-bg-image, none);
}
#annuaire .section-watermark-bg {
    background-image:
        linear-gradient(rgba(255,255,255, 0.7), rgba(255,255,255, 0.7)), var(--annuaire-bg-image, none);
}
#cultures-ivoiriennes .section-watermark-bg {
    background-image:
        linear-gradient(rgba(255,255,255, 0.7), rgba(255,255,255, 0.7)), var(--cultures-bg-image, none);
}
/* Titre des cartes ethnies : posé sur un dégradé réellement sombre
   (from-green-950/85), non affecté par le pont de thème clair — couleur
   fixée en dur (text-white y était réécrit en noir par le pont, invisible). */
#cultures-ivoiriennes .cti-title { color: #ffffff !important; }
#cultures-ivoiriennes a.group:hover .cti-title { color: #FFFFFF !important; }
#evenements .section-watermark-bg {
    background-image:
        linear-gradient(rgba(255,255,255, 0.7), rgba(255,255,255, 0.7)), var(--evenements-bg-image, none);
}
#partenaires .section-watermark-bg {
    background-image:
        linear-gradient(rgba(255,255,255, 0.7), rgba(255,255,255, 0.7)), var(--partenaires-bg-image, none);
}
#articles .section-watermark-bg {
    background-image:
        linear-gradient(rgba(255,255,255, 0.7), rgba(255,255,255, 0.7)), var(--articles-bg-image, none);
}

/* ── Panneaux colorés derrière les cartes (charte « Le Joyau ») ──────────────
   Les sections gardent leur fond ; le bloc qui regroupe les cartes devient un panneau Vert Ivoire
   aux coins arrondis, et les cartes restent blanches par-dessus (aplat, aucun dégradé). */
html:not(.dark) #articles .max-w-7xl > .grid,
html:not(.dark) #art-creations .max-w-7xl > .grid {
    background-color: #006B3F; border-radius: 28px; padding: 22px;
}
/* Couleurs variées d'une section à l'autre, toutes issues de la charte : Vert Ivoire, Orange Ivoire et leurs nuances foncées. */
html:not(.dark) #art-creations .max-w-7xl > .grid { background-color: rgba(235, 110, 0, .18); } /* orange atténué */
@media (max-width: 640px) {
    html:not(.dark) #articles .max-w-7xl > .grid, html:not(.dark) #art-creations .max-w-7xl > .grid { border-radius: 20px; padding: 12px; }
}
/* Textes posés directement sur le panneau vert (état vide, mentions) : en blanc. */
html:not(.dark) #art-creations .max-w-7xl > .grid > p { color: #fff !important; border-color: rgba(255,255,255,.45) !important; }


/* ══ Modèle « régions » (déc. 2026), reproduit d'après la maquette fournie : bandeau photo, chiffres,
   barre verte « Explorer par thème », carrousel de cartes de villes (vague verte, nom, région), points. ══ */
#regions-touristiques.rgx-section { background: #FFFFFF; }
#regions-touristiques.rgx-section > .section-watermark-bg { display: none; }
#regions-touristiques.rgx-section::before, #regions-touristiques.rgx-section::after { content: ''; position: absolute; bottom: 0; z-index: 0; width: 230px; height: 200px; pointer-events: none; opacity: .55;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='36' height='36' viewBox='0 0 36 36'%3E%3Cpath d='M18 2 34 18 18 34 2 18z' fill='none' stroke='%23EE9A3A' stroke-width='2.4'/%3E%3Cpath d='M18 11 25 18 18 25 11 18z' fill='%23EE9A3A'/%3E%3C/svg%3E") 0 0 / 36px 36px;
    -webkit-mask-image: radial-gradient(circle at 0 100%, #000 30%, transparent 72%); mask-image: radial-gradient(circle at 0 100%, #000 30%, transparent 72%); }
#regions-touristiques.rgx-section::before { left: 0; }
#regions-touristiques.rgx-section::after { right: 0; -webkit-mask-image: radial-gradient(circle at 100% 100%, #000 30%, transparent 72%); mask-image: radial-gradient(circle at 100% 100%, #000 30%, transparent 72%); }
#regions-touristiques .rgx { z-index: 1; max-width: 1280px; margin: 0 auto; padding: 0 32px; }
#regions-touristiques .rgx-hero { position: relative; min-height: 300px; display: flex; align-items: center; }
#regions-touristiques .rgx-hero__photo { position: absolute; top: -64px; bottom: -30px; right: 0; width: 62%; background-size: cover; background-position: 50% 55%;
    -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 32%, #000 90%, transparent 100%), linear-gradient(180deg, #000 70%, transparent 100%); -webkit-mask-composite: source-in;
    mask-image: linear-gradient(90deg, transparent 0, #000 32%, #000 90%, transparent 100%), linear-gradient(180deg, #000 70%, transparent 100%); mask-composite: intersect; }
#regions-touristiques .rgx-hero__txt { position: relative; z-index: 1; max-width: 960px; padding: 0 0 26px 100px; }
#regions-touristiques .rgx-h { white-space: nowrap; }
#regions-touristiques .rgx-badge { display: inline-flex; align-items: center; gap: 9px; margin: 0; padding: 5px 16px 5px 5px; border-radius: 999px; background: #FDEFE3; color: #111111 !important; font-size: 15px; font-weight: 700; letter-spacing: .02em; text-transform: uppercase; }
#regions-touristiques .rgx-badge span { display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; border-radius: 50%; background: #EB6E00; color: #fff; }
#regions-touristiques .rgx-badge svg { width: 15px; height: 15px; }
#regions-touristiques .rgx-h { margin: 12px 0 0; font-size: clamp(34px, 2.6vw + 14px, 62px); font-weight: 800; line-height: 1.08; letter-spacing: -.02em; color: #111111 !important; }
#regions-touristiques .rgx-h em { position: relative; display: inline-block; font-style: normal; color: #111111 !important; }
#regions-touristiques .rgx-h em svg { position: absolute; left: 6%; right: 0; bottom: -.16em; width: 94%; height: .2em; color: #EB6E00; }
#regions-touristiques .rgx-lead { margin: 18px 0 0; font-size: 18px; font-weight: 500; line-height: 1.5; color: #111111 !important; }
#regions-touristiques .rgx-stats { display: flex; flex-wrap: wrap; gap: 14px; margin: 20px 0 0; padding: 0; list-style: none; }
#regions-touristiques .rgx-stats li { display: flex; align-items: center; gap: 12px; min-height: 64px; padding: 8px 22px 8px 16px; border-radius: 999px; background: #fff; box-shadow: 0 12px 28px -16px rgba(12,40,26,.45); }
#regions-touristiques .rgx-stats__ico { width: 34px; height: 34px; color: #EB6E00; flex: none; }
#regions-touristiques .rgx-stats__ico svg { display: block; width: 100%; height: 100%; }
#regions-touristiques .rgx-stats li > span:last-child { display: flex; flex-direction: column; font-size: 14px; font-weight: 500; line-height: 1.2; color: #111111 !important; }
#regions-touristiques .rgx-stats b { font-size: 21px; font-weight: 800; color: #111111; }
#regions-touristiques .rgx-stats .is-text { max-width: 96px; font-size: 16px !important; font-weight: 600 !important; }

#regions-touristiques .rgx-bar { position: relative; z-index: 1; display: flex; align-items: center; gap: 14px; margin: 34px 0 30px; padding: 12px 14px 12px 30px; border-radius: 999px; background: #006B3F; box-shadow: 0 18px 36px -22px rgba(12,40,26,.7); }
#regions-touristiques .rgx-bar__k { display: flex; align-items: center; gap: 12px; flex: none; margin: 0; padding-right: 22px; border-right: 1.5px solid rgba(255,255,255,.35); font-size: 20px; font-weight: 700; color: #fff !important; white-space: nowrap; }
#regions-touristiques .rgx-bar__k svg { width: 28px; height: 28px; }
#regions-touristiques .rgx-themes { display: flex; gap: 12px; flex: 1; min-width: 0; overflow-x: auto; scrollbar-width: none; padding: 2px; }
#regions-touristiques .rgx-themes::-webkit-scrollbar { display: none; }
#regions-touristiques .rgx-theme { flex: none; display: inline-flex; align-items: center; gap: 9px; height: 46px; padding: 0 20px 0 16px; border: 1.5px solid rgba(255,255,255,.75); border-radius: 999px; color: #fff !important; font-size: 16px; font-weight: 600; text-decoration: none; white-space: nowrap; transition: background .15s ease, border-color .15s ease; }
#regions-touristiques .rgx-theme svg { width: 22px; height: 22px; }
#regions-touristiques .rgx-theme:hover { background: rgba(255,255,255,.12); }
#regions-touristiques .rgx-theme.is-first { border-color: transparent; background: linear-gradient(180deg, #EB6E00, #EB6E00); box-shadow: 0 10px 20px -10px rgba(0,0,0,.5); }
#regions-touristiques .rgx-theme:focus-visible, #regions-touristiques .rgx-pick:focus-within { outline: 3px solid #F6A54F; outline-offset: 2px; }
#regions-touristiques .rgx-pick { position: relative; flex: none; display: flex; align-items: center; width: 240px; height: 50px; border-radius: 999px; background: #fff; }
#regions-touristiques .rgx-pick select { width: 100%; height: 100%; padding: 0 46px 0 22px !important; border: 0 !important; border-radius: 999px; background: transparent !important; box-shadow: none !important; outline: none; font-size: 16.5px; font-weight: 500; color: #111111 !important; -webkit-appearance: none; appearance: none; cursor: pointer; }
#regions-touristiques .rgx-pick > svg { position: absolute; right: 18px; width: 20px; height: 20px; color: #111111; pointer-events: none; }

#regions-touristiques .rgx-car { position: relative; z-index: 1; }
#regions-touristiques .rgx-track { --gap: 18px; display: flex; gap: var(--gap); overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; scrollbar-width: none; padding: 4px 2px 24px; }
#regions-touristiques .rgx-track::-webkit-scrollbar { display: none; }
#regions-touristiques .rgx-card { flex: 0 0 calc((100% - 3 * var(--gap)) / 4); scroll-snap-align: start; display: flex; flex-direction: column; overflow: hidden; border-radius: 22px; background: #fff; box-shadow: 0 16px 34px -20px rgba(12,40,26,.5); }
#regions-touristiques .rgx-card__media { position: relative; height: 290px; background: #006B3F; overflow: hidden; }
#regions-touristiques .rgx-card__media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: right center; transform: scale(1.3); transform-origin: 100% 62%; transition: transform .6s ease; }
#regions-touristiques .rgx-card:hover .rgx-card__media img { transform: scale(1.36); }
#regions-touristiques .rgx-card__star { position: absolute; z-index: 2; top: 16px; left: 16px; display: inline-flex; align-items: center; gap: 7px; height: 34px; padding: 0 14px 0 11px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 14.5px; font-weight: 600; }
#regions-touristiques .rgx-card__star svg { width: 17px; height: 17px; }
#regions-touristiques .rgx-card__wave { position: absolute; left: 0; right: 0; bottom: -1px; z-index: 1; width: 100%; height: 118px; fill: #006B3F; }
#regions-touristiques .rgx-card__wave .o { fill: #EB6E00; }
#regions-touristiques .rgx-card__cap { position: absolute; z-index: 2; left: 24px; right: 18px; bottom: 16px; }
#regions-touristiques .rgx-card__cap h3 { margin: 0; font-size: 28px; overflow-wrap: anywhere; font-weight: 800; line-height: 1.05; letter-spacing: -.01em; }
#regions-touristiques .rgx-card__cap h3 a { color: #fff !important; text-decoration: none; text-shadow: 0 2px 10px rgba(0,0,0,.35); }
#regions-touristiques .rgx-card__cap p { display: flex; align-items: center; gap: 6px; margin: 6px 0 0; font-size: 16px; font-weight: 600; color: #fff !important; }
#regions-touristiques .rgx-card__cap p svg { width: 19px; height: 19px; color: #F38A1E; }
#regions-touristiques .rgx-card__body { display: flex; flex: 1; flex-direction: column; padding: 18px 22px 22px; }
#regions-touristiques .rgx-card__txt { margin: 0; font-size: 16px; line-height: 1.5; color: #333333 !important; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; min-height: 4.5em; }
#regions-touristiques .rgx-card__stats { display: flex; gap: 10px; margin: 16px 0 0; padding: 0; list-style: none; }
#regions-touristiques .rgx-card__stats li { display: inline-flex; align-items: center; gap: 9px; height: 44px; padding: 0 16px 0 6px; border-radius: 999px; background: #FBF7F1; font-size: 16px; font-weight: 600; color: #111111 !important; }
#regions-touristiques .rgx-card__stats li span { display: inline-flex; align-items: center; justify-content: center; width: 34px; height: 34px; border-radius: 50%; background: #FDEFE3; color: #006B3F; }
#regions-touristiques .rgx-card__stats li span svg { width: 22px; height: 22px; }
#regions-touristiques .rgx-card__go { display: flex; align-items: center; justify-content: center; gap: 10px; height: 50px; margin-top: auto; border-radius: 999px; background: linear-gradient(180deg, #EB6E00, #EB6E00); color: #fff !important; font-size: 17px; font-weight: 700; text-decoration: none; box-shadow: 0 12px 22px -12px rgba(235,110,0,.9); transition: background .15s ease; }
#regions-touristiques .rgx-card__body .rgx-card__stats + .rgx-card__go, #regions-touristiques .rgx-card__txt + .rgx-card__stats { margin-top: 18px; }
#regions-touristiques .rgx-card__go svg { width: 20px; height: 20px; transition: transform .15s ease; }
#regions-touristiques .rgx-card__go:hover { background: #B85600; }
#regions-touristiques .rgx-card__go:hover svg { transform: translateX(3px); }
#regions-touristiques .rgx-arrow { position: absolute; z-index: 3; top: 205px; display: inline-flex; align-items: center; justify-content: center; width: 56px; height: 56px; padding: 0; border: 0; border-radius: 50%; background: #fff; color: #111111; box-shadow: 0 10px 24px -10px rgba(12,40,26,.55); cursor: pointer; }
#regions-touristiques .rgx-arrow svg { width: 26px; height: 26px; }
#regions-touristiques .rgx-arrow.is-prev { left: -26px; } #regions-touristiques .rgx-arrow.is-next { right: -26px; }
#regions-touristiques .rgx-arrow:disabled { opacity: .45; cursor: default; }
#regions-touristiques .rgx-arrow:not(:disabled):hover { color: #EB6E00; }
#regions-touristiques .rgx-foot { position: relative; z-index: 1; display: flex; align-items: center; justify-content: center; min-height: 34px; margin-top: 4px; }
#regions-touristiques .rgx-dots { display: flex; gap: 10px; }
#regions-touristiques .rgx-dots span { width: 13px; height: 13px; border-radius: 50%; background: #D8D6D0; }
#regions-touristiques .rgx-dots span.is-on { background: #006B3F; }
#regions-touristiques .rgx-all { position: absolute; right: 0; display: inline-flex; align-items: center; gap: 8px; font-size: 18px; font-weight: 700; color: #111111 !important; text-decoration: none; }
#regions-touristiques .rgx-all svg { width: 20px; height: 20px; }
#regions-touristiques .rgx-all:hover { color: #EB6E00 !important; }
@media (min-width: 0px) { /* contenu limité à 1280 px : version compacte à toutes les largeurs */
    #regions-touristiques .rgx-hero__txt { padding-left: 0; }
    #regions-touristiques .rgx-card__media { height: 250px; }
    #regions-touristiques .rgx-arrow { top: 180px; }
    #regions-touristiques .rgx-card__body { padding: 16px 16px 18px; }
    #regions-touristiques .rgx-card__txt { font-size: 15px; }
    #regions-touristiques .rgx-card__stats li { height: 40px; padding: 0 12px 0 4px; font-size: 14.5px; }
    #regions-touristiques .rgx-card__stats li span { width: 30px; height: 30px; }
    #regions-touristiques .rgx-theme { height: 42px; padding: 0 14px 0 12px; font-size: 14.5px; }
    #regions-touristiques .rgx-bar__k { font-size: 17px; padding-right: 14px; }
    #regions-touristiques .rgx-pick { width: 230px; margin-left: auto; }
    #regions-touristiques .rgx-bar { flex-wrap: wrap; border-radius: 28px; padding: 14px 18px 14px 24px; }
    #regions-touristiques .rgx-bar__k { border-right: 0; padding-right: 0; }
    #regions-touristiques .rgx-themes { order: 3; flex-basis: 100%; }
}
@media (max-width: 1279px) {
    #regions-touristiques .rgx-card { flex-basis: calc((100% - 2 * var(--gap)) / 3); }
}
@media (max-width: 1023px) {
    #regions-touristiques .rgx { padding: 0 20px; }
    #regions-touristiques .rgx-card { flex-basis: calc((100% - var(--gap)) / 2); }
    #regions-touristiques .rgx-arrow.is-prev { left: -10px; } #regions-touristiques .rgx-arrow.is-next { right: -10px; }
    #regions-touristiques .rgx-hero__photo { width: 75%; }
}
@media (max-width: 639px) {
    #regions-touristiques .rgx { padding: 0 14px; }
    #regions-touristiques .rgx-hero { min-height: 0; padding-top: 160px; }
    #regions-touristiques .rgx-hero__photo { top: -48px; bottom: auto; height: 240px; width: auto; left: calc(50% - 50vw); right: calc(50% - 50vw); -webkit-mask-image: linear-gradient(180deg, #000 55%, transparent); mask-image: linear-gradient(180deg, #000 55%, transparent); -webkit-mask-composite: source-over; mask-composite: add; }
    #regions-touristiques .rgx-badge { font-size: 12.5px; }
    #regions-touristiques .rgx-h { white-space: normal; }
    #regions-touristiques.rgx-section::before, #regions-touristiques.rgx-section::after { display: none; }
    #regions-touristiques .rgx-lead { font-size: 15.5px; }
    #regions-touristiques .rgx-stats { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
    #regions-touristiques .rgx-stats li { min-height: 56px; padding: 6px 12px; gap: 9px; border-radius: 18px; }
    #regions-touristiques .rgx-stats__ico { width: 28px; height: 28px; }
    #regions-touristiques .rgx-stats b { font-size: 18px; }
    #regions-touristiques .rgx-stats li > span:last-child { font-size: 12.5px; }
    #regions-touristiques .rgx-bar { margin: 24px 0 20px; padding: 14px; }
    #regions-touristiques .rgx-bar__k { font-size: 16px; }
    #regions-touristiques .rgx-pick { width: 100%; order: 4; margin: 0; }
    #regions-touristiques .rgx-card { flex-basis: 86%; }
    #regions-touristiques .rgx-arrow { display: none; }
    #regions-touristiques .rgx-foot { flex-direction: column; gap: 14px; }
    #regions-touristiques .rgx-all { position: static; font-size: 16px; }
}

/* ── Cultures ivoiriennes : modèle « bandeau photo + peuple à la une » ── */
#cultures-ivoiriennes.clx-section { padding-top: 0 !important; padding-bottom: 0 !important; background: #FFFFFF; }
#cultures-ivoiriennes.clx-section > .section-watermark-bg { display: none; }
#cultures-ivoiriennes .clx { z-index: 1; max-width: 1280px; margin: 0 auto; padding: 0 32px 104px; }
#cultures-ivoiriennes .clx-hero { position: relative; min-height: 400px; padding: 26px 0 120px; }
#cultures-ivoiriennes .clx-hero::before { content: ''; position: absolute; z-index: 1; top: 0; bottom: 0; left: calc(50% - 50vw); right: calc(50% - 50vw); pointer-events: none;
    background: linear-gradient(180deg, rgba(251,247,241,0) 62%, #FBF7F1 98%), linear-gradient(90deg, #006B3F 0, #006B3F 26%, rgba(0,107,63,.7) 34%, rgba(0,107,63,0) 44%); }
#cultures-ivoiriennes .clx-hero__photo { position: absolute; z-index: 0; top: 0; bottom: 0; right: 0; left: 34%; background-size: cover; background-position: 30% 22%;
    -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 16%, #000 90%, transparent 100%); mask-image: linear-gradient(90deg, transparent 0, #000 16%, #000 90%, transparent 100%); }
#cultures-ivoiriennes .clx-hero__kente { position: absolute; z-index: 1; top: 0; bottom: 0; left: calc(50% - 50vw); width: 110px; pointer-events: none; opacity: .7;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='40'%3E%3Cpath d='M20 2l18 18-18 18L2 20z' fill='none' stroke='%23E0B43A' stroke-width='3'/%3E%3Cpath d='M20 11l9 9-9 9-9-9z' fill='none' stroke='%2328A060' stroke-width='3'/%3E%3C/svg%3E") 0 0 / 40px 40px;
    -webkit-mask-image: linear-gradient(90deg, #000 30%, transparent), linear-gradient(180deg, #000 55%, transparent 85%); -webkit-mask-composite: source-in;
    mask-image: linear-gradient(90deg, #000 30%, transparent), linear-gradient(180deg, #000 55%, transparent 85%); mask-composite: intersect; }
#cultures-ivoiriennes .clx-hero__txt { position: relative; z-index: 2; max-width: 640px; padding-left: 0; }
#cultures-ivoiriennes .clx-badge { display: inline-flex; align-items: center; gap: 9px; margin: 0; padding: 6px 16px 6px 14px; border-radius: 999px; background: #FDEFE3; color: #111111 !important; font-size: 14.5px; font-weight: 800; letter-spacing: .02em; text-transform: uppercase; }
#cultures-ivoiriennes .clx-badge svg { width: 20px; height: 20px; color: #EB6E00; }
#cultures-ivoiriennes .clx-h { margin: 10px 0 0; font-size: clamp(40px, 3vw + 14px, 70px); font-weight: 800; line-height: 1.02; letter-spacing: -.02em; }
#cultures-ivoiriennes .clx-h span { display: block; color: #fff !important; }
#cultures-ivoiriennes .clx-h em { position: relative; display: inline-block; padding-bottom: .22em; font-style: normal; color: #EB6E00 !important; }
#cultures-ivoiriennes .clx-h em svg { position: absolute; left: 22%; bottom: 0; width: 108%; height: .22em; color: #EB6E00; }
#cultures-ivoiriennes .clx-lead { margin: 16px 0 0; font-size: 18px; font-weight: 500; line-height: 1.5; color: #fff !important; text-shadow: 0 1px 8px rgba(0,0,0,.25); }

#cultures-ivoiriennes .clx-tiles { position: relative; z-index: 3; display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); gap: 8px; margin: -104px 30px 36px; }
#cultures-ivoiriennes .clx-tile { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; min-height: 116px; padding: 12px 8px; border-radius: 18px; background: rgba(251,247,241,.97);
    border: 3px solid transparent; box-shadow: 0 14px 28px -16px rgba(40,25,5,.45); text-align: center; text-decoration: none; transition: transform .2s, border-color .2s; }
#cultures-ivoiriennes .clx-tile:hover { transform: translateY(-3px); border-color: #F7C68E; }
#cultures-ivoiriennes .clx-tile__ico { width: 40px; height: 40px; color: #EB6E00; }
#cultures-ivoiriennes .clx-tile__ico svg { display: block; width: 100%; height: 100%; }
#cultures-ivoiriennes .clx-tile__txt { font-size: 16px; font-weight: 800; line-height: 1.2; color: #111111 !important; }
#cultures-ivoiriennes .clx-tile.is-active { background: linear-gradient(170deg, #F7901F, #E86A00); border-color: #fff; box-shadow: 0 0 0 2px #F7901F, 0 16px 30px -14px rgba(232,106,0,.6); }
#cultures-ivoiriennes .clx-tile.is-active .clx-tile__ico, #cultures-ivoiriennes .clx-tile.is-active .clx-tile__txt { color: #fff !important; }

#cultures-ivoiriennes .clx-body { display: grid; grid-template-columns: minmax(0, 40fr) minmax(0, 57fr); gap: 22px; }
#cultures-ivoiriennes .clx-feat { position: relative; display: block; min-height: 400px; overflow: hidden; border-radius: 20px; background: #23361F; text-decoration: none; box-shadow: 0 18px 36px -24px rgba(10,30,15,.7); }
#cultures-ivoiriennes .clx-feat::before { content: ''; position: absolute; inset: 0; background: radial-gradient(120% 90% at 20% 60%, #2F4A26 0, #1E3119 60%, #16260F 100%); }
#cultures-ivoiriennes .clx-feat__img { position: absolute; z-index: 0; top: 0; bottom: 0; right: 0; width: 52%; height: 100%; object-fit: cover; object-position: 50% 30%;
    -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 22%); mask-image: linear-gradient(90deg, transparent 0, #000 22%); }
#cultures-ivoiriennes .clx-feat__kente { position: absolute; z-index: 1; left: 0; top: 0; bottom: 0; width: 36px;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='36' height='42'%3E%3Crect width='36' height='42' fill='%23E8780F'/%3E%3Cpath d='M18 3l14 18-14 18L4 21z' fill='none' stroke='%23FAD25A' stroke-width='3'/%3E%3Cpath d='M18 12l7 9-7 9-7-9z' fill='%23006B3F'/%3E%3C/svg%3E") 0 0 / 36px 42px; }
#cultures-ivoiriennes .clx-feat__kente::after { content: ''; position: absolute; top: 0; bottom: 0; right: -4px; width: 4px; background: #006B3F; }
#cultures-ivoiriennes .clx-feat__txt { position: relative; z-index: 1; display: flex; flex-direction: column; align-items: flex-start; height: 100%; min-height: 400px; max-width: 64%; padding: 26px 10px 30px 64px; }
#cultures-ivoiriennes .clx-feat__pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border-radius: 999px; background: #EB6E00; color: #111111 !important; font-size: 17px; font-weight: 600; }
#cultures-ivoiriennes .clx-feat__pill svg { width: 17px; height: 17px; color: #111111; }
#cultures-ivoiriennes .clx-feat__h { display: block; margin: 16px 0 0; font-size: clamp(38px, 1.8vw + 18px, 58px); font-weight: 800; line-height: 1; color: #EB6E00 !important; }
#cultures-ivoiriennes .clx-feat__h small { display: block; margin-bottom: 6px; font-size: .64em; font-weight: 500; color: #fff !important; }
#cultures-ivoiriennes .clx-feat__desc { display: block; margin: 16px 0 0; font-size: 17px; line-height: 1.45; color: #fff !important; }
#cultures-ivoiriennes .clx-feat__btn { display: inline-flex; align-items: center; gap: 12px; margin-top: auto; padding: 14px 28px 14px 36px; border-radius: 999px; background: linear-gradient(180deg, #F8921F, #E86A00); color: #fff !important; font-size: 17px; font-weight: 700; white-space: nowrap; box-shadow: 0 10px 20px -10px rgba(232,106,0,.8); }
#cultures-ivoiriennes .clx-feat__btn svg { width: 20px; height: 20px; transition: transform .2s; }
#cultures-ivoiriennes .clx-feat:hover .clx-feat__btn svg { transform: translateX(4px); }

#cultures-ivoiriennes .clx-pages { min-width: 0; }
#cultures-ivoiriennes .clx-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); grid-auto-rows: minmax(188px, 1fr); gap: 22px; height: 100%; }
#cultures-ivoiriennes .clx-grid[hidden] { display: none; }
#cultures-ivoiriennes .clx-card { position: relative; display: block; overflow: hidden; border-radius: 18px; background: var(--clx-c, #2A1A0C); text-decoration: none; box-shadow: 0 14px 28px -20px rgba(30,20,5,.7); }
#cultures-ivoiriennes .clx-card img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
#cultures-ivoiriennes .clx-card:hover img { transform: scale(1.05); }
#cultures-ivoiriennes .clx-card::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0) 34%, rgba(20,12,4,.55) 62%, rgba(12,8,2,.9) 100%); }
#cultures-ivoiriennes .clx-card__initial { position: absolute; inset: 0 0 30% 0; display: flex; align-items: center; justify-content: center; font-size: 72px; font-weight: 800; color: rgba(255,255,255,.35); font-family: Georgia, 'Times New Roman', serif;
    background: repeating-linear-gradient(45deg, rgba(255,255,255,.07) 0 10px, transparent 10px 20px); }
#cultures-ivoiriennes .clx-card__body { position: absolute; z-index: 1; left: 18px; right: 56px; bottom: 14px; display: flex; flex-direction: column; gap: 6px; }
#cultures-ivoiriennes .clx-card__name { font-size: 24px; font-weight: 800; line-height: 1.08; color: #fff !important; text-shadow: 0 2px 10px rgba(0,0,0,.45); }
#cultures-ivoiriennes .clx-card__city { display: inline-flex; align-items: center; gap: 7px; font-size: 16px; font-weight: 500; color: #fff !important; }
#cultures-ivoiriennes .clx-card__city svg { width: 17px; height: 17px; color: #EB6E00; flex: none; }
#cultures-ivoiriennes .clx-card__go { position: absolute; z-index: 1; right: 14px; bottom: 16px; display: flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; background: #fff; color: #EB6E00; transition: background .2s, color .2s; }
#cultures-ivoiriennes .clx-card__go svg { width: 20px; height: 20px; }
#cultures-ivoiriennes .clx-card:hover .clx-card__go { background: #EB6E00; color: #fff; }

#cultures-ivoiriennes .clx-foot { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 20px; margin-top: 30px; padding: 0 36px; }
#cultures-ivoiriennes .clx-stats { display: flex; align-items: center; margin: 0; padding: 0; list-style: none; }
#cultures-ivoiriennes .clx-stats li { display: flex; align-items: center; gap: 12px; padding: 0 24px; border-left: 1px solid #D9D2C4; }
#cultures-ivoiriennes .clx-stats li:first-child { padding-left: 0; border-left: 0; }
#cultures-ivoiriennes .clx-stats__ico { width: 40px; height: 40px; color: #EB6E00; flex: none; }
#cultures-ivoiriennes .clx-stats__ico svg { display: block; width: 100%; height: 100%; }
#cultures-ivoiriennes .clx-stats li > span:last-child { display: flex; flex-direction: column; font-size: 16px; font-weight: 500; line-height: 1.15; white-space: nowrap; color: #111111 !important; }
#cultures-ivoiriennes .clx-stats b { font-size: 25px; font-weight: 800; color: #111111; }
#cultures-ivoiriennes .clx-dots { display: flex; gap: 14px; justify-content: center; }
#cultures-ivoiriennes .clx-dot { width: 13px; height: 13px; padding: 0; border: 0; border-radius: 50%; background: #DCDCDC; cursor: pointer; transition: background .2s; }
#cultures-ivoiriennes .clx-dot.is-on { background: #006B3F; }
#cultures-ivoiriennes .clx-more { justify-self: end; display: inline-flex; align-items: center; gap: 12px; font-size: 19px; font-weight: 800; color: #006B3F !important; text-decoration: none; }
#cultures-ivoiriennes .clx-more svg { width: 22px; height: 22px; transition: transform .2s; }
#cultures-ivoiriennes .clx-more:hover svg { transform: translateX(4px); }
#cultures-ivoiriennes.clx-section::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 40px;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='48' height='40'%3E%3Crect width='48' height='40' fill='%23FBE3B0'/%3E%3Crect width='48' height='4' fill='%23EB6E00'/%3E%3Crect y='36' width='48' height='4' fill='%23006B3F'/%3E%3Cpath d='M12 6l10 14-10 14L2 20z' fill='%23EB6E00'/%3E%3Cpath d='M12 13l5 7-5 7-5-7z' fill='%23FBE3B0'/%3E%3Cpath d='M36 6l10 14-10 14-10-14z' fill='%23006B3F'/%3E%3Cpath d='M36 13l5 7-5 7-5-7z' fill='%23F7B500'/%3E%3C/svg%3E") 0 0 / 48px 40px; }

@media (min-width: 0px) { /* contenu limité à 1280 px : version compacte à toutes les largeurs */
    #cultures-ivoiriennes .clx-tiles { margin-left: 0; margin-right: 0; }
    #cultures-ivoiriennes .clx-tile__txt { font-size: 14.5px; }
    #cultures-ivoiriennes .clx-tile__ico { width: 34px; height: 34px; }
    #cultures-ivoiriennes .clx-feat__txt { max-width: 60%; padding-left: 56px; }
    #cultures-ivoiriennes .clx-feat__desc { font-size: 15px; }
    #cultures-ivoiriennes .clx-feat__btn { padding: 12px 22px; font-size: 15.5px; }
    #cultures-ivoiriennes .clx-grid { gap: 16px; grid-auto-rows: minmax(176px, 1fr); }
    #cultures-ivoiriennes .clx-card__body { left: 14px; right: 54px; }
    #cultures-ivoiriennes .clx-card__name { font-size: 20px; }
    #cultures-ivoiriennes .clx-card__city { font-size: 14px; }
    #cultures-ivoiriennes .clx-card__go { width: 34px; height: 34px; right: 12px; }
    #cultures-ivoiriennes .clx-foot { padding: 0; }
    #cultures-ivoiriennes .clx-stats li { padding: 0 16px; }
    #cultures-ivoiriennes .clx-stats__ico { width: 32px; height: 32px; }
    #cultures-ivoiriennes .clx-stats b { font-size: 21px; }
    #cultures-ivoiriennes .clx-stats li > span:last-child { font-size: 14px; }
    #cultures-ivoiriennes .clx-more { font-size: 16px; }
}
@media (max-width: 1279px) {
    #cultures-ivoiriennes .clx-tiles { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    #cultures-ivoiriennes .clx-tile { flex-direction: row; justify-content: flex-start; min-height: 70px; text-align: left; padding: 10px 14px; }
    #cultures-ivoiriennes .clx-tile__txt br { display: none; }
    #cultures-ivoiriennes .clx-body { grid-template-columns: minmax(0, 1fr); }
    #cultures-ivoiriennes .clx-feat, #cultures-ivoiriennes .clx-feat__txt { min-height: 340px; }
    #cultures-ivoiriennes .clx-feat__img { width: 48%; }
}
@media (max-width: 1023px) {
    #cultures-ivoiriennes .clx { padding: 0 20px 96px; }
    #cultures-ivoiriennes .clx-hero__txt { padding-left: 0; }
    #cultures-ivoiriennes .clx-hero__photo { left: 20%; }
    #cultures-ivoiriennes .clx-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #cultures-ivoiriennes .clx-foot { grid-template-columns: minmax(0, 1fr); justify-items: center; }
    #cultures-ivoiriennes .clx-more { justify-self: center; }
}
@media (max-width: 639px) {
    #cultures-ivoiriennes .clx { padding: 0 16px 84px; }
    #cultures-ivoiriennes .clx-hero { min-height: 0; padding: 22px 0 100px; }
    #cultures-ivoiriennes .clx-hero::before { background: linear-gradient(180deg, rgba(251,247,241,0) 62%, #FBF7F1 98%), linear-gradient(90deg, rgba(0,107,63,.92) 0, rgba(0,107,63,.55) 75%, rgba(0,107,63,.3) 100%); }
    #cultures-ivoiriennes .clx-hero__photo { left: 0; }
    #cultures-ivoiriennes .clx-hero__kente { width: 60px; }
    #cultures-ivoiriennes .clx-hero__txt { padding-left: 12px; }
    #cultures-ivoiriennes .clx-badge { font-size: 12.5px; }
    #cultures-ivoiriennes .clx-lead { font-size: 15.5px; }
    #cultures-ivoiriennes .clx-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin-top: -80px; }
    #cultures-ivoiriennes .clx-tile { min-height: 58px; padding: 8px 10px; gap: 8px; border-radius: 14px; border-width: 2px; }
    #cultures-ivoiriennes .clx-tile__ico { width: 26px; height: 26px; flex: none; }
    #cultures-ivoiriennes .clx-tile__txt { font-size: 13px; }
    #cultures-ivoiriennes .clx-feat__img { width: 100%; height: 55%; top: 0; bottom: auto; -webkit-mask-image: linear-gradient(180deg, #000 60%, transparent); mask-image: linear-gradient(180deg, #000 60%, transparent); }
    #cultures-ivoiriennes .clx-feat__txt { max-width: none; padding: 200px 18px 24px 52px; }
    #cultures-ivoiriennes .clx-feat__btn { margin-top: 18px; }
    #cultures-ivoiriennes .clx-grid { gap: 12px; grid-auto-rows: 170px; }
    #cultures-ivoiriennes .clx-card__body { left: 12px; right: 12px; bottom: 12px; }
    #cultures-ivoiriennes .clx-card__name { font-size: 17px; }
    #cultures-ivoiriennes .clx-card__city { font-size: 13px; }
    #cultures-ivoiriennes .clx-card__go { display: none; }
    #cultures-ivoiriennes .clx-stats { flex-wrap: wrap; justify-content: center; row-gap: 12px; }
    #cultures-ivoiriennes .clx-stats li { padding: 0 12px; }
    #cultures-ivoiriennes .clx-stats li:first-child { padding-left: 12px; }
}
@media (prefers-reduced-motion: reduce) {
    #cultures-ivoiriennes .clx-tile, #cultures-ivoiriennes .clx-card img { transition: none; }
}

/* ── Événements : modèle « bandeau photo + agenda » ── */
#evenements.evx-section { padding-top: 0 !important; padding-bottom: 56px !important; background: #FFFFFF; }
#evenements.evx-section > .section-watermark-bg { display: none; }
#evenements.evx-section::before, #evenements.evx-section::after { content: ''; position: absolute; z-index: 0; left: 0; width: 150px; height: 150px; pointer-events: none;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='30' height='30'%3E%3Crect width='30' height='30' fill='%23F7B500'/%3E%3Cpath d='M15 2l13 13-13 13L2 15z' fill='%23EB6E00'/%3E%3Cpath d='M15 8l7 7-7 7-7-7z' fill='%23006B3F'/%3E%3Cpath d='M15 12l3 3-3 3-3-3z' fill='%23FBE3B0'/%3E%3C/svg%3E") 0 0 / 30px 30px; }
#evenements.evx-section::before { top: 0; width: 64px; height: 64px; clip-path: polygon(0 0, 100% 0, 0 100%); }
#evenements.evx-section::after { bottom: 0; clip-path: polygon(0 0, 100% 100%, 0 100%); }
#evenements .evx { z-index: 1; max-width: 1280px; margin: 0 auto; padding: 0 32px; }
#evenements .evx-hero { position: relative; min-height: 270px; padding: 26px 0 0; }
#evenements .evx-hero__photo { position: absolute; z-index: 0; top: 0; height: 300px; right: 0; left: 34%; background-size: cover; background-position: 50% 30%;
    -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 26%, #000 90%, transparent 100%), linear-gradient(180deg, #000 62%, transparent 100%); -webkit-mask-composite: source-in;
    mask-image: linear-gradient(90deg, transparent 0, #000 26%, #000 90%, transparent 100%), linear-gradient(180deg, #000 62%, transparent 100%); mask-composite: intersect; }
#evenements .evx-hero__txt { position: relative; z-index: 1; max-width: 700px; padding-left: 0; }
#evenements .evx-badge { display: inline-flex; align-items: center; gap: 10px; margin: 0; padding: 6px 16px 6px 12px; border-radius: 999px; background: #FDEFE3; color: #111111 !important; font-size: 15.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .01em; }
#evenements .evx-badge svg { width: 22px; height: 22px; color: #EB6E00; }
#evenements .evx-h { margin: 6px 0 0; font-size: clamp(38px, 2.6vw + 16px, 66px); font-weight: 800; line-height: 1.12; letter-spacing: -.02em; color: #111111 !important; white-space: nowrap; }
#evenements .evx-h em { position: relative; display: inline-block; font-style: normal; color: #111111 !important; }
#evenements .evx-h em svg { position: absolute; left: 2%; bottom: -.12em; width: 100%; height: .2em; color: #EB6E00; }
#evenements .evx-lead { margin: 22px 0 0; font-size: 19px; font-weight: 500; line-height: 1.45; color: #111111 !important; }

#evenements .evx-cats { position: relative; z-index: 2; display: flex; flex-wrap: wrap; gap: 16px; margin: 30px 0 40px; padding: 0 10px; }
#evenements .evx-cat { flex: 1 1 auto; display: inline-flex; align-items: center; justify-content: center; gap: 12px; min-height: 66px; padding: 10px 20px; border-radius: 999px; background: #fff;
    box-shadow: 0 10px 26px -14px rgba(40,25,5,.4); font-size: 18px; font-weight: 700; color: #111111 !important; white-space: nowrap; text-decoration: none; transition: transform .2s, box-shadow .2s; }
#evenements .evx-cat:hover { transform: translateY(-2px); box-shadow: 0 14px 30px -14px rgba(40,25,5,.5); }
#evenements .evx-cat__ico { display: inline-flex; width: 32px; height: 32px; color: #EB6E00; flex: none; }
#evenements .evx-cat__ico svg { width: 100%; height: 100%; }
#evenements .evx-cat.is-active { flex-grow: 1.4; background: linear-gradient(180deg, #F8921F, #EC7200); color: #fff !important; }
#evenements .evx-cat.is-active .evx-cat__ico { color: #fff; }

#evenements .evx-body { display: grid; grid-template-columns: minmax(0, 1290fr) minmax(0, 375fr); gap: 20px; align-items: stretch; }
#evenements .evx-pages { min-width: 0; }
#evenements .evx-grid { display: grid; grid-template-columns: minmax(0, 680fr) minmax(0, 295fr) minmax(0, 295fr); gap: 20px; height: 100%; }
#evenements .evx-grid[hidden] { display: none; }
#evenements .evx-empty { margin: 0; padding: 60px 20px; border: 1px dashed #D9CDB9; border-radius: 20px; text-align: center; color: #557466 !important; }
#evenements .evx-card { position: relative; display: flex; flex-direction: column; overflow: hidden; border-radius: 20px; background: #fff; box-shadow: 0 16px 34px -22px rgba(40,25,5,.5); transition: transform .2s, box-shadow .2s; }
#evenements .evx-card:hover { transform: translateY(-3px); box-shadow: 0 22px 40px -22px rgba(40,25,5,.55); }
#evenements .evx-card__media { position: relative; height: 224px; flex: none; background: linear-gradient(150deg, #0E5A38, #0B3F28); }
#evenements .evx-card--lead .evx-card__media { height: 286px; border-bottom: 16px solid transparent;
    border-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='16'%3E%3Crect width='32' height='16' fill='%23EB6E00'/%3E%3Cpath d='M8 1l7 7-7 7-7-7z' fill='%23F7B500'/%3E%3Cpath d='M24 1l7 7-7 7-7-7z' fill='%23B84D00'/%3E%3Cpath d='M8 5l3 3-3 3-3-3z' fill='%23B84D00'/%3E%3C/svg%3E") 0 0 16 0 / 0 0 16px 0 round; }
#evenements .evx-card__media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
#evenements .evx-card:hover .evx-card__media img { transform: scale(1.04); }
#evenements .evx-card.is-past .evx-card__media img { filter: saturate(.8); }
#evenements .evx-card__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,.25);
    background: repeating-linear-gradient(45deg, rgba(255,255,255,.06) 0 12px, transparent 12px 24px); }
#evenements .evx-card__ph svg { width: 84px; height: 84px; }
#evenements .evx-date { position: absolute; z-index: 1; top: 18px; left: 22px; display: flex; flex-direction: column; align-items: center; min-width: 78px; overflow: hidden; border-radius: 12px; background: #fff; box-shadow: 0 6px 16px -6px rgba(0,0,0,.35); line-height: 1; }
#evenements .evx-date b { padding-top: 8px; font-size: 34px; font-weight: 800; color: #111111; }
#evenements .evx-date span { padding: 3px 0 8px; font-size: 15px; font-weight: 700; color: #111111; }
#evenements .evx-date i { align-self: stretch; padding: 6px 0; background: #006B3F; color: #fff; font-style: normal; font-size: 15px; font-weight: 700; text-align: center; }
#evenements .evx-card:not(.evx-card--lead) .evx-date { min-width: 70px; }
#evenements .evx-card:not(.evx-card--lead) .evx-date b { font-size: 28px; }
#evenements .evx-flag { position: absolute; z-index: 1; top: 20px; right: 20px; display: inline-flex; align-items: center; gap: 8px; padding: 8px 18px 8px 14px; border-radius: 999px; background: linear-gradient(180deg, #F8921F, #EC7200); color: #fff !important; font-size: 16px; font-weight: 700; }
#evenements .evx-flag svg { width: 18px; height: 18px; }
#evenements .evx-flag.is-past { background: rgba(20,20,20,.72); padding: 7px 14px; font-size: 14px; }
#evenements .evx-card:not(.evx-card--lead) .evx-flag { top: auto; bottom: 14px; right: 14px; }
#evenements .evx-fav { position: absolute; z-index: 3; top: 14px; right: 14px; }
#evenements .evx-fav__btn { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 50%; background: #006B3F; color: #fff !important; font-size: 18px; border: 0; cursor: pointer; text-decoration: none; }
#evenements .evx-fav__btn.is-on { background: #EB6E00; }
#evenements .evx-card__body { display: flex; flex-direction: column; flex: 1 1 auto; padding: 18px 20px 18px; }
#evenements .evx-card--lead .evx-card__body { padding: 16px 30px 18px; }
#evenements .evx-tag { display: inline-flex; align-items: center; align-self: flex-start; gap: 6px; margin: 0; padding: 3px 10px; border-radius: 999px; background: #FDEFE3; color: #EB6E00 !important; font-size: 13.5px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
#evenements .evx-tag svg { width: 15px; height: 15px; }
#evenements .evx-card__title { margin: 10px 0 0; font-size: 20px; font-weight: 800; line-height: 1.22; color: #111111 !important; }
#evenements .evx-card--lead .evx-card__title { font-size: 24px; }
#evenements .evx-card__link { color: inherit !important; text-decoration: none; }
#evenements .evx-card__link::after { content: ''; position: absolute; inset: 0; z-index: 2; }
#evenements .evx-card__foot { display: flex; align-items: center; justify-content: space-between; gap: 14px; margin-top: auto; padding-top: 14px; }
#evenements .evx-meta { display: flex; flex-wrap: wrap; gap: 6px 28px; margin: 0; padding: 0; list-style: none; }
#evenements .evx-meta li, #evenements .evx-meta__city { display: inline-flex; align-items: center; gap: 8px; font-size: 16.5px; font-weight: 500; color: #111111 !important; }
#evenements .evx-meta svg, #evenements .evx-meta__city svg { width: 20px; height: 20px; color: #EB6E00; flex: none; }
#evenements .evx-card__btn { display: inline-flex; align-items: center; gap: 10px; flex: none; padding: 12px 22px; border-radius: 999px; background: linear-gradient(180deg, #F8921F, #EC7200); color: #fff !important; font-size: 16.5px; font-weight: 700; white-space: nowrap; }
#evenements .evx-card__btn svg { width: 19px; height: 19px; }
#evenements .evx-card__go { display: inline-flex; align-items: center; justify-content: center; flex: none; width: 46px; height: 46px; border-radius: 50%; border: 2px solid #EB6E00; color: #EB6E00; transition: background .2s, color .2s; }
#evenements .evx-card__go svg { width: 22px; height: 22px; }
#evenements .evx-card:hover .evx-card__go { background: #EB6E00; color: #fff; }

#evenements .evx-cta { position: relative; display: flex; flex-direction: column; align-items: flex-start; overflow: hidden; padding: 38px 32px 80px; border-radius: 22px; text-decoration: none;
    background: radial-gradient(120% 90% at 85% 10%, #13603C 0, #0E3B2A 55%, #083B24 100%); box-shadow: 0 18px 36px -22px rgba(8,59,36,.8); }
#evenements .evx-cta::after { content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 64px; opacity: .55;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='32' height='32'%3E%3Cpath d='M16 2l14 14-14 14L2 16z' fill='none' stroke='%23C9A227' stroke-width='2'/%3E%3Cpath d='M16 9l7 7-7 7-7-7z' fill='none' stroke='%231F8A55' stroke-width='2'/%3E%3C/svg%3E") 0 0 / 32px 32px;
    -webkit-mask-image: linear-gradient(180deg, transparent, #000 60%); mask-image: linear-gradient(180deg, transparent, #000 60%); }
#evenements .evx-cta__ico { width: 46px; height: 46px; color: #EB6E00; }
#evenements .evx-cta__ico svg { width: 100%; height: 100%; }
#evenements .evx-cta__h { margin-top: 26px; font-size: 30px; font-weight: 800; line-height: 1.15; color: #fff !important; }
#evenements .evx-cta__p { margin-top: 14px; font-size: 18px; line-height: 1.45; color: rgba(255,255,255,.92) !important; }
#evenements .evx-cta__btn { position: relative; z-index: 1; display: inline-flex; align-items: center; gap: 10px; margin-top: 30px; padding: 16px 26px; border-radius: 999px; background: linear-gradient(180deg, #F8921F, #EC7200); color: #fff !important; font-size: 18px; font-weight: 700; white-space: nowrap; }
#evenements .evx-cta__btn svg { width: 20px; height: 20px; transition: transform .2s; }
#evenements .evx-cta:hover .evx-cta__btn svg { transform: translateX(4px); }

#evenements .evx-foot { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 20px; margin-top: 26px; }
#evenements .evx-nav { display: flex; align-items: center; gap: 28px; }
#evenements .evx-arrow { display: inline-flex; align-items: center; justify-content: center; width: 52px; height: 52px; padding: 0; border: 0; border-radius: 50%; background: #FBF1E2; color: #111111; cursor: pointer; transition: background .2s; }
#evenements .evx-arrow:hover { background: #F7DDB9; }
#evenements .evx-arrow svg { width: 22px; height: 22px; }
#evenements .evx-dots { display: flex; gap: 12px; }
#evenements .evx-dot { width: 14px; height: 14px; padding: 0; border: 0; border-radius: 50%; background: #DCDCDC; cursor: pointer; }
#evenements .evx-dot.is-on { background: #006B3F; }
#evenements .evx-more { justify-self: end; display: inline-flex; align-items: center; gap: 12px; font-size: 21px; font-weight: 800; color: #111111 !important; text-decoration: none; }
#evenements .evx-more svg { width: 22px; height: 22px; transition: transform .2s; }
#evenements .evx-more:hover svg { transform: translateX(4px); }

@media (min-width: 0px) { /* contenu limité à 1280 px : version compacte à toutes les largeurs */
    #evenements .evx-cats { gap: 12px; padding: 0; }
    #evenements .evx-cat { padding: 10px 16px; font-size: 16px; gap: 9px; min-height: 58px; }
    #evenements .evx-cat__ico { width: 26px; height: 26px; }
    #evenements .evx-card--lead .evx-card__title { font-size: 21px; }
    #evenements .evx-card__title { font-size: 17.5px; }
    #evenements .evx-meta li, #evenements .evx-meta__city { font-size: 15px; }
    #evenements .evx-card__btn { padding: 11px 18px; font-size: 15px; }
    #evenements .evx-cta { padding: 30px 26px 70px; }
    #evenements .evx-cta__h { font-size: 25px; }
    #evenements .evx-cta__p { font-size: 16px; }
    #evenements .evx-cta__btn { padding: 13px 20px; font-size: 16px; white-space: normal; }
    #evenements .evx-cat:nth-child(n+6) { display: none; }
}
@media (min-width: 0px) { /* contenu limité à 1280 px : version compacte à toutes les largeurs */
    #evenements .evx-cats { flex-wrap: wrap; }
    #evenements .evx-hero__photo { left: 44%; }
    #evenements .evx-cta__btn { white-space: nowrap; }
    #evenements .evx-body { grid-template-columns: minmax(0, 1fr); }
    #evenements .evx-cta { padding: 26px 30px 26px; display: grid; grid-template-columns: auto 1fr auto; column-gap: 22px; align-items: center; }
    #evenements .evx-cta__ico { grid-row: span 2; }
    #evenements .evx-cta__h { margin: 0; }
    #evenements .evx-cta__p { margin: 4px 0 0; grid-column: 2; }
    #evenements .evx-cta__btn { grid-column: 3; grid-row: 1 / span 2; margin: 0; }
    #evenements .evx-cta::after { display: none; }
}
@media (max-width: 1279px) {
    #evenements .evx-cat:nth-child(n+5) { display: none; }
}
@media (max-width: 1023px) {
    #evenements .evx { padding: 0 20px; }
    #evenements .evx-hero__txt { padding-left: 0; }
    #evenements .evx-hero__photo { left: 20%; opacity: .6; }
    #evenements .evx-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #evenements .evx-card--lead { grid-column: 1 / -1; }
    #evenements .evx-foot { grid-template-columns: minmax(0, 1fr); justify-items: center; }
    #evenements .evx-foot > span:first-child { display: none; }
    #evenements .evx-more { justify-self: center; font-size: 18px; }
}
@media (max-width: 639px) {
    #evenements .evx { padding: 0 16px; }
    #evenements .evx-hero { min-height: 0; padding-top: 22px; }
    #evenements .evx-hero__photo { left: 0; height: 260px; opacity: .3; }
    #evenements .evx-h { white-space: normal; }
    #evenements .evx-badge { font-size: 12.5px; }
    #evenements .evx-lead { font-size: 15.5px; margin-top: 16px; }
    #evenements .evx-cat:nth-child(n+5) { display: inline-flex; }
    #evenements .evx-cats { flex-wrap: nowrap; overflow-x: auto; margin: 22px -16px 26px; padding: 4px 16px 12px; scrollbar-width: none; }
    #evenements .evx-cats::-webkit-scrollbar { display: none; }
    #evenements .evx-cat { flex: none; min-height: 48px; padding: 8px 14px; font-size: 14px; }
    #evenements .evx-cat__ico { width: 22px; height: 22px; }
    #evenements .evx-grid { grid-template-columns: minmax(0, 1fr); gap: 16px; }
    #evenements .evx-card--lead .evx-card__media { height: 210px; }
    #evenements .evx-card--lead .evx-card__body { padding: 14px 18px 18px; }
    #evenements .evx-card__media { height: 190px; }
    #evenements .evx-card--lead .evx-card__foot { flex-direction: column; align-items: flex-start; }
    #evenements .evx-flag { font-size: 13px; padding: 6px 12px; top: 14px; right: 14px; }
    #evenements .evx-date { top: 14px; left: 14px; min-width: 62px; }
    #evenements .evx-date b { font-size: 26px; }
    #evenements .evx-cta { grid-template-columns: auto 1fr; padding: 22px 18px; }
    #evenements .evx-cta__ico { width: 36px; height: 36px; grid-row: auto; }
    #evenements .evx-cta__h { font-size: 21px; }
    #evenements .evx-cta__p { grid-column: 1 / -1; margin-top: 8px; font-size: 15px; }
    #evenements .evx-cta__btn { grid-column: 1 / -1; grid-row: auto; justify-self: start; margin-top: 16px; font-size: 15px; }
    #evenements.evx-section::after { width: 90px; height: 90px; }
}
@media (prefers-reduced-motion: reduce) {
    #evenements .evx-card, #evenements .evx-card__media img, #evenements .evx-cat { transition: none; }
}

/* ── Art & Créations : modèle « bandeau peintre + galerie » ── */
#art-creations.artx-section { padding-top: 0 !important; padding-bottom: 0 !important; border-top: 0 !important; background: #FFFFFF !important; }
#art-creations .artx { z-index: 1; max-width: 1280px; margin: 0 auto; padding: 0 32px 150px; }
#art-creations.artx-section::after { content: ''; position: absolute; z-index: 0; left: -10%; right: -10%; bottom: -70px; height: 150px; pointer-events: none; border-radius: 50% 50% 0 0 / 100% 100% 0 0;
    background: linear-gradient(180deg, #0E6A3E, #0A4F2E); box-shadow: 0 -10px 0 0 #F7B500, 0 -16px 0 0 #EB6E00; }
#art-creations.artx-section::before { content: ''; position: absolute; z-index: 0; left: 0; right: 0; bottom: 0; height: 150px; pointer-events: none;
    background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='30' height='30'%3E%3Crect width='30' height='30' fill='%23F7B500'/%3E%3Cpath d='M15 2l13 13-13 13L2 15z' fill='%23EB6E00'/%3E%3Cpath d='M15 8l7 7-7 7-7-7z' fill='%23006B3F'/%3E%3Cpath d='M15 12l3 3-3 3-3-3z' fill='%23FBE3B0'/%3E%3C/svg%3E") 0 0 / 30px 30px;
    clip-path: polygon(0 20%, 13% 100%, 0 100%, 0 20%, 100% 20%, 100% 100%, 87% 100%, 100% 20%); }
#art-creations .artx-hero { position: relative; min-height: 262px; padding: 20px 0 0; }
#art-creations .artx-hero__photo { position: absolute; z-index: 0; top: 0; height: 300px; right: 0; left: 38%; background-size: cover; background-position: 40% 30%;
    -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 22%, #000 90%, transparent 100%), linear-gradient(180deg, #000 70%, transparent 100%); -webkit-mask-composite: source-in;
    mask-image: linear-gradient(90deg, transparent 0, #000 22%, #000 90%, transparent 100%), linear-gradient(180deg, #000 70%, transparent 100%); mask-composite: intersect; }
#art-creations .artx-hero__txt { position: relative; z-index: 1; max-width: 760px; padding-left: 0; }
#art-creations .artx-badge { display: inline-flex; align-items: center; gap: 10px; margin: 0; padding: 6px 16px 6px 10px; border-radius: 999px; background: #FDEFE3; color: #111111 !important; font-size: 16px; font-weight: 700; text-transform: uppercase; }
#art-creations .artx-badge svg { width: 26px; height: 26px; color: #EB6E00; }
#art-creations .artx-h { margin: 4px 0 0; font-family: Georgia, 'Times New Roman', serif; font-size: clamp(42px, 3vw + 18px, 78px); font-weight: 700; line-height: 1.1; letter-spacing: -.02em; color: #111111 !important; white-space: nowrap; }
#art-creations .artx-h em { position: relative; display: inline-block; font-style: normal; color: #111111 !important; }
#art-creations .artx-h em svg { position: absolute; left: 22%; bottom: -.1em; width: 92%; height: .2em; color: #EB6E00; }
#art-creations .artx-lead { margin: 22px 0 0; font-size: 20px; font-weight: 500; line-height: 1.5; color: #111111 !important; }

#art-creations .artx-cats { position: relative; z-index: 2; display: grid; grid-template-columns: 1.25fr repeat(6, minmax(0, 1fr)); gap: 12px; margin: 8px 0 40px; }
#art-creations .artx-cat { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; min-height: 94px; padding: 10px 8px; border-radius: 18px; background: rgba(255,255,255,.97);
    box-shadow: 0 10px 26px -16px rgba(40,25,5,.45); text-align: center; text-decoration: none; transition: transform .2s; }
#art-creations .artx-cat:hover { transform: translateY(-3px); }
#art-creations .artx-cat__ico { width: 40px; height: 40px; color: #EB6E00; }
#art-creations .artx-cat__ico svg { display: block; width: 100%; height: 100%; }
#art-creations .artx-cat__txt { font-size: 17px; font-weight: 700; line-height: 1.2; color: #111111 !important; }
#art-creations .artx-cat.is-active { flex-direction: row; gap: 16px; background: linear-gradient(170deg, #0E6A3E, #0A4F2E); }
#art-creations .artx-cat.is-active .artx-cat__ico { color: #fff; width: 44px; height: 44px; flex: none; }
#art-creations .artx-cat.is-active .artx-cat__txt { color: #fff !important; text-align: left; font-size: 19px; }

#art-creations .artx-car { position: relative; padding: 0 22px; }
#art-creations .artx-grid { display: flex; justify-content: center; gap: 26px; }
#art-creations .artx-grid[hidden] { display: none; }
#art-creations .artx-grid > * { flex: 0 1 calc((100% - 78px) / 4); min-width: 0; }
#art-creations .artx-empty { margin: 0; padding: 60px 20px; border: 1px dashed #D9CDB9; border-radius: 20px; text-align: center; color: #557466 !important; }
#art-creations .artx-card { position: relative; display: flex; flex-direction: column; overflow: hidden; border-radius: 22px; background: #fff; box-shadow: 0 16px 34px -20px rgba(40,25,5,.45); transition: transform .2s, box-shadow .2s; }
#art-creations .artx-card:hover { transform: translateY(-3px); box-shadow: 0 22px 40px -20px rgba(40,25,5,.5); }
#art-creations .artx-card__media { position: relative; height: 232px; background: linear-gradient(150deg, #3A2412, #6B4220); }
#art-creations .artx-card__media img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; transition: transform .5s; }
#art-creations .artx-card:hover .artx-card__media img { transform: scale(1.04); }
#art-creations .artx-card__ph { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: rgba(255,255,255,.3); }
#art-creations .artx-card__ph svg { width: 80px; height: 80px; }
#art-creations .artx-card__cat { position: absolute; z-index: 1; left: 12px; bottom: 0; padding: 5px 16px 4px; border-radius: 14px 14px 0 0; background: #FDEFE3; color: #111111 !important; font-size: 15px; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
#art-creations .artx-card__sold { position: absolute; z-index: 1; top: 14px; right: 14px; padding: 6px 14px; border-radius: 999px; background: rgba(20,20,20,.75); color: #fff !important; font-size: 14px; font-weight: 700; }
#art-creations .artx-card__body { display: flex; flex-direction: column; flex: 1 1 auto; padding: 14px 22px 22px; }
#art-creations .artx-card__title { margin: 0; font-size: 22px; font-weight: 800; line-height: 1.2; color: #111111 !important; }
#art-creations .artx-card__link { color: inherit !important; text-decoration: none; }
#art-creations .artx-card__link::after { content: ''; position: absolute; inset: 0; z-index: 2; }
#art-creations .artx-card__artist { position: relative; z-index: 3; display: inline-flex; align-items: center; gap: 8px; margin: 8px 0 0; font-size: 16.5px; color: #111111 !important; }
#art-creations .artx-card__artist svg { width: 19px; height: 19px; color: #333; flex: none; }
#art-creations .artx-card__artist a { color: inherit !important; text-decoration: none; }
#art-creations .artx-card__artist a:hover { color: #EB6E00 !important; }
#art-creations .artx-card__cert { display: inline-flex; align-items: center; align-self: flex-start; gap: 8px; margin: 10px 0 0; padding: 4px 14px 4px 6px; border-radius: 999px; background: #F1F1EE; font-size: 15.5px; color: #111111 !important; }
#art-creations .artx-card__cert svg { width: 21px; height: 21px; color: #1E9A48; }
#art-creations .artx-card__foot { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px 12px; margin-top: auto; padding-top: 16px; }
#art-creations .artx-card__price { font-size: 27px; font-weight: 800; line-height: 1; color: #111111 !important; white-space: nowrap; }
#art-creations .artx-card__price small { font-size: 15px; font-weight: 600; color: #111111; }
#art-creations .artx-card__btn { display: inline-flex; align-items: center; gap: 10px; padding: 11px 22px; border-radius: 999px; background: linear-gradient(180deg, #F8921F, #EC7200); color: #fff !important; font-size: 18px; font-weight: 700; white-space: nowrap; }
#art-creations .artx-card__btn svg { width: 20px; height: 20px; }

#art-creations .artx-more-card { display: flex; flex-direction: column; align-items: flex-start; padding: 32px 28px; border-radius: 22px; background: #FBF7F1; border: 1px solid #F1E2CC; box-shadow: 0 16px 34px -22px rgba(40,25,5,.4); text-decoration: none; transition: transform .2s; }
#art-creations .artx-more-card:hover { transform: translateY(-3px); }
#art-creations .artx-more-card__ico { width: 46px; height: 46px; color: #EB6E00; }
#art-creations .artx-more-card__ico svg { width: 100%; height: 100%; }
#art-creations .artx-more-card__h { margin-top: 22px; font-size: 25px; font-weight: 800; line-height: 1.2; color: #111111 !important; }
#art-creations .artx-more-card__p { margin-top: 12px; font-size: 16.5px; line-height: 1.5; color: #111111 !important; }
#art-creations .artx-more-card__btn { display: inline-flex; align-items: center; gap: 10px; margin-top: auto; padding: 12px 22px; border-radius: 999px; background: linear-gradient(180deg, #F8921F, #EC7200); color: #fff !important; font-size: 17px; font-weight: 700; white-space: nowrap; }
#art-creations .artx-more-card__btn svg { width: 19px; height: 19px; }
#art-creations .artx-more-card__p + .artx-more-card__btn { margin-top: 26px; }
#art-creations .artx-more-card.is-green { background: radial-gradient(120% 90% at 85% 10%, #13603C 0, #0E3B2A 60%, #083B24 100%); border-color: transparent; }
#art-creations .artx-more-card.is-green .artx-more-card__ico { color: #EB6E00; }
#art-creations .artx-more-card.is-green .artx-more-card__h { color: #fff !important; }
#art-creations .artx-more-card.is-green .artx-more-card__p { color: rgba(255,255,255,.9) !important; }

#art-creations .artx-arrow { position: absolute; z-index: 3; top: 50%; display: flex; align-items: center; justify-content: center; width: 56px; height: 56px; margin-top: -28px; padding: 0; border: 0; border-radius: 50%; background: #fff; color: #111111; box-shadow: 0 8px 20px -8px rgba(0,0,0,.35); cursor: pointer; }
#art-creations .artx-arrow.is-prev { left: -14px; }
#art-creations .artx-arrow.is-next { right: -14px; background: #EB6E00; color: #fff; }
#art-creations .artx-arrow svg { width: 24px; height: 24px; }
#art-creations .artx-dots { display: flex; justify-content: center; gap: 10px; margin-top: 26px; }
#art-creations .artx-dot { width: 18px; height: 12px; padding: 0; border: 0; border-radius: 999px; background: #EADFCB; cursor: pointer; }
#art-creations .artx-dot.is-on { width: 24px; background: #006B3F; }

#art-creations .artx-foot { display: flex; align-items: center; justify-content: center; gap: 40px; margin-top: 30px; }
#art-creations .artx-stats { display: flex; align-items: center; margin: 0; padding: 0; list-style: none; }
#art-creations .artx-stats li { display: flex; align-items: center; gap: 14px; padding: 0 36px; border-left: 1px solid #CFC6B5; }
#art-creations .artx-stats li:first-child { border-left: 0; }
#art-creations .artx-stats__ico { width: 52px; height: 52px; color: #EB6E00; flex: none; }
#art-creations .artx-stats__ico svg { display: block; width: 100%; height: 100%; }
#art-creations .artx-stats li > span:last-child { display: flex; flex-direction: column; font-size: 18px; font-weight: 500; line-height: 1.2; color: #111111 !important; white-space: nowrap; }
#art-creations .artx-stats b { font-size: 29px; font-weight: 800; color: #111111; }
#art-creations .artx-all { display: inline-flex; align-items: center; gap: 14px; padding: 16px 32px; border-radius: 999px; background: linear-gradient(180deg, #0E6A3E, #0A4F2E); color: #fff !important; font-size: 21px; font-weight: 700; text-decoration: none; white-space: nowrap; box-shadow: 0 12px 24px -12px rgba(10,79,46,.8); }
#art-creations .artx-all svg { width: 24px; height: 24px; transition: transform .2s; }
#art-creations .artx-all:hover svg { transform: translateX(4px); }

@media (min-width: 0px) { /* contenu limité à 1280 px : version compacte à toutes les largeurs */
    #art-creations .artx-cat__txt { font-size: 15px; }
    #art-creations .artx-cat.is-active .artx-cat__txt { font-size: 16px; }
    #art-creations .artx-cat__ico { width: 34px; height: 34px; }
    #art-creations .artx-grid { gap: 20px; }
    #art-creations .artx-grid > * { flex-basis: calc((100% - 60px) / 4); }
    #art-creations .artx-card__media { height: 200px; }
    #art-creations .artx-card__body { padding: 12px 16px 18px; }
    #art-creations .artx-card__title { font-size: 19px; }
    #art-creations .artx-card__artist, #art-creations .artx-card__cert { font-size: 14.5px; }
    #art-creations .artx-card__price { font-size: 22px; }
    #art-creations .artx-card__btn { padding: 10px 16px; font-size: 15.5px; }
    #art-creations .artx-more-card { padding: 26px 22px; }
    #art-creations .artx-more-card__h { font-size: 21px; }
    #art-creations .artx-more-card__p { font-size: 15px; }
    #art-creations .artx-more-card__btn { font-size: 15px; padding: 11px 16px; gap: 8px; }
    #art-creations .artx-stats li { padding: 0 24px; }
    #art-creations .artx-stats__ico { width: 42px; height: 42px; }
    #art-creations .artx-stats b { font-size: 24px; }
    #art-creations .artx-stats li > span:last-child { font-size: 15.5px; }
    #art-creations .artx-all { font-size: 18px; padding: 14px 26px; }
}
@media (max-width: 1279px) {
    #art-creations .artx-hero__photo { left: 44%; }
    #art-creations .artx-cats { grid-template-columns: repeat(4, minmax(0, 1fr)); }
    #art-creations .artx-cat { flex-direction: row; justify-content: flex-start; min-height: 64px; text-align: left; padding: 10px 14px; gap: 10px; }
    #art-creations .artx-cat__ico { width: 28px; height: 28px; flex: none; }
    #art-creations .artx-cat__txt br { display: none; }
    #art-creations .artx-grid { flex-wrap: wrap; }
    #art-creations .artx-grid > * { flex-basis: calc((100% - 40px) / 3); }
    #art-creations .artx-foot { flex-direction: column; gap: 22px; }
}
@media (max-width: 1023px) {
    #art-creations .artx { padding: 0 20px 130px; }
    #art-creations .artx-hero__txt { padding-left: 0; }
    #art-creations .artx-hero__photo { left: 30%; opacity: .55; }
    #art-creations .artx-car { padding: 0; }
    #art-creations .artx-arrow.is-prev { left: -8px; }
    #art-creations .artx-arrow.is-next { right: -8px; }
    #art-creations .artx-grid > * { flex-basis: calc((100% - 20px) / 2); }
}
@media (max-width: 639px) {
    #art-creations .artx { padding: 0 16px 110px; }
    #art-creations .artx-hero { min-height: 0; padding-top: 18px; }
    #art-creations .artx-hero__photo { left: 0; height: 250px; opacity: .3; }
    #art-creations .artx-h { white-space: normal; }
    #art-creations .artx-badge { font-size: 12.5px; }
    #art-creations .artx-badge svg { width: 20px; height: 20px; }
    #art-creations .artx-lead { font-size: 15.5px; margin-top: 14px; }
    #art-creations .artx-cats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; margin: 22px 0 26px; }
    #art-creations .artx-cat { min-height: 52px; padding: 8px 10px; border-radius: 14px; }
    #art-creations .artx-cat__ico, #art-creations .artx-cat.is-active .artx-cat__ico { width: 24px; height: 24px; }
    #art-creations .artx-cat__txt, #art-creations .artx-cat.is-active .artx-cat__txt { font-size: 13.5px; }
    #art-creations .artx-grid { gap: 16px; }
    #art-creations .artx-grid > * { flex-basis: 100%; }
    #art-creations .artx-arrow { display: none; }
    #art-creations .artx-stats { flex-direction: column; align-items: flex-start; gap: 14px; }
    #art-creations .artx-stats li { padding: 0; border-left: 0; }
    #art-creations .artx-all { font-size: 16px; }
    #art-creations.artx-section::after { height: 80px; }
}
@media (prefers-reduced-motion: reduce) {
    #art-creations .artx-card, #art-creations .artx-card__media img, #art-creations .artx-cat, #art-creations .artx-more-card { transition: none; }
}

/* ── Nos partenaires (maquette « Ils nous font confiance ») ─────────────────── */
#partenaires.ptx-section { padding-top: 10px !important; padding-bottom: 44px !important; background: #FFFFFF !important; border: 0 !important; }
#partenaires .ptx { z-index: 1; max-width: 1280px; margin: 0 auto; padding: 0 32px; }
#partenaires .ptx-deco { position: absolute; z-index: 0; pointer-events: none; user-select: none; }
#partenaires .ptx-deco--kente { top: 0; left: 0; width: 100px; -webkit-mask-image: linear-gradient(135deg, #000 40%, transparent 75%); mask-image: linear-gradient(135deg, #000 40%, transparent 75%); }
#partenaires .ptx-deco--wave { left: 0; bottom: 0; width: min(240px, 19vw); -webkit-mask-image: linear-gradient(90deg, #000 75%, transparent), linear-gradient(0deg, #000 70%, transparent); mask-image: linear-gradient(90deg, #000 75%, transparent), linear-gradient(0deg, #000 70%, transparent); -webkit-mask-composite: source-in; mask-composite: intersect; }
#partenaires .ptx-deco--savane { right: 0; bottom: 0; width: min(180px, 14vw); -webkit-mask-image: linear-gradient(90deg, transparent, #000 30%), linear-gradient(0deg, #000 75%, transparent); mask-image: linear-gradient(90deg, transparent, #000 30%), linear-gradient(0deg, #000 75%, transparent); -webkit-mask-composite: source-in; mask-composite: intersect; }
#partenaires .ptx-hero { display: grid; grid-template-columns: minmax(0, 52fr) minmax(0, 48fr); align-items: center; gap: 24px; }
#partenaires .ptx-hero__txt { position: relative; isolation: isolate; }
#partenaires .ptx-map { position: absolute; z-index: -1; top: 50%; left: 50%; width: min(260px, 55%); height: auto; transform: translate(-50%, -50%); opacity: .2; pointer-events: none; }
#partenaires .ptx-brandrow { display: flex; align-items: center; gap: 18px; margin: 0 0 8px; }
#partenaires .ptx-brandrow__logo { width: 130px; height: auto; }
#partenaires .ptx-brandrow__sep { width: 2px; height: 42px; background: #EB6E00; opacity: .7; }
#partenaires .ptx-brandrow__tag { display: inline-flex; align-items: center; gap: 10px; margin: 0; font-size: 17px; font-weight: 800; letter-spacing: .02em; text-transform: uppercase; color: #006B3F !important; }
#partenaires .ptx-brandrow__tag svg { width: 30px; height: 30px; color: #EB6E00; }
#partenaires .ptx-h { margin: 0; font-size: clamp(28px, 1.1vw + 14px, 36px); font-weight: 800; line-height: 1.02; letter-spacing: -.02em; color: #111111 !important; }
#partenaires .ptx-lead { max-width: 600px; margin: 8px 0 0; font-size: 14px; line-height: 1.5; color: #111111 !important; }
#partenaires .ptx-lead strong { font-weight: 700; }
#partenaires .ptx-perks { display: flex; flex-wrap: nowrap; gap: 14px 18px; margin: 10px 0 0; padding: 0; list-style: none; }
#partenaires .ptx-perks li { display: flex; align-items: center; gap: 10px; white-space: nowrap; font-size: 13.5px; font-weight: 600; line-height: 1.3; color: #111111; }
#partenaires .ptx-perks__ico { display: inline-flex; flex: none; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 50%; background: #fff; color: #EB6E00; box-shadow: 0 10px 22px -14px rgba(40,25,5,.45); }
#partenaires .ptx-perks__ico svg { width: 30px; height: 30px; }
#partenaires .ptx-hero__photo { position: relative; margin-right: calc(-1 * (100vw - min(100vw, 1280px)) / 2 - 32px); }
#partenaires .ptx-hero__photo img { display: block; width: 100%; height: clamp(190px, 15vw, 230px); object-fit: cover; object-position: 30% 50%; -webkit-mask-image: linear-gradient(90deg, transparent 0, #000 8%); mask-image: linear-gradient(90deg, transparent 0, #000 8%); }
#partenaires .ptx-band { position: relative; display: flex; justify-content: center; margin: 10px 0 12px; }
#partenaires .ptx-band::before { content: ''; position: absolute; left: 8%; right: 8%; top: 50%; height: 2px; background: #006B3F; opacity: .55; }
#partenaires .ptx-band__pill { position: relative; margin: 0; padding: 6px 26px; border-radius: 999px; background: #006B3F; font-size: 18px; font-weight: 800; color: #fff !important; box-shadow: 0 0 0 14px #FFFFFF; }
#partenaires .ptx-grid { display: flex; flex-wrap: wrap; justify-content: center; gap: 16px; margin: 0; padding: 0; list-style: none; }
#partenaires .ptx-grid > li { flex: 0 0 calc((100% - 6 * 16px) / 7); min-width: 0; }
#partenaires .ptx-card { position: relative; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; height: 100%; min-height: 84px; padding: 8px 8px; border-radius: 16px; background: #fff; box-shadow: 0 12px 26px -18px rgba(40,25,5,.4); text-align: center; text-decoration: none; transition: transform .15s ease, box-shadow .15s ease; }
#partenaires a.ptx-card:hover { transform: translateY(-3px); box-shadow: 0 18px 32px -18px rgba(40,25,5,.5); }
#partenaires a.ptx-card:focus-visible { outline: 3px solid #EB6E00; outline-offset: 3px; }
#partenaires .ptx-card__logo { display: flex; align-items: center; justify-content: center; height: 56px; }
#partenaires .ptx-card__logo img { max-width: 100%; max-height: 56px; object-fit: contain; }
#partenaires .ptx-card__mono { display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border-radius: 14px; background: #006B3F; font-size: 19px; font-weight: 800; letter-spacing: .02em; color: #fff; }
#partenaires .ptx-card__name { font-size: 13px; font-weight: 700; line-height: 1.3; color: #111111 !important; text-transform: uppercase; }
#partenaires .ptx-card__go { position: absolute; top: 10px; right: 10px; display: inline-flex; color: #EB6E00; opacity: 0; transition: opacity .15s ease; }
#partenaires .ptx-card__go svg { width: 15px; height: 15px; }
#partenaires a.ptx-card:hover .ptx-card__go, #partenaires a.ptx-card:focus-visible .ptx-card__go { opacity: 1; }
#partenaires .ptx-empty { margin: 0; padding: 28px; border: 1px dashed #C3DACD; border-radius: 16px; text-align: center; color: #557466; }
@media (max-width: 1279px) {
    #partenaires .ptx-grid > li { flex-basis: calc((100% - 4 * 16px) / 5); }
    #partenaires .ptx-perks { gap: 12px 14px; }
    #partenaires .ptx-perks__ico { width: 50px; height: 50px; }
}
@media (max-width: 1023px) {
    #partenaires .ptx { padding: 0 24px; }
    #partenaires .ptx-hero { grid-template-columns: minmax(0, 1fr); }
    #partenaires .ptx-hero__photo { order: -1; margin: 0 -24px; }
    #partenaires .ptx-hero__photo img { height: auto; -webkit-mask-image: linear-gradient(180deg, #000 80%, transparent); mask-image: linear-gradient(180deg, #000 80%, transparent); }
    #partenaires .ptx-grid > li { flex-basis: calc((100% - 3 * 16px) / 4); }
    #partenaires.ptx-section { padding-bottom: 120px !important; }
}
@media (max-width: 639px) {
    #partenaires .ptx { padding: 0 16px; }
    #partenaires .ptx-hero__photo { margin: 0 -16px; }
    #partenaires .ptx-brandrow { gap: 14px; }
    #partenaires .ptx-brandrow__logo { width: 130px; }
    #partenaires .ptx-brandrow__sep { height: 32px; }
    #partenaires .ptx-brandrow__tag { font-size: 13px; }
    #partenaires .ptx-brandrow__tag svg { width: 24px; height: 24px; }
    #partenaires .ptx-lead { font-size: 15.5px; }
    #partenaires .ptx-perks { flex-direction: column; gap: 12px; }
    #partenaires .ptx-perks li br { display: none; }
    #partenaires .ptx-perks li { white-space: normal; }
    #partenaires .ptx-band__pill { padding: 8px 24px; font-size: 19px; }
    #partenaires .ptx-grid { gap: 12px; }
    #partenaires .ptx-grid > li { flex-basis: calc((100% - 12px) / 2); }
    #partenaires .ptx-deco--wave { width: 70vw; }
    #partenaires .ptx-deco--savane { width: 55vw; }
}
@media (prefers-reduced-motion: reduce) {
    #partenaires .ptx-card, #partenaires .ptx-card__go { transition: none; }
}

/* ── Régions touristiques ───────────────────────────────
   Contenu toujours visible (pas d'animation d'entrée qui le masque), aplat
   vert forêt sous chaque photo : une image absente ou cassée reste lisible.
   Les règles inline min-height des cartes restent la référence de hauteur. */
.rt2-hero,
.rt2-side,
.rt2-strip-card {
    position: relative;
    overflow: hidden;
    background: #006B3F;
    border: 1px solid rgba(14,59,42,.08);
    transition: box-shadow .2s ease, border-color .2s ease;
}
.rt2-hero {
    border-radius: 16px;
    min-height: 480px;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
}
.rt2-side {
    border-radius: 14px;
    display: flex;
    align-items: flex-end;
    min-height: 148px;
    flex: 1;
}
.rt2-hero:hover,
.rt2-side:hover,
.rt2-strip-card:hover {
    box-shadow: 0 12px 28px rgba(14,59,42,.16);
}
.rt2-img {
    position: absolute; inset: 0;
    width: 100%; height: 100%; object-fit: cover;
    transition: transform .6s ease;
}
.rt2-hero:hover .rt2-img,
.rt2-side:hover .rt2-img,
.rt2-strip-card:hover .rt2-img { transform: scale(1.03); }
/* Filet sous le titre de la destination vedette. */
.rt2-line {
    display: block;
    width: 40px;
    height: 2px;
    margin-bottom: .75rem;
    background: #EB6E00;
}

/* ── Bandeau « Autres destinations » (défilement horizontal) ── */
.rt2-strip-wrap {
    overflow-x: auto;
    scroll-snap-type: x mandatory;
    scroll-behavior: smooth;
    scrollbar-width: none;
    -ms-overflow-style: none;
}
.rt2-strip-wrap::-webkit-scrollbar { display: none; }
.rt2-strip-card {
    scroll-snap-align: start;
    flex-shrink: 0;
    width: 220px;
    height: 160px;
    border-radius: 12px;
}
/* Sur mobile, les hauteurs fixes pensées pour un écran large (style inline
   min-height:480px / 148px) sont réduites ; !important pour passer devant l'inline. */
@media (max-width: 639px) {
    .rt2-hero { min-height: 340px !important; }
    .rt2-side { min-height: 120px !important; }
}

.rt2-nav-btn {
    width: 38px; height: 38px;
    border-radius: 50%;
    background: #ffffff;
    border: 1px solid #8AA99B;
    display: flex; align-items: center; justify-content: center;
    color: #111111;
    cursor: pointer;
    flex-shrink: 0;
    transition: border-color .15s ease, color .15s ease;
}
.rt2-nav-btn:hover { border-color: #EB6E00; color: #EB6E00; }

.rt2-progress {
    height: 2px;
    background: #C3DACD;
    border-radius: 999px;
    overflow: hidden;
    margin-top: 12px;
}
.rt2-progress-bar {
    height: 100%;
    background: #EB6E00;
    border-radius: 999px;
    transition: width .25s ease;
    width: 0%;
}

/* Pastille « Destination vedette » / « Vedette » sur photo. */
.rt2-badge {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 10px;
    border-radius: 999px;
    background: #E6F0EA;
    color: #B85600;
    font-size: 11px; font-weight: 600;
}
.rt2-badge i { font-size: 9px; }

/* ── Pastilles « Explorer par catégorie » ── */
.rt2-pill {
    --pc: 184,86,0;
    display: inline-flex; align-items: center; gap: 9px;
    flex-shrink: 0;
    padding: 6px 16px 6px 6px;
    border-radius: 999px;
    border: 1px solid #C3DACD;
    background: #ffffff;
    font-size: 14px; font-weight: 500;
    color: #111111;
    transition: border-color .15s ease, color .15s ease;
    text-decoration: none;
    white-space: nowrap;
}
/* Sur mobile, seules les 4 premières pilules sont visibles au départ ; le
   bouton « Voir plus » déplie le reste. À partir de sm:, toutes sont visibles. */
.rt2-pill-extra { display: none; }
#rt2-pills-row.is-expanded .rt2-pill-extra { display: inline-flex; }
@media (min-width: 640px) {
    .rt2-pill-extra { display: inline-flex; }
}
/* Grille 2 colonnes sur mobile (grid-cols-2 sur #rt2-pills-row) : le texte
   passe à la ligne au lieu de déborder. */
@media (max-width: 639px) {
    #rt2-pills-row { align-items: stretch; }
    #rt2-pills-row .rt2-pill {
        white-space: normal; width: 100%; text-align: left;
        min-height: 52px; box-sizing: border-box;
    }
}
.rt2-pills-toggle {
    display: inline-flex; align-items: center; gap: 6px;
    font-size: 13px; font-weight: 600;
    color: #EB6E00;
    background: none; border: none; cursor: pointer;
    padding: 6px 4px;
}
.rt2-pills-toggle:hover { color: #B85600; }
.rt2-pills-toggle i { transition: transform .2s ease; }
.rt2-pills-toggle.is-expanded i { transform: rotate(180deg); }
/* Même logique « Voir plus » pour les pilules de domaines culturels. */
.domain-pill-extra { display: none; }
#domain-pills-row.is-expanded .domain-pill-extra { display: inline-flex; }
@media (min-width: 640px) {
    .domain-pill-extra { display: inline-flex; }
}
@media (max-width: 639px) {
    #domain-pills-row { align-items: stretch; }
    #domain-pills-row .domain-pill {
        white-space: normal; width: 100%; text-align: left;
        min-height: 52px; box-sizing: border-box;
    }
}
/* Mobile : « Explorer par catégorie » et « Explorer par domaine » deviennent une rangée défilante au doigt (une seule ligne,
   toutes les pastilles accessibles, aucun texte coupé sur 3 lignes) ; les boutons « Voir plus » ne sont alors plus utiles. */
@media (max-width: 639px) {
    #rt2-pills-row, #domain-pills-row {
        display: flex !important; flex-wrap: nowrap !important; justify-content: flex-start !important; align-items: center;
        gap: .6rem; overflow-x: auto; overscroll-behavior-x: contain; -webkit-overflow-scrolling: touch; scrollbar-width: none;
        scroll-snap-type: x proximity; margin-inline: calc(50% - 50vw); padding: .3rem 1.5rem .8rem;
    }
    #rt2-pills-row::-webkit-scrollbar, #domain-pills-row::-webkit-scrollbar { display: none; }
    #rt2-pills-row .rt2-pill, #domain-pills-row .domain-pill {
        flex: none; width: auto; min-height: 0; white-space: nowrap; scroll-snap-align: start; padding-top: .55rem; padding-bottom: .55rem;
        background: #ffffff !important; border: 1px solid #C3DACD !important; box-shadow: 0 1px 2px rgba(14,59,42, .05);
    }
    #rt2-pills-row .rt2-pill-extra, #domain-pills-row .domain-pill-extra { display: inline-flex !important; }
    div:has(> #rt2-pills-toggle), div:has(> #domain-pills-toggle) { display: none !important; }
}
.rt2-pill-icon {
    width: 26px; height: 26px; flex-shrink: 0;
    display: inline-flex; align-items: center; justify-content: center;
    border-radius: 50%;
    background: rgba(var(--pc),.12);
    color: rgb(var(--pc));
    font-size: 11px;
}
.rt2-pill:hover { border-color: rgba(var(--pc),.55); color: #111111; }

/* Couleurs du logo en alternance (coucher de soleil, soleil, palmier, lagune, anneau doré, mer, brun du texte)
   sur les pastilles « Explorer par catégorie » et « Explorer par domaine ». */
#rt2-pills-row > :nth-child(7n+1), #domain-pills-row > :nth-child(7n+1) { --pc: 217,101,15 !important; }
#rt2-pills-row > :nth-child(7n+2), #domain-pills-row > :nth-child(7n+2) { --pc: 74,138,42 !important; }
#rt2-pills-row > :nth-child(7n+3), #domain-pills-row > :nth-child(7n+3) { --pc: 31,128,121 !important; }
#rt2-pills-row > :nth-child(7n+4), #domain-pills-row > :nth-child(7n+4) { --pc: 201,138,12 !important; }
#rt2-pills-row > :nth-child(7n+5), #domain-pills-row > :nth-child(7n+5) { --pc: 44,110,143 !important; }
#rt2-pills-row > :nth-child(7n+6), #domain-pills-row > :nth-child(7n+6) { --pc: 176,134,28 !important; }
#rt2-pills-row > :nth-child(7n+7), #domain-pills-row > :nth-child(7n+7) { --pc: 122,74,42 !important; }
#rt2-pills-row .rt2-pill-icon { width: 28px; height: 28px; background: rgba(var(--pc),.14); border: 1px solid rgba(var(--pc),.25); color: rgb(var(--pc)); font-size: 12px; }
#rt2-pills-row .rt2-pill:hover { background: rgba(var(--pc),.07); }
#domain-pills-row .domain-pill { padding: 6px 16px 6px 6px !important; gap: 9px !important; background: #fff !important; border: 1px solid #C3DACD !important; }
#domain-pills-row .domain-pill > i:first-child {
    flex: none; width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;
    border-radius: 999px; background: rgba(var(--pc),.14); border: 1px solid rgba(var(--pc),.25);
    color: rgb(var(--pc)) !important; font-size: 12px !important;
}
#domain-pills-row .domain-pill:hover { border-color: rgba(var(--pc),.55) !important; background: rgba(var(--pc),.07) !important; }
#domain-pills-row .domain-pill:hover span { color: #111111 !important; }

/* Voile sombre commun sous le texte des photos. */
.rt2-overlay-b {
    position: absolute; inset: 0;
    background: rgba(14,59,42, 0.39);
    z-index: 2;
}

/* Content z-index */
.rt2-content { position: relative; z-index: 3; }

/* Texte superposé sur photo : couleurs fixées en CSS pur (et non via classes
   Tailwind text-white, text-gray-x ou text-gold-x), que le pont de thème
   clair réécrit en teintes sombres pour le reste de la page — invisibles
   ici sur fond de photo assombri par .rt2-overlay-b. */
.rt2-content .rt2-title { color: #ffffff !important; }
.rt2-content .rt2-district { color: rgba(255,255,255, 0.85) !important; }
.rt2-content .rt2-meta { color: #C3DACD !important; }
.rt2-content .rt2-meta-light { color: #e2e8f0 !important; }
.rt2-content .rt2-meta-icon { color: rgba(235,110,0, 0.6) !important; }
.rt2-content .rt2-meta-icon-soft { color: rgba(255,255,255, 0.9) !important; }
.rt2-content .rt2-cta { color: #EB6E00 !important; }
.rt2-content .rt2-arrow-btn { color: #EB6E00 !important; }

/* Mobile : espaces verticaux plus serrés entre les sections de l'accueil. */
@media (max-width: 639px) {
    #articles { padding-bottom: 28px; }
    #annuaire, #regions-touristiques, #cultures-ivoiriennes, #evenements, #art-creations { padding-top: 32px; padding-bottom: 32px; }
    #partenaires { padding-top: 20px; }
    .ai-reco-strip { padding-top: 24px !important; padding-bottom: 24px !important; }
}
/* Tablette et ordinateur : espaces réduits aussi (96 px → 48/56 px par section). */
@media (min-width: 640px) {
    #articles { padding-top: 40px !important; padding-bottom: 40px !important; }
    #articles .featured-title-wrap { margin-bottom: 32px !important; }
    #annuaire, #regions-touristiques, #cultures-ivoiriennes, #evenements, #art-creations, #partenaires { padding-top: 48px !important; padding-bottom: 48px !important; }
    .ai-reco-strip { padding-top: 32px !important; padding-bottom: 32px !important; }
    .tpb-wrap { padding-bottom: 32px !important; }
}
@media (min-width: 1024px) {
    #annuaire, #regions-touristiques, #cultures-ivoiriennes, #evenements, #art-creations, #partenaires { padding-top: 56px !important; padding-bottom: 56px !important; }
}
/* Même largeur de contenu que le reste de l'accueil (1280 px, comme max-w-7xl) */
@media (min-width: 1024px) { section#autour-de-moi.nb.is-embedded { max-width: 1280px; padding-left: 32px; padding-right: 32px; } }
/* Autour de moi dans 1280 px : mêmes réglages que la page sur écran moyen */
@media (min-width: 1280px) {
    section#autour-de-moi.nb.is-embedded .nb-chip { height: 56px; padding: 0 18px 0 15px; font-size: 16px; }
    section#autour-de-moi.nb.is-embedded .nb-chips { gap: 10px; }
    section#autour-de-moi.nb.is-embedded .nb-welcome__top { padding-right: 33%; }
    section#autour-de-moi.nb.is-embedded .nb-welcome .nb-welcome__top h2, section#autour-de-moi.nb.is-embedded .nb-welcome .nb-welcome__top h3 { font-size: 28px; }
    section#autour-de-moi.nb.is-embedded .nb-welcome__go { font-size: 17.5px; height: 54px; padding: 0 16px; }
    section#autour-de-moi.nb.is-embedded .nb-quick button { height: 54px; padding: 0 8px 0 6px; font-size: 14.5px; gap: 9px; }
    section#autour-de-moi.nb.is-embedded .nb-quick .nb-quick__img { width: 46px; height: 34px; }
    section#autour-de-moi.nb.is-embedded .nb-quick button .nb-quick__go { display: none; }
    section#autour-de-moi.nb.is-embedded .nb-view button { height: 40px; padding: 0 16px; font-size: 15px; }
    section#autour-de-moi.nb.is-embedded .nb-mapwrap .nb-seg button { height: 38px; padding: 0 9px; font-size: 14px; }
    section#autour-de-moi.nb.is-embedded .nb-mapbtn { width: 48px; height: 48px; }
    section#autour-de-moi.nb.is-embedded .nb-mapui--legend li { height: 34px; gap: 7px; padding: 0 10px 0 4px; font-size: 14px; }
    section#autour-de-moi.nb.is-embedded .nb-mapui--legend li + li { padding-left: 10px; }
    section#autour-de-moi.nb.is-embedded .nb-mapui--legend li > span { width: 30px; height: 30px; }
    section#autour-de-moi.nb.is-embedded .nb-mapui--legend li > span svg { width: 17px; height: 17px; }
    section#autour-de-moi.nb.is-embedded .nb-title { font-size: clamp(30px, 2.4vw + 14px, 46px); }
    section#autour-de-moi.nb.is-embedded .nb-split { grid-template-columns: minmax(330px, 40%) minmax(0, 1fr); gap: 18px; }
    section#autour-de-moi.nb.is-embedded .nb-welcome__trail { width: 260px; }
    section#autour-de-moi.nb.is-embedded .nb-welcome__top { padding-right: 27%; }
    section#autour-de-moi.nb.is-embedded .nb-welcome__photo { width: 30%; }
    section#autour-de-moi.nb.is-embedded .nb-welcome__go { gap: 10px; padding: 0 14px; font-size: 16px; white-space: nowrap; }
    section#autour-de-moi.nb.is-embedded .nb-quick button { gap: 8px; padding: 0 8px 0 6px; font-size: 14px; }
    section#autour-de-moi.nb.is-embedded .nb-quick .nb-quick__img { width: 40px; height: 32px; }
    section#autour-de-moi.nb.is-embedded .nb-quick button .nb-quick__go { display: none; }
    section#autour-de-moi.nb.is-embedded .nb-mapui--tr { top: 74px; }
}
/* Texte en noir (classes Tailwind vert foncé) */
html body .text-\[\#0E3B2A\] { color: #111111 !important; }

/* ── Mobile et tablette : rangées défilantes, filtres repliés, listes raccourcies ── */
#annuaire .anx-filter-btn { display: none; }
@media (max-width: 1023px) {
    /* Annuaire : bouton « Filtres » qui ouvre le panneau vert, cartes en carrousel horizontal */
    #annuaire .anx-filter-btn { display: flex; align-items: center; gap: 10px; width: 100%; min-height: 52px; padding: 0 18px; border: 0; border-radius: 16px; background: #006B3F !important; color: #fff !important; font-size: 16px; font-weight: 700; cursor: pointer; box-shadow: 0 10px 22px -14px rgba(12,40,26,.6); }
    #annuaire .anx-filter-btn svg { width: 22px; height: 22px; color: #EB6E00; }
    #annuaire .anx-filter-btn__chev { margin-left: auto; display: inline-flex; transition: transform .2s ease; }
    #annuaire .anx-filter-btn__chev svg { color: #fff; }
    #annuaire .anx-filter-btn[aria-expanded="true"] .anx-filter-btn__chev { transform: rotate(180deg); }
    #annuaire .anx-filter-btn:focus-visible { outline: 3px solid #EB6E00; outline-offset: 3px; }
    #annuaire.anx-js .anx-side:not(.is-open) { display: none; }
    #annuaire .anx-grid { gap: 18px; }
    #annuaire .anx-cards { grid-template-columns: none; grid-auto-flow: column; grid-auto-columns: calc((100% - 18px) / 2); gap: 18px; overflow-x: auto; scroll-snap-type: x mandatory; overscroll-behavior-x: contain; padding: 6px 2px 16px; scrollbar-width: thin; }
    #annuaire .anx-cards > * { scroll-snap-align: start; }
    #annuaire .anx-cards > .anx-empty { grid-column: auto; width: 100%; }

    /* Cultures, Art, Événements : une seule ligne de thèmes qui défile */
    #cultures-ivoiriennes .clx-tiles { display: flex; gap: 10px; overflow-x: auto; scroll-snap-type: x proximity; scrollbar-width: none; margin-left: -24px; margin-right: -24px; padding: 4px 24px 12px; }
    #cultures-ivoiriennes .clx-tiles::-webkit-scrollbar { display: none; }
    #cultures-ivoiriennes .clx-tile { flex: none; width: auto; scroll-snap-align: start; }
    #cultures-ivoiriennes .clx-tile__txt { white-space: nowrap; }
    #art-creations .artx-cats { display: flex; gap: 10px; overflow-x: auto; scroll-snap-type: x proximity; scrollbar-width: none; margin-left: -24px; margin-right: -24px; padding: 4px 24px 12px; }
    #art-creations .artx-cats::-webkit-scrollbar { display: none; }
    #art-creations .artx-cat { flex: none; width: auto; scroll-snap-align: start; }
    #art-creations .artx-cat__txt { white-space: nowrap; }
    #art-creations .artx-cat__txt br { display: none; }
    #evenements .evx-cat:nth-child(n+5) { display: inline-flex; }
    #evenements .evx-cats { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: none; margin-left: -24px; margin-right: -24px; padding: 4px 24px 12px; }
    #evenements .evx-cats::-webkit-scrollbar { display: none; }
    #evenements .evx-cat { flex: none; }
}
@media (max-width: 639px) {
    #annuaire .anx-cards { grid-auto-columns: 86%; gap: 14px; }
    #cultures-ivoiriennes .clx-tiles, #art-creations .artx-cats, #evenements .evx-cats { margin-left: -16px; margin-right: -16px; padding-left: 16px; padding-right: 16px; }
    /* Art : œuvres en carrousel horizontal */
    #art-creations .artx-grid { flex-wrap: nowrap; justify-content: flex-start; gap: 14px; overflow-x: auto; scroll-snap-type: x mandatory; overscroll-behavior-x: contain; padding: 4px 2px 14px; scrollbar-width: thin; }
    #art-creations .artx-grid > * { flex: 0 0 86%; scroll-snap-align: start; }
    /* À lire aussi : 3 articles, le lien « Voir tous les articles » mène au reste */
    #articles .ti-readlist__item:nth-of-type(n+4) { display: none; }
}
@media (prefers-reduced-motion: reduce) {
    #annuaire .anx-filter-btn__chev { transition: none; }
}
/* Mobile et tablette : mêmes marges que les sections d'origine (À la une, Partenaires) : 24 px, puis 16 px sous 640 px */
@media (max-width: 1023px) {
    #annuaire .anx2, #regions-touristiques .rgx, #cultures-ivoiriennes .clx, #evenements .evx, #art-creations .artx, section#autour-de-moi.nb.is-embedded { padding-left: 24px !important; padding-right: 24px !important; }
}
@media (max-width: 639px) {
    #annuaire .anx2, #regions-touristiques .rgx, #cultures-ivoiriennes .clx, #evenements .evx, #art-creations .artx, section#autour-de-moi.nb.is-embedded { padding-left: 16px !important; padding-right: 16px !important; }
}
</style>

@include('partials.deco-divider', ['motif' => 'ivoire', 'class' => 'mt-10 sm:mt-14'])

<section id="regions-touristiques" class="rgx-section py-12 sm:py-16 relative overflow-hidden"
    @if($regionsImage && $regionsImage->isVisible())
        style="--regions-bg-image: url('{{ $regionsImage->image_url }}');"
    @endif
>
    <div class="section-watermark-bg"></div>


    <div class="rgx relative" id="rt2-section">
        @php
            // Modèle « régions » (déc. 2026) : icônes dessinées pour la section.
            $rgSvg = fn (string $body, bool $fill = false) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"'
                .($fill ? ' fill="currentColor" fill-rule="evenodd"' : ' fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"').'>'.$body.'</svg>';
            $rgIco = [
                'pin' => $rgSvg('<path d="M12 21.2s-6.8-6.2-6.8-11.4a6.8 6.8 0 0 1 13.6 0c0 5.2-6.8 11.4-6.8 11.4z"/><circle cx="12" cy="9.8" r="2.5"/>'),
                'pin-fill' => $rgSvg('<path d="M12 1.8a7.7 7.7 0 0 0-7.7 7.7c0 5.5 6.2 11.7 7 12.4.4.4 1 .4 1.4 0 .8-.7 7-6.9 7-12.4A7.7 7.7 0 0 0 12 1.8zm0 4.8a2.9 2.9 0 1 1 0 5.8 2.9 2.9 0 0 1 0-5.8z"/>', true),
                'palm' => $rgSvg('<path d="M12.6 21.5c.4-4.4.1-8.4-1.4-11.6M11.2 9.9C9 7.6 5.6 7.3 3 8.6c2.4.3 4.4 1.3 5.6 2.8M11.2 9.9c.3-3 2.7-5.4 5.8-5.9-1.6 1.4-2.6 3.1-2.9 4.8M11.2 9.9c2.6-1.6 6-1.3 8.2.8-2.3-.4-4.6 0-6.4 1M11.2 9.9C9.6 7 6.8 5.4 4 5.6c1.9.9 3.4 2.2 4.3 3.7M8 21.5h9"/>'),
                'landmark' => $rgSvg('<path d="M3 20.5h18M4.5 17.5h15M3.5 9.2 12 3.6l8.5 5.6zM6.3 9.6v7.6M10 9.6v7.6M14 9.6v7.6M17.7 9.6v7.6"/>'),
                'camera' => $rgSvg('<path d="M8.9 4.5h6.2l1.4 2.2h3.2a1.8 1.8 0 0 1 1.8 1.8v9.3a1.8 1.8 0 0 1-1.8 1.8H4.3a1.8 1.8 0 0 1-1.8-1.8V8.5a1.8 1.8 0 0 1 1.8-1.8h3.2l1.4-2.2z"/><circle cx="12" cy="12.9" r="3.6"/>'),
                'binoculars' => $rgSvg('<circle cx="6.5" cy="15.5" r="3.7"/><circle cx="17.5" cy="15.5" r="3.7"/><path d="M10.2 15.2h3.6M3.2 13.6 5.6 6a1.8 1.8 0 0 1 3.4.1l1.2 5.4M20.8 13.6 18.4 6a1.8 1.8 0 0 0-3.4.1l-1.2 5.4"/>'),
                'leaf' => $rgSvg('<path d="M5 19c0-8.5 5.5-14 15-14 0 9.5-5.5 15-14 15M5 19l8-8"/>'),
                'mask' => $rgSvg('<path d="M12 2.8c4 0 6.8 2.4 6.8 6.8 0 5.6-3.4 11.6-6.8 11.6S5.2 15.2 5.2 9.6C5.2 5.2 8 2.8 12 2.8z"/><path d="M8.2 9.4c.8-.6 1.8-.6 2.6 0M13.2 9.4c.8-.6 1.8-.6 2.6 0M12 11.6v3M9.8 17.4h4.4"/>'),
                'hiker' => $rgSvg('<circle cx="13" cy="4.3" r="1.8"/><path d="M10.8 21l2-6.2 2.6 2.4V21M8.6 12.6l1.6-4.6 3.6.6 1.6 3.4 2.4 1M12.8 14.8l-.9-3.6M9.4 8.4 6.4 9.6l-.8 3.6M17.6 12v9"/>'),
                'mountain' => $rgSvg('<path d="M2.5 19.5 9.2 7.6l3.6 6.2 2.2-3.4 6.5 9.1z"/>'),
                'star' => $rgSvg('<path d="M12 2.8l2.8 5.8 6.3.9-4.6 4.4 1.1 6.3L12 17.2l-5.6 3 1.1-6.3-4.6-4.4 6.3-.9z"/>', true),
                'chev' => $rgSvg('<path d="M5.5 9l6.5 6.5L18.5 9"/>'),
                'left' => $rgSvg('<path d="M15 5.5 8.5 12l6.5 6.5"/>'),
                'right' => $rgSvg('<path d="M9 5.5l6.5 6.5L9 18.5"/>'),
                'arrow' => $rgSvg('<path d="M4.5 12h14.5M13.5 6l6 6-6 6"/>'),
            ];
            // Chiffres réels du catalogue touristique.
            $rgDistricts = \Illuminate\Support\Facades\DB::table('tourist_cities')->where('is_active', 1)->whereNotNull('district')->where('district', '!=', '')->distinct()->count('district');
            $rgSites = \Illuminate\Support\Facades\DB::table('tourist_sites')->where('is_active', 1)->whereNull('deleted_at')->count();
            $rgParks = \Illuminate\Support\Facades\DB::table('tourist_sites')->join('tourist_categories', 'tourist_categories.id', '=', 'tourist_sites.category_id')
                ->where('tourist_sites.is_active', 1)->whereNull('tourist_sites.deleted_at')->where('tourist_categories.slug', 'parcs-reserves-naturelles')->count();
            $rgActivities = \Illuminate\Support\Facades\DB::table('tourist_experiences')->where('is_active', 1)->whereNull('deleted_at')
                ->whereIn('city_id', $homeTouristCities->pluck('id'))->select('city_id', \Illuminate\Support\Facades\DB::raw('count(*) as n'))->groupBy('city_id')->pluck('n', 'city_id');
            // Thèmes : catégories touristiques existantes (filtre ?categorie= de la page Tourisme).
            $rgThemes = [
                ['plages-lagunes', 'palm', __('Plages')],
                ['parcs-reserves-naturelles', 'leaf', __('Nature & Parcs')],
                ['monuments-patrimoine', 'landmark', __('Patrimoine')],
                ['sites-culturels', 'mask', __('Culture & Traditions')],
                ['sports-aventure', 'hiker', __('Aventure')],
            ];
            $rgAllCities = \App\Models\TouristCity::where('is_active', 1)->orderBy('district')->orderBy('name')->get(['name', 'slug', 'district'])->groupBy(fn ($c) => $c->district ?: __('Autres'));
        @endphp

        {{-- Bandeau : badge, titre (« Touristiques » en orange souligné), accroche, chiffres ; photo de plage à droite. --}}
        @php
            $rgTitle = __('Régions Touristiques');
            $rgCut = mb_strrpos($rgTitle, ' ');
        @endphp
        @include('partials.home.section-banner', [
            'uid' => 'rgx',
            'titleSize' => 3.7,
            'bannerKey' => 'regions',
            'photo' => \App\Models\HomeSectionBanner::urlFor('regions'),
            'photoPos' => '50% 40%',
            'badgeIcon' => $rgIco['pin-fill'],
            'badge' => __('Voyage en Côte d\'Ivoire'),
            'titleA' => $rgCut ? mb_substr($rgTitle, 0, $rgCut) : $rgTitle,
            'titleB' => $rgCut ? mb_substr($rgTitle, $rgCut + 1) : '',
            'lead1' => __('Plages, parcs nationaux, monuments historiques…'),
            'lead2' => __('Explorez les régions de Côte d\'Ivoire et leurs merveilles.'),
            'stats' => [
                ['icon' => $rgIco['pin'], 'value' => $rgDistricts, 'label' => __('Districts'), 'url' => route('tourist.cities')],
                ['icon' => $rgIco['palm'], 'value' => $rgSites, 'label' => __('Sites touristiques'), 'url' => route('tourist.cities')],
                ['icon' => $rgIco['landmark'], 'value' => $rgParks, 'label' => __('Parcs & réserves'), 'url' => route('tourist.cities')],
                ['icon' => $rgIco['camera'], 'label' => __('Patrimoine unique'), 'url' => route('tourist.cities', ['categorie' => 'sites-culturels'])],
            ],
            'btnLabel' => __('Explorer les régions'),
            'btnUrl' => route('tourist.cities'),
            'arrow' => $rgIco['arrow'],
        ])

        {{-- Barre verte « Explorer par thème » + choix d'une ville par district. --}}
        <div class="rgx-bar">
            <p class="rgx-bar__k">{!! $rgIco['binoculars'] !!}{{ __('Explorer par thème :') }}</p>
            <nav class="rgx-themes" aria-label="{{ __('Explorer par thème') }}">
                @foreach($rgThemes as $i => [$slug, $ic, $label])
                    <a href="{{ route('tourist.cities', ['categorie' => $slug]) }}" @class(['rgx-theme', 'is-first' => $i === 0])>{!! $rgIco[$ic] !!}{{ $label }}</a>
                @endforeach
            </nav>
            <label class="rgx-pick">
                <span class="sr-only">{{ __('Choisir une région') }}</span>
                <select data-rgx-go>
                    <option value="">{{ __('Choisir une région') }}</option>
                    @foreach($rgAllCities as $district => $list)
                        <optgroup label="{{ $district }}">
                            @foreach($list as $c)
                                <option value="{{ route('tourist.city', $c->slug) }}">{{ $c->name }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                {!! $rgIco['chev'] !!}
            </label>
        </div>

        {{-- Carrousel des villes : photo avec vague verte (nom + région), présentation, sites et activités, bouton. --}}
        <div class="rgx-car">
            <button type="button" class="rgx-arrow is-prev" data-rgx-prev aria-label="{{ __('Précédent') }}">{!! $rgIco['left'] !!}</button>
            <div class="rgx-track" data-rgx-track>
                @foreach($homeTouristCities as $city)
                    @php
                        $cImg = $city->thumbnail ?: $city->cover_image;
                        $cUrl = route('tourist.city', $city->slug);
                        $cRegion = \Illuminate\Support\Str::startsWith((string) $city->district, 'District Autonome') ? __('District Autonome') : ($city->region_administrative ?: $city->district);
                        $cActs = (int) ($rgActivities[$city->id] ?? 0);
                    @endphp
                    <article class="rgx-card">
                        <div class="rgx-card__media">
                            @if($cImg)<img src="{{ $cImg }}" alt="" loading="lazy" decoding="async" onerror="this.remove()">@endif
                            @if($loop->first && $city->is_featured)
                                <span class="rgx-card__star">{!! $rgIco['star'] !!}{{ __('Région vedette') }}</span>
                            @endif
                            <svg class="rgx-card__wave" viewBox="0 0 400 120" preserveAspectRatio="none" aria-hidden="true" focusable="false">
                                <path class="o" d="M0 46C120 6 260 4 400 30V120H0Z"/>
                                <path d="M0 52C130 20 250 28 400 52V120H0Z"/>
                            </svg>
                            <div class="rgx-card__cap">
                                <h3><a href="{{ $cUrl }}">{{ $city->name }}</a></h3>
                                @if($cRegion)<p>{!! $rgIco['pin-fill'] !!}{{ $cRegion }}</p>@endif
                            </div>
                        </div>
                        <div class="rgx-card__body">
                            <p class="rgx-card__txt">{{ $city->description ? \Illuminate\Support\Str::limit(strip_tags($city->description), 150) : __('Découvrez les sites et les adresses de :name.', ['name' => $city->name]) }}</p>
                            <ul class="rgx-card__stats">
                                <li><span>{!! $rgIco['palm'] !!}</span>{{ trans_choice(':count site|:count sites', $city->sites_count) }}</li>
                                @if($cActs > 0)<li><span>{!! $rgIco['camera'] !!}</span>{{ trans_choice(':count activité|:count activités', $cActs) }}</li>@endif
                            </ul>
                            <a href="{{ $cUrl }}" class="rgx-card__go" aria-label="{{ __('Découvrir la région') }} : {{ $city->name }}">{{ __('Découvrir la région') }}{!! $rgIco['arrow'] !!}</a>
                        </div>
                    </article>
                @endforeach
            </div>
            <button type="button" class="rgx-arrow is-next" data-rgx-next aria-label="{{ __('Suivant') }}">{!! $rgIco['right'] !!}</button>
        </div>
        <div class="rgx-foot">
            <div class="rgx-dots" data-rgx-dots aria-hidden="true"></div>
            <a href="{{ route('tourist.cities') }}" class="rgx-all">{{ __('Voir toutes les régions') }}{!! $rgIco['arrow'] !!}</a>
        </div>
        <script>
        (function () {
            const track = document.querySelector('[data-rgx-track]');
            if (!track) return;
            const dots = document.querySelector('[data-rgx-dots]');
            const page = () => track.clientWidth;
            const pages = () => Math.max(1, Math.round(track.scrollWidth / page()));
            function drawDots() {
                const n = pages(), cur = Math.min(n - 1, Math.round(track.scrollLeft / page()));
                dots.innerHTML = n > 1 ? Array.from({ length: n }, (_, i) => '<span' + (i === cur ? ' class="is-on"' : '') + '></span>').join('') : '';
                document.querySelector('[data-rgx-prev]').disabled = track.scrollLeft <= 2;
                document.querySelector('[data-rgx-next]').disabled = track.scrollLeft + page() >= track.scrollWidth - 2;
            }
            document.querySelector('[data-rgx-prev]').addEventListener('click', () => track.scrollBy({ left: -page(), behavior: 'smooth' }));
            document.querySelector('[data-rgx-next]').addEventListener('click', () => track.scrollBy({ left: page(), behavior: 'smooth' }));
            track.addEventListener('scroll', () => window.requestAnimationFrame(drawDots), { passive: true });
            window.addEventListener('resize', drawDots);
            drawDots();
            // Choix d'une ville : ouvre sa page.
            document.querySelector('[data-rgx-go]')?.addEventListener('change', e => { if (e.target.value) window.location.href = e.target.value; });
        })();
        </script>


        {{-- ── Catégories : retirées de l'accueil à la demande (bloc conservé, désactivé) ── --}}
        @if(false)
        @php
            $touristCats = \App\Models\TouristCategory::where('is_active', 1)->orderBy('sort_order')->limit(8)->get();
        @endphp
        @if($touristCats->isNotEmpty())
        <div class="mt-12 pt-10 border-t border-white/5" id="rt2-pills">
            <div class="flex items-center justify-center gap-3 mb-6">
                <span class="hidden sm:block w-8 h-px" style="background:rgba(235,110,0, 0.18)"></span>
                <p class="text-center text-[#0E3B2A] text-sm tracking-[.22em] uppercase font-elegant flex items-center gap-2">
                    <i class="fas fa-compass text-sm" style="color:#EB6E00"></i>
                    {{ __('Explorer par catégorie') }}
                </p>
                <span class="hidden sm:block w-8 h-px" style="background:rgba(235,110,0, 0.18)"></span>
            </div>
            <div class="grid grid-cols-2 gap-2.5 sm:flex sm:flex-wrap sm:justify-center" id="rt2-pills-row">
                @foreach($touristCats as $j => $cat)
                @php
                    $catColor = $cat->color ?: '#B85600';
                    $catRgb = sscanf(ltrim($catColor, '#'), '%02x%02x%02x') ?: [163, 69, 10];
                @endphp
                <a href="{{ route('tourist.cities', ['categorie' => $cat->slug]) }}"
                   class="rt2-pill {{ $j >= 4 ? 'rt2-pill-extra' : '' }}"
                   style="animation-delay: {{ $j * 45 }}ms; --pc: {{ $catRgb[0] }},{{ $catRgb[1] }},{{ $catRgb[2] }};">
                    <span class="rt2-pill-icon overflow-hidden">
                        @if($cat->icon_image_url)
                            <img src="{{ $cat->icon_image_url }}" alt="" class="w-full h-full object-cover rounded-full">
                        @else
                            <i class="{{ $cat->icon ?: 'fas fa-tag' }}"></i>
                        @endif
                    </span>
                    {{ $cat->name }}
                </a>
                @endforeach
            </div>
            @if($touristCats->count() > 4)
            <div class="mt-3 text-center sm:hidden">
                <button type="button" class="rt2-pills-toggle" id="rt2-pills-toggle" aria-expanded="false" aria-controls="rt2-pills-row">
                    <span id="rt2-pills-toggle-label">{{ __('Voir plus de catégories') }}</span>
                    <i class="fas fa-chevron-down text-[10px]"></i>
                </button>
            </div>
            @endif
        </div>
        @endif
        @endif

    </div>
</section>

<script>
(function () {
    /* ── IntersectionObserver : déclenche toutes les animations ── */
    const io = new IntersectionObserver(entries => {
        entries.forEach(e => {
            if (!e.isIntersecting) return;
            const id = e.target.id;
            if (id === 'rt2-main') {
                e.target.querySelector('.rt2-hero')?.style.setProperty('animation-play-state', 'running');
                e.target.querySelectorAll('.rt2-side').forEach(c => c.style.animationPlayState = 'running');
                e.target.querySelector('.rt2-line')?.style.setProperty('animation-play-state', 'running');
            }
            if (id === 'rt2-strip-section') {
                e.target.querySelectorAll('.rt2-strip-card').forEach(c => c.style.animationPlayState = 'running');
            }
            if (id === 'rt2-pills') {
                e.target.querySelectorAll('.rt2-pill').forEach(c => c.style.animationPlayState = 'running');
            }
            io.unobserve(e.target);
        });
    }, { threshold: 0.1 });

    /* Pause tout dès le départ */
    document.querySelectorAll('.rt2-hero, .rt2-side, .rt2-strip-card, .rt2-line, .rt2-pill').forEach(el => {
        el.style.animationPlayState = 'paused';
    });

    ['rt2-main','rt2-strip-section','rt2-pills'].forEach(id => {
        const el = document.getElementById(id);
        if (el) io.observe(el);
    });

    /* ── Pilules catégorie : « Voir plus » sur mobile ── */
    const pillsToggle = document.getElementById('rt2-pills-toggle');
    const pillsRow = document.getElementById('rt2-pills-row');
    const pillsToggleLabel = document.getElementById('rt2-pills-toggle-label');
    if (pillsToggle && pillsRow) {
        pillsToggle.addEventListener('click', () => {
            const expanded = pillsRow.classList.toggle('is-expanded');
            pillsToggle.classList.toggle('is-expanded', expanded);
            pillsToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            pillsToggleLabel.textContent = expanded ? 'Voir moins' : {{ \Illuminate\Support\Js::from(__('Voir plus de catégories')) }};
        });
    }

    /* ── Pilules domaine culturel : « Voir plus » sur mobile ── */
    const domainToggle = document.getElementById('domain-pills-toggle');
    const domainRow = document.getElementById('domain-pills-row');
    const domainToggleLabel = document.getElementById('domain-pills-toggle-label');
    if (domainToggle && domainRow) {
        domainToggle.addEventListener('click', () => {
            const expanded = domainRow.classList.toggle('is-expanded');
            domainToggle.classList.toggle('is-expanded', expanded);
            domainToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            domainToggleLabel.textContent = expanded ? 'Voir moins' : {{ \Illuminate\Support\Js::from(__('Voir plus de domaines')) }};
        });
    }

    /* ── Navigation strip ── */
    const strip = document.getElementById('rt2-strip');
    const prog  = document.getElementById('rt2-prog');
    const prev  = document.getElementById('rt2-prev');
    const next  = document.getElementById('rt2-next');
    const STEP  = 240;

    function updateProg() {
        if (!strip || !prog) return;
        const max = strip.scrollWidth - strip.clientWidth;
        prog.style.width = max > 0 ? (strip.scrollLeft / max * 100) + '%' : '0%';
    }
    if (strip) {
        strip.addEventListener('scroll', updateProg, { passive: true });
        updateProg();
    }
    prev?.addEventListener('click', () => strip?.scrollBy({ left: -STEP, behavior: 'smooth' }));
    next?.addEventListener('click', () => strip?.scrollBy({ left:  STEP, behavior: 'smooth' }));

    /* Drag-to-scroll */
    if (strip) {
        let isDown = false, startX, scrollLeft;
        strip.addEventListener('mousedown', e => { isDown = true; startX = e.pageX - strip.offsetLeft; scrollLeft = strip.scrollLeft; });
        strip.addEventListener('mouseleave', () => isDown = false);
        strip.addEventListener('mouseup', () => isDown = false);
        strip.addEventListener('mousemove', e => {
            if (!isDown) return;
            e.preventDefault();
            const x = e.pageX - strip.offsetLeft;
            strip.scrollLeft = scrollLeft - (x - startX) * 1.2;
        });
    }

    /* ── Tilt 3D sur le hero ── */
    const hero = document.querySelector('.rt2-hero');
    if (hero) {
        hero.addEventListener('mousemove', e => {
            const r = hero.getBoundingClientRect();
            const x = (e.clientX - r.left) / r.width  - .5;
            const y = (e.clientY - r.top)  / r.height - .5;
            hero.style.transform = `perspective(900px) rotateY(${x * 3.5}deg) rotateX(${-y * 2.5}deg)`;
        });
        hero.addEventListener('mouseleave', () => {
            hero.style.transform = '';
        });
    }
})();
</script>
@endif

{{-- ══════════════════════════════════════════════════════════
     SECTION : CULTURES IVOIRIENNES
══════════════════════════════════════════════════════════ --}}
@if(($homeCulturalPeoples ?? collect())->isNotEmpty())
<section id="cultures-ivoiriennes" class="clx-section py-16 sm:py-24 relative overflow-hidden"
    @if($culturesImage && $culturesImage->isVisible())
        style="--cultures-bg-image: url('{{ $culturesImage->image_url }}');"
    @endif
>
    <div class="section-watermark-bg"></div>

    @php
        $clxSvg = fn (string $body, bool $fill = true) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"'
            .($fill ? ' fill="currentColor" fill-rule="evenodd"' : ' fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"').'>'.$body.'</svg>';
        $clxIco = [
            'all' => $clxSvg('<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/>', false),
            'people' => $clxSvg('<circle cx="12" cy="7" r="3.2"/><path d="M6.5 20v-2.2c0-3 2.5-5.3 5.5-5.3s5.5 2.3 5.5 5.3V20z"/><circle cx="5.2" cy="9.2" r="2.3"/><path d="M1 19.5v-1.4c0-2.3 1.8-4 4.1-4 .7 0 1.3.1 1.9.4-1.2 1.2-1.9 2.8-1.9 4.6v.4z"/><circle cx="18.8" cy="9.2" r="2.3"/><path d="M23 19.5v-1.4c0-2.3-1.8-4-4.1-4-.7 0-1.3.1-1.9.4 1.2 1.2 1.9 2.8 1.9 4.6v.4z"/>'),
            'mask' => $clxSvg('<path d="M12 2C7.6 2 4.5 4.6 4.5 9.5c0 6 3.4 12.2 7.5 12.5 4.1-.3 7.5-6.5 7.5-12.5C19.5 4.6 16.4 2 12 2zM7.6 10.2c.7-1 2.6-1 3.3 0-.7.9-2.6.9-3.3 0zm5.5 0c.7-1 2.6-1 3.3 0-.7.9-2.6.9-3.3 0zM10 16.4h4c-.5 1-1.4 1.5-2 1.5s-1.5-.5-2-1.5z"/>'),
            'ritual' => $clxSvg('<path d="M4 6.5C4 4.6 7.6 3.5 12 3.5s8 1.1 8 3v11c0 1.9-3.6 3-8 3s-8-1.1-8-3zm1.9 0c0 .8 2.7 1.5 6.1 1.5s6.1-.7 6.1-1.5S15.4 5 12 5 5.9 5.7 5.9 6.5zM7.2 10.3v7.6l1.4.4v-7.6zm4.1.6v7.9h1.4v-7.9zm4.1-.2v7.6l1.4-.4v-7.6z"/>'),
            'food' => $clxSvg('<path d="M2.5 18.2h19v2.3h-19zM12 3.6a1.6 1.6 0 0 1 1.5 2.2A8.3 8.3 0 0 1 20.4 14v2.6H3.6V14a8.3 8.3 0 0 1 6.9-8.2A1.6 1.6 0 0 1 12 3.6z"/>'),
            'craft' => $clxSvg('<path d="M12 1.5l4.2 4.2L12 9.9 7.8 5.7zM12 14.1l4.2 4.2-4.2 4.2-4.2-4.2zM1.5 12l4.2-4.2L9.9 12l-4.2 4.2zM14.1 12l4.2-4.2 4.2 4.2-4.2 4.2zM12 10.1l1.9 1.9-1.9 1.9-1.9-1.9z"/>'),
            'music' => $clxSvg('<path d="M9 4.6 20.5 2v12.4a3.1 3.1 0 1 1-2.1-2.9V6.4l-7.3 1.7v8.3A3.1 3.1 0 1 1 9 13.5z"/>'),
            'heritage' => $clxSvg('<path d="M12 1.8 2 7.3v1.9h20V7.3zM3.8 10.6h3.1v7.2H3.8zm6.65 0h3.1v7.2h-3.1zm6.65 0h3.1v7.2h-3.1zM2.3 19.2h19.4v2.6H2.3z"/>'),
            'pin' => $clxSvg('<path d="M12 1.8a7.7 7.7 0 0 0-7.7 7.7c0 5.5 6.2 11.7 7 12.4.4.4 1 .4 1.4 0 .8-.7 7-6.9 7-12.4A7.7 7.7 0 0 0 12 1.8zm0 4.8a2.9 2.9 0 1 1 0 5.8 2.9 2.9 0 0 1 0-5.8z"/>'),
            'star' => $clxSvg('<path d="m12 2.6 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.4l-5.8 3.1 1.1-6.5-4.7-4.6 6.5-.9z"/>'),
            'arrow' => $clxSvg('<path d="M4.5 12h14.5M13.5 6.5 19 12l-5.5 5.5"/>', false),
        ];
        // Photo du peuple telle qu'enregistrée en base (couverture, sinon vignette).
        $clxImg = fn ($p) => $p->cover_image ?: $p->thumbnail;
        // Peuples : même ordre que l'accueil (vedettes puis ordre manuel) ; « À la une » = le premier qui a une photo en base.
        $clxPeoples = \App\Models\CulturalPeople::where('is_active', 1)->orderByDesc('is_featured')->orderBy('sort_order')->orderBy('name')->limit(25)->get();
        $clxFeat = $clxPeoples->first(fn ($p) => $clxImg($p)) ?? $clxPeoples->first();
        $clxOthers = $clxPeoples->reject(fn ($p) => $clxFeat && $p->is($clxFeat))->take(24)->values();
        $clxPages = (int) ceil($clxOthers->count() / 6);
        // Compteurs réels.
        $clxPeopleCount = \App\Models\CulturalPeople::where('is_active', 1)->count();
        $clxZones = \App\Models\CulturalPeople::where('is_active', 1)->whereNotNull('zone_geographique')->distinct()->count('zone_geographique');
        $clxSites = \Illuminate\Support\Facades\DB::table('tourist_sites')->join('tourist_categories', 'tourist_categories.id', '=', 'tourist_sites.category_id')
            ->where('tourist_sites.is_active', 1)->whereNull('tourist_sites.deleted_at')->whereIn('tourist_categories.slug', ['sites-culturels', 'monuments-patrimoine'])->count();
        // Catégories : domaines culturels existants (filtre ?domaine= de la page Cultures).
        $clxTiles = [
            ['all', __('Toutes'), __('les cultures'), route('cultural.peoples')],
            ['people', __('Peuples'), __('& Ethnies'), route('cultural.peoples').'#peuples'],
            ['mask', __('Masques'), __('& Art sacré'), route('cultural.peoples', ['domaine' => 'masques-arts-sacres'])],
            ['ritual', __('Traditions'), __('& Rituels'), route('cultural.peoples', ['domaine' => 'rites-de-passage'])],
            ['food', __('Gastronomie'), __('locale'), route('cultural.peoples', ['domaine' => 'gastronomie'])],
            ['craft', __('Artisanat'), __('& Savoir-faire'), route('cultural.peoples', ['domaine' => 'artisanat-arts-visuels'])],
            ['music', __('Danses'), __('& Musiques'), route('cultural.peoples', ['domaine' => 'musique-chant'])],
            ['heritage', __('Patrimoine'), __('culturel'), route('tourist.cities', ['categorie' => 'sites-culturels'])],
        ];
        $clxPalette = ['#006B3F', '#9A4A0C', '#6B3410', '#006B3F', '#8A3F0A', '#006B3F'];
    @endphp

    <div class="clx relative" id="clx">

        {{-- Bandeau --}}
        @include('partials.home.section-banner', [
            'uid' => 'clx',
            'titleSize' => 3.9,
            'bannerKey' => 'cultures',
            'photo' => \App\Models\HomeSectionBanner::urlFor('cultures'),
            'badgeIcon' => $clxIco['heritage'],
            'badge' => __('Patrimoine vivant'),
            'titleA' => __('Cultures'),
            'titleB' => __('Ivoiriennes'),
            'lead1' => __('Peuples, traditions, masques, gastronomie…'),
            'lead2' => __('Plongez dans la richesse des 60 ethnies de Côte d\'Ivoire.'),
            'stats' => [
                ['icon' => $clxIco['people'], 'value' => 60, 'label' => __('Ethnies'), 'url' => route('cultural.peoples').'#peuples'],
                ['icon' => $clxIco['mask'], 'label' => __('Danses & Rituels'), 'url' => route('cultural.peoples', ['domaine' => 'musique-chant'])],
                ['icon' => $clxIco['food'], 'label' => __('Gastronomie traditionnelle'), 'url' => route('cultural.peoples', ['domaine' => 'gastronomie'])],
                ['icon' => $clxIco['craft'], 'label' => __('Artisanat & Savoir-faire'), 'url' => route('cultural.peoples', ['domaine' => 'artisanat-arts-visuels'])],
                ['icon' => $clxIco['heritage'], 'label' => __('Sites & Patrimoine'), 'url' => route('tourist.cities', ['categorie' => 'sites-culturels'])],
            ],
            'btnLabel' => __('Explorer les cultures'),
            'btnUrl' => route('cultural.peoples'),
            'arrow' => $clxIco['arrow'],
        ])

        {{-- Catégories --}}
        <nav class="clx-tiles" aria-label="{{ __('Explorer par thème') }}">
            @foreach($clxTiles as $i => [$ico, $l1, $l2, $url])
                <a href="{{ $url }}" class="clx-tile {{ $i === 0 ? 'is-active' : '' }}" @if($i === 0) aria-current="true" @endif>
                    <span class="clx-tile__ico">{!! $clxIco[$ico] !!}</span>
                    <span class="clx-tile__txt">{{ $l1 }} <br>{{ $l2 }}</span>
                </a>
            @endforeach
        </nav>

        <div class="clx-body">
            {{-- Peuple à la une --}}
            @if($clxFeat)
                @php $clxFeatImg = $clxImg($clxFeat); @endphp
                <a href="{{ route('cultural.people', $clxFeat->slug) }}" class="clx-feat reveal">
                    @if($clxFeatImg)<img class="clx-feat__img" src="{{ $clxFeatImg }}" alt="" loading="lazy" decoding="async">@endif
                    <span class="clx-feat__kente" aria-hidden="true"></span>
                    <span class="clx-feat__txt">
                        <span class="clx-feat__pill">{!! $clxIco['star'] !!}{{ __('À la une') }}</span>
                        <span class="clx-feat__h"><small>{{ __('Le peuple') }}</small>{{ $clxFeat->name }}</span>
                        <span class="clx-feat__desc">{{ \Illuminate\Support\Str::limit(strip_tags(app()->getLocale() === 'en' && $clxFeat->description_en ? $clxFeat->description_en : (string) $clxFeat->description), 120) }}</span>
                        <span class="clx-feat__btn">{{ __('Découvrir le peuple') }}{!! $clxIco['arrow'] !!}</span>
                    </span>
                </a>
            @endif

            {{-- Peuples --}}
            <div class="clx-pages">
                @foreach($clxOthers->chunk(6) as $pi => $chunk)
                    <div class="clx-grid" data-clx-page="{{ $pi }}" @if($pi > 0) hidden @endif>
                        @foreach($chunk as $p)
                            @php $pImg = $clxImg($p); @endphp
                            <a href="{{ route('cultural.people', $p->slug) }}" class="clx-card" @unless($pImg) style="--clx-c: {{ $clxPalette[crc32($p->slug) % count($clxPalette)] }}" @endunless>
                                @if($pImg)
                                    <img src="{{ $pImg }}" alt="" loading="lazy" decoding="async">
                                @else
                                    <span class="clx-card__initial" aria-hidden="true">{{ mb_substr($p->name, 0, 1) }}</span>
                                @endif
                                <span class="clx-card__body">
                                    <span class="clx-card__name">{{ $p->name }}</span>
                                    @if($p->capitale_culturelle)
                                        <span class="clx-card__city">{!! $clxIco['pin'] !!}{{ $p->capitale_culturelle }}</span>
                                    @endif
                                </span>
                                <span class="clx-card__go" aria-hidden="true">{!! $clxIco['arrow'] !!}</span>
                            </a>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Pied : compteurs, pages, lien --}}
        <div class="clx-foot">
            <ul class="clx-stats">
                <li><span class="clx-stats__ico">{!! $clxIco['people'] !!}</span><span><b>{{ $clxPeopleCount }}</b>{{ __('Peuples présentés') }}</span></li>
                <li><span class="clx-stats__ico">{!! $clxIco['heritage'] !!}</span><span><b>{{ $clxSites }}</b>{{ __('Sites culturels') }}</span></li>
                <li><span class="clx-stats__ico">{!! $clxIco['pin'] !!}</span><span><b>{{ $clxZones }}</b>{{ __('Aires culturelles') }}</span></li>
            </ul>
            @if($clxPages > 1)
                <div class="clx-dots" role="group" aria-label="{{ __('Pages des peuples') }}">
                    @for($d = 0; $d < $clxPages; $d++)
                        <button type="button" class="clx-dot {{ $d === 0 ? 'is-on' : '' }}" data-clx-dot="{{ $d }}" aria-label="{{ __('Page :n', ['n' => $d + 1]) }}" @if($d === 0) aria-current="true" @endif></button>
                    @endfor
                </div>
            @else
                <span></span>
            @endif
            <a href="{{ route('cultural.peoples') }}" class="clx-more">{{ __('Explorer toutes les cultures') }}{!! $clxIco['arrow'] !!}</a>
        </div>
        <script>
        (function () {
            var root = document.getElementById('clx'); if (!root) return;
            root.querySelectorAll('[data-clx-dot]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var n = b.getAttribute('data-clx-dot');
                    root.querySelectorAll('[data-clx-page]').forEach(function (p) { p.hidden = p.getAttribute('data-clx-page') !== n; });
                    root.querySelectorAll('[data-clx-dot]').forEach(function (d) { var on = d === b; d.classList.toggle('is-on', on); if (on) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
                });
            });
        })();
        </script>

        {{-- Domaines culturels : retirés de l'accueil à la demande (bloc conservé, désactivé) --}}
        @if(false && ($homeCulturalDomains ?? collect())->isNotEmpty())
        <div class="mt-12 pt-10 border-t border-white/5">
            <p class="text-center text-[#0E3B2A] text-sm tracking-[.2em] uppercase font-elegant mb-6">{{ __('Explorer par domaine') }}</p>
            <div class="grid grid-cols-2 gap-3 sm:flex sm:flex-wrap sm:justify-center" id="domain-pills-row">
                @foreach($homeCulturalDomains as $j => $domain)
                <a href="{{ route('cultural.peoples', ['domaine' => $domain->slug]) }}" class="domain-pill group inline-flex items-center gap-2 px-4 py-2 rounded-full border border-white/10 bg-white/5 hover:border-gold-500/40 hover:bg-gold-500/10 transition-all duration-200 {{ $j >= 4 ? 'domain-pill-extra' : '' }}">
                    <i class="{{ $domain->icon }} text-sm" style="color: {{ $domain->color }}"></i>
                    <span class="text-[#0E3B2A] group-hover:text-[#B85600] text-sm font-medium transition-colors">{{ $domain->name }}</span>
                </a>
                @endforeach
            </div>
            @if($homeCulturalDomains->count() > 4)
            <div class="mt-3 text-center sm:hidden">
                <button type="button" class="rt2-pills-toggle" id="domain-pills-toggle" aria-expanded="false" aria-controls="domain-pills-row">
                    <span id="domain-pills-toggle-label">{{ __('Voir plus de domaines') }}</span>
                    <i class="fas fa-chevron-down text-[10px]"></i>
                </button>
            </div>
            @endif
        </div>
        @endif

    </div>
</section>

{{-- Bannière publicitaire (Administration › Bannières publicitaires) --}}
@include('partials.home-promo-banner', ['placement' => 'after_cultures'])
@endif

{{-- ══════════════════════════════════════════════════════════
     SECTION : ÉVÉNEMENTS
══════════════════════════════════════════════════════════ --}}
<section id="evenements" class="evx-section py-16 sm:py-24 relative overflow-hidden"
    @if($evenementsImage && $evenementsImage->isVisible())
        style="--evenements-bg-image: url('{{ $evenementsImage->image_url }}');"
    @endif
>
    <div class="section-watermark-bg"></div>

    @php
        $evxSvg = fn (string $body, bool $fill = true) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"'
            .($fill ? ' fill="currentColor" fill-rule="evenodd"' : ' fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"').'>'.$body.'</svg>';
        $evxIco = [
            'all' => $evxSvg('<rect x="3.5" y="3.5" width="7" height="7" rx="2"/><rect x="13.5" y="3.5" width="7" height="7" rx="2"/><rect x="3.5" y="13.5" width="7" height="7" rx="2"/><rect x="13.5" y="13.5" width="7" height="7" rx="2"/>', false),
            'calendar' => $evxSvg('<path d="M7 2.5h2V4h6V2.5h2V4h1.5A2.5 2.5 0 0 1 21 6.5v12a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 18.5v-12A2.5 2.5 0 0 1 5.5 4H7zM5 9v9.5c0 .3.2.5.5.5h13c.3 0 .5-.2.5-.5V9zm2 2.5h2.5V14H7zm3.75 0h2.5V14h-2.5zm3.75 0H17V14h-2.5zM7 15.5h2.5V18H7zm3.75 0h2.5V18h-2.5z"/>'),
            'festivals' => $evxSvg('<path d="M4 6.5C4 4.6 7.6 3.5 12 3.5s8 1.1 8 3v11c0 1.9-3.6 3-8 3s-8-1.1-8-3zm1.9 0c0 .8 2.7 1.5 6.1 1.5s6.1-.7 6.1-1.5S15.4 5 12 5 5.9 5.7 5.9 6.5zM7.2 10.3v7.6l1.4.4v-7.6zm4.1.6v7.9h1.4v-7.9zm4.1-.2v7.6l1.4-.4v-7.6z"/>'),
            'concerts' => $evxSvg('<path d="M9 4.6 20.5 2v12.4a3.1 3.1 0 1 1-2.1-2.9V6.4l-7.3 1.7v8.3A3.1 3.1 0 1 1 9 13.5z"/>'),
            'expositions' => $evxSvg('<path d="M3 4.5A1.5 1.5 0 0 1 4.5 3h15A1.5 1.5 0 0 1 21 4.5v15a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 19.5zM5 5v11.2l4-4.6 3.2 3.6 2.3-2.4L19 17V5zm10.5 1.8a1.9 1.9 0 1 1 0 3.8 1.9 1.9 0 0 1 0-3.8z"/>'),
            'evenements-culturels' => $evxSvg('<path d="M2.5 4.2c2.6-1.3 5.6-1.6 8.6-.9l.3 4.8c.3 4.1-1.6 7.2-4.2 7.6-2.5.3-4.9-2.3-5.2-6.4zM5 8.4c.6-.4 1.5-.4 2 .1-.5.6-1.5.6-2-.1zm4.2-.3c-.5.6-1.5.6-2 .1.6-.5 1.5-.5 2-.1zm-3.4 3.6c1 .7 2.3.6 3.1-.3-.5 1.3-2.4 1.5-3.1.3zM12.9 7.6c2.9-.5 6-.1 8.6 1.3l-.4 5.5c-.3 4.1-2.9 6.7-5.4 6.3-2.5-.4-4.3-3.6-3.9-7.7zm2.4 3.6c.5-.5 1.4-.6 2-.1-.5.7-1.5.6-2 .1zm4.1.4c-.5.6-1.5.5-2 0 .6-.5 1.5-.5 2 0zm-3.7 4.9c.6-1 2.3-1 3 .1-1-.5-2-.5-3-.1z"/>'),
            'evenements-sportifs' => $evxSvg('<path d="M7 3h10v2h3.5v2.5A4.5 4.5 0 0 1 16.6 12 5 5 0 0 1 13 14.8V17h3v2.5H8V17h3v-2.2A5 5 0 0 1 7.4 12 4.5 4.5 0 0 1 3.5 7.5V5H7zM5.5 7v.5c0 1 .6 1.9 1.5 2.3V7zm11.5 0v2.8c.9-.4 1.5-1.3 1.5-2.3V7z"/>'),
            'gastronomie-events' => $evxSvg('<path d="M3 3h18l1.2 5.2A2.8 2.8 0 0 1 19.4 11a2.8 2.8 0 0 1-2.5-1.5A2.8 2.8 0 0 1 14.5 11 2.8 2.8 0 0 1 12 9.5 2.8 2.8 0 0 1 9.5 11a2.8 2.8 0 0 1-2.4-1.5A2.8 2.8 0 0 1 4.6 11a2.8 2.8 0 0 1-2.8-2.8zM4 12.6l.6.1c1 0 1.8-.3 2.5-.9.7.6 1.5.9 2.4.9s1.8-.3 2.5-.9c.7.6 1.6.9 2.5.9s1.8-.3 2.4-.9c.7.6 1.6.9 2.5.9l.6-.1V21h-5v-5h-6v5H4z"/>'),
            'conferences' => $evxSvg('<path d="M12 2a3.5 3.5 0 0 1 3.5 3.5V11a3.5 3.5 0 0 1-7 0V5.5A3.5 3.5 0 0 1 12 2zM5.5 10.5h2V11a4.5 4.5 0 0 0 9 0v-.5h2V11a6.5 6.5 0 0 1-5.5 6.4V20h3v2h-8v-2h3v-2.6A6.5 6.5 0 0 1 5.5 11z"/>'),
            'traditions' => $evxSvg('<path d="M12 2C7.6 2 4.5 4.6 4.5 9.5c0 6 3.4 12.2 7.5 12.5 4.1-.3 7.5-6.5 7.5-12.5C19.5 4.6 16.4 2 12 2zM7.6 10.2c.7-1 2.6-1 3.3 0-.7.9-2.6.9-3.3 0zm5.5 0c.7-1 2.6-1 3.3 0-.7.9-2.6.9-3.3 0zM10 16.4h4c-.5 1-1.4 1.5-2 1.5s-1.5-.5-2-1.5z"/>'),
            'pin' => $evxSvg('<path d="M12 1.8a7.7 7.7 0 0 0-7.7 7.7c0 5.5 6.2 11.7 7 12.4.4.4 1 .4 1.4 0 .8-.7 7-6.9 7-12.4A7.7 7.7 0 0 0 12 1.8zm0 4.8a2.9 2.9 0 1 1 0 5.8 2.9 2.9 0 0 1 0-5.8z"/>'),
            'star' => $evxSvg('<path d="m12 3.2 2.6 5.3 5.8.8-4.2 4.1 1 5.8L12 16.5l-5.2 2.7 1-5.8-4.2-4.1 5.8-.8z"/>', false),
            'arrow' => $evxSvg('<path d="M4.5 12h14.5M13.5 6.5 19 12l-5.5 5.5"/>', false),
            'prev' => $evxSvg('<path d="m14.5 5.5-6.5 6.5 6.5 6.5"/>', false),
            'next' => $evxSvg('<path d="m9.5 5.5 6.5 6.5-6.5 6.5"/>', false),
            'ticket' => $evxSvg('<path d="M3 7.5A1.5 1.5 0 0 1 4.5 6h15A1.5 1.5 0 0 1 21 7.5V10a2 2 0 0 0 0 4v2.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 16.5V14a2 2 0 0 0 0-4z"/>'),
        ];
        // Événements à venir (ordre chronologique), par pages de 3 ; s'il y en a moins de 3, on complète avec les plus récents déjà passés, marqués « Terminé ».
        $evxBase = fn () => \App\Models\Event::with('category')->where('status', 'published');
        $evxList = $evxBase()->notFinished()->orderBy('starts_at')->limit(15)->get();
        if ($evxList->count() < 3) {
            $evxList = $evxList->concat($evxBase()->whereNotIn('id', $evxList->pluck('id'))->orderByDesc('starts_at')->limit(3 - $evxList->count())->get());
        }
        $evxPages = $evxList->chunk(3)->values();
        $evxIsPast = fn ($e) => ($e->ends_at ?? $e->starts_at)?->isPast() ?? false;
        $evxHasUpcoming = $evxList->contains(fn ($e) => ! $evxIsPast($e));
        $evxCats = \App\Models\EventCategory::orderBy('sort_order')->limit(5)->get();
    @endphp

    <div class="evx relative" id="evx">

        {{-- Bandeau --}}
        @include('partials.home.section-banner', [
            'uid' => 'evx',
            'titleSize' => 3.7,
            'bannerKey' => 'evenements',
            'photo' => \App\Models\HomeSectionBanner::urlFor('evenements'),
            'photoPos' => '50% 20%',
            'badgeIcon' => $evxIco['calendar'],
            'badge' => __('Agenda culturel & touristique'),
            'titleA' => $evxHasUpcoming ? __('Événements à') : __('Derniers'),
            'titleB' => $evxHasUpcoming ? __('venir') : __('événements'),
            'lead1' => __('Festivals, expositions, spectacles, salons, rencontres…'),
            'lead2' => __('Vivez les temps forts de la culture en Côte d\'Ivoire.'),
            'stats' => $evxCats->map(fn ($cat) => [
                'icon' => $evxIco[$cat->slug] ?? $evxIco['calendar'],
                'label' => $cat->localized('name'),
                'url' => route('events.index', ['categorie' => $cat->slug]),
            ])->all(),
            'btnLabel' => __('Voir l\'agenda'),
            'btnUrl' => route('events.index'),
            'arrow' => $evxIco['arrow'],
        ])

        {{-- Catégories (catégories d'événements en base, filtre ?categorie= de l'agenda) --}}
        <nav class="evx-cats" aria-label="{{ __('Catégories d\'événements') }}">
            <a href="{{ route('events.index') }}" class="evx-cat is-active" aria-current="true"><span class="evx-cat__ico">{!! $evxIco['all'] !!}</span>{{ __('Tous les événements') }}</a>
            @foreach($evxCats as $cat)
                <a href="{{ route('events.index', ['categorie' => $cat->slug]) }}" class="evx-cat"><span class="evx-cat__ico">{!! $evxIco[$cat->slug] ?? $evxIco['calendar'] !!}</span>{{ $cat->localized('name') }}</a>
            @endforeach
        </nav>

        {{-- Événements --}}
        <div class="evx-body">
            <div class="evx-pages">
                @forelse($evxPages as $pi => $page)
                    <div class="evx-grid" data-evx-page="{{ $pi }}" @if($pi > 0) hidden @endif>
                        @foreach($page->values() as $k => $ev)
                            @php
                                $evStart = $ev->starts_at?->copy()->locale(app()->getLocale());
                                $evPast = $evxIsPast($ev);
                                $evTitle = $ev->localized('title');
                                $evPlace = $ev->location_name && $ev->city && ! str_contains(mb_strtolower($ev->location_name), mb_strtolower($ev->city))
                                    ? $ev->location_name.', '.$ev->city : ($ev->location_name ?: ($ev->city ?: "Côte d'Ivoire"));
                                $evCatIco = $evxIco[$ev->category?->slug] ?? $evxIco['calendar'];
                            @endphp
                            <article class="evx-card {{ $k === 0 ? 'evx-card--lead' : '' }} {{ $evPast ? 'is-past' : '' }}">
                                <div class="evx-card__media">
                                    @if($ev->cover_url)
                                        <img src="{{ $ev->cover_url }}" alt="{{ $ev->cover_alt ?: $evTitle }}" loading="lazy" decoding="async">
                                    @else
                                        <span class="evx-card__ph" aria-hidden="true">{!! $evCatIco !!}</span>
                                    @endif
                                    @if($evStart)
                                        <span class="evx-date" aria-hidden="true"><b>{{ $evStart->format('d') }}</b><span>{{ mb_strtoupper(rtrim($evStart->translatedFormat('M'), '.')) }}</span><i>{{ $evStart->format('Y') }}</i></span>
                                    @endif
                                    @if($evPast)
                                        <span class="evx-flag is-past">{{ __('Terminé') }}</span>
                                    @elseif($k === 0)
                                        <span class="evx-flag">{!! $evxIco['star'] !!}{{ __('Événement phare') }}</span>
                                    @endif
                                    @if($k > 0)
                                        <span class="evx-fav">@include('partials.place-card-fav', ['providerId' => $ev->id, 'name' => $evTitle, 'favType' => 'event', 'favIcon' => 'heart', 'favClass' => 'evx-fav__btn'])</span>
                                    @endif
                                </div>
                                <div class="evx-card__body">
                                    @if($ev->category)
                                        <p class="evx-tag">{!! $evCatIco !!}{{ $ev->category->localized('name') }}</p>
                                    @endif
                                    <h3 class="evx-card__title"><a href="{{ route('events.show', $ev->slug) }}" class="evx-card__link">{{ $evTitle }}</a></h3>
                                    @if($k === 0)
                                        <div class="evx-card__foot">
                                            <ul class="evx-meta">
                                                @if($evStart)<li>{!! $evxIco['calendar'] !!}{{ ucfirst($evStart->translatedFormat('l j F Y')) }}</li>@endif
                                                <li>{!! $evxIco['pin'] !!}{{ $evPlace }}</li>
                                            </ul>
                                            <span class="evx-card__btn" aria-hidden="true">{{ __('Voir l\'événement') }}{!! $evxIco['arrow'] !!}</span>
                                        </div>
                                    @else
                                        <div class="evx-card__foot">
                                            <span class="evx-meta__city">{!! $evxIco['pin'] !!}{{ $ev->city ?: $evPlace }}</span>
                                            <span class="evx-card__go" aria-hidden="true">{!! $evxIco['arrow'] !!}</span>
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </div>
                @empty
                    <p class="evx-empty">{{ __('Aucun événement à venir pour le moment.') }}</p>
                @endforelse
            </div>

            <a href="{{ route('events.index') }}" class="evx-cta">
                <span class="evx-cta__ico">{!! $evxIco['calendar'] !!}</span>
                <span class="evx-cta__h">{{ __('Tout l\'agenda culturel') }}</span>
                <span class="evx-cta__p">{{ __('Festivals, rencontres, expositions et spectacles à travers la Côte d\'Ivoire.') }}</span>
                <span class="evx-cta__btn">{{ __('Voir tous les événements') }}{!! $evxIco['arrow'] !!}</span>
            </a>
        </div>

        {{-- Pied : pages et lien --}}
        <div class="evx-foot">
            <span></span>
            @if($evxPages->count() > 1)
                <div class="evx-nav" role="group" aria-label="{{ __('Pages des événements') }}">
                    <button type="button" class="evx-arrow" data-evx-step="-1" aria-label="{{ __('Précédent') }}">{!! $evxIco['prev'] !!}</button>
                    <span class="evx-dots">
                        @foreach($evxPages as $pi => $page)
                            <button type="button" class="evx-dot {{ $pi === 0 ? 'is-on' : '' }}" data-evx-dot="{{ $pi }}" aria-label="{{ __('Page :n', ['n' => $pi + 1]) }}" @if($pi === 0) aria-current="true" @endif></button>
                        @endforeach
                    </span>
                    <button type="button" class="evx-arrow" data-evx-step="1" aria-label="{{ __('Suivant') }}">{!! $evxIco['next'] !!}</button>
                </div>
            @else
                <span></span>
            @endif
            <a href="{{ route('events.index') }}" class="evx-more">{{ __('Voir l\'agenda complet') }}{!! $evxIco['arrow'] !!}</a>
        </div>
    </div>
    @include('partials.place-card-script')
    <script>
    (function () {
        var root = document.getElementById('evx'); if (!root) return;
        var pages = root.querySelectorAll('[data-evx-page]'), dots = root.querySelectorAll('[data-evx-dot]'), cur = 0;
        function go(n) {
            if (!pages.length) return;
            cur = (n + pages.length) % pages.length;
            pages.forEach(function (p, i) { p.hidden = i !== cur; });
            dots.forEach(function (d, i) { d.classList.toggle('is-on', i === cur); if (i === cur) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
        }
        dots.forEach(function (d, i) { d.addEventListener('click', function () { go(i); }); });
        root.querySelectorAll('[data-evx-step]').forEach(function (b) { b.addEventListener('click', function () { go(cur + parseInt(b.getAttribute('data-evx-step'), 10)); }); });
    })();
    </script>
</section>

{{-- ══════════════════════════════════════════════════════════
     SECTION : ART & CRÉATIONS
══════════════════════════════════════════════════════════ --}}
@php
    // Image de fond choisie dans l'administration (Apparence → Art & Créations).
    $artBg = \Illuminate\Support\Facades\Schema::hasTable('art_section_images') ? \App\Models\ArtSectionImage::query()->find(1) : null;
    $artBgUrl = $artBg && $artBg->isVisible() ? $artBg->image_url : null;
@endphp
@if($artBgUrl)
<style>
    /* !important : le thème clair force « background » sur cette section. */
    #art-creations.has-bg { isolation: isolate; background-image: var(--art-bg) !important; background-size: cover !important; background-position: center !important; background-repeat: no-repeat !important; }
    /* Voile uni (clair en thème clair, sombre en thème sombre) : garde le titre et les cartes lisibles. */
    #art-creations.has-bg::before { content: ''; position: absolute; inset: 0; z-index: -1; background: rgba(14,59,42,.78); }
    html:not(.dark) #art-creations.has-bg::before { background: rgba(195,218,205,.7); }
</style>
@endif
<section id="art-creations" class="artx-section py-16 sm:py-24 relative overflow-hidden">
    @php
        $axSvg = fn (string $body, bool $fill = true) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"'
            .($fill ? ' fill="currentColor" fill-rule="evenodd"' : ' fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"').'>'.$body.'</svg>';
        $axIco = [
            'all' => $axSvg('<rect x="3.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.5"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.5"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.5"/>', false),
            'peintures' => $axSvg('<path d="M12 2.5C6.5 2.5 2.5 6.4 2.5 11.5c0 5 4 9 9 9 1.4 0 2.3-.8 2.3-2 0-.6-.3-1-.6-1.4-.3-.4-.6-.8-.6-1.3 0-1 .8-1.6 1.8-1.6h2.2c3.3 0 5.9-2.4 5.9-5.6C21.5 5.7 17.3 2.5 12 2.5zM6.8 12.6a1.6 1.6 0 1 1 0-3.2 1.6 1.6 0 0 1 0 3.2zm2.9-4.4a1.6 1.6 0 1 1 0-3.2 1.6 1.6 0 0 1 0 3.2zm4.6 0a1.6 1.6 0 1 1 0-3.2 1.6 1.6 0 0 1 0 3.2zm3 4.2a1.6 1.6 0 1 1 0-3.2 1.6 1.6 0 0 1 0 3.2z"/>'),
            'sculptures' => $axSvg('<path d="M12 2c3 0 5 2.3 5 5.4 0 2.4-1.1 4.4-2.6 5.4l.4 1.7c2.6.6 4.7 2 5.2 4v1h-16v-1c.5-2 2.6-3.4 5.2-4l.4-1.7C8.1 11.8 7 9.8 7 7.4 7 4.3 9 2 12 2zM6 20.5h12V22H6z"/>'),
            'photographies' => $axSvg('<path d="M8.5 4h7l1.5 2.5h3A2 2 0 0 1 22 8.5v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-10a2 2 0 0 1 2-2h3zM12 9a4.3 4.3 0 1 0 0 8.6A4.3 4.3 0 0 0 12 9zm0 2a2.3 2.3 0 1 1 0 4.6 2.3 2.3 0 0 1 0-4.6z"/>'),
            'artisanat-art' => $axSvg('<path d="M8.5 2.5h7v2h-1c0 1.5 1 2.4 2.1 3.9C17.9 10 18.5 12 18.5 14c0 4.3-3 7.5-6.5 7.5S5.5 18.3 5.5 14c0-2 .6-4 1.9-5.6C8.5 6.9 9.5 6 9.5 4.5h-1z"/>'),
            'illustrations' => $axSvg('<path d="M14.5 2.5l7 7-2.2 2.2-1-1L13 16l-1.3 4.8L3 22l1.2-8.7L9 12l5.3-5.3-1-1zM6.4 15.6l-.9 3.7 3.7-.9-.6-1.4a1.5 1.5 0 1 1 .2-1.6z"/>'),
            'objets-art' => $axSvg('<path d="M7 2.5h10v9H7zM5 12.5h14v3H5zM6 15.5h2.2l-.7 6H5.3zM15.8 15.5H18l.7 6h-2.2z"/>'),
            'oeuvres-contemporaines' => $axSvg('<path d="M12 2l2.2 6.2L20.5 10l-6.3 2-2.2 6.2-2.2-6.2L3.5 10l6.3-1.8zM18.5 15l1 2.6 2.5.9-2.5 1-1 2.5-1-2.5-2.5-1 2.5-.9z"/>'),
            'user' => $axSvg('<circle cx="12" cy="8" r="4"/><path d="M4 20.5c.8-3.8 4-6 8-6s7.2 2.2 8 6"/>', false),
            'check' => $axSvg('<path d="M12 2a10 10 0 1 1 0 20 10 10 0 0 1 0-20zm4.6 6.4-5.9 5.9-3-3-1.5 1.5 4.5 4.5 7.4-7.4z"/>'),
            'cart' => $axSvg('<path d="M2 3h3l2.2 11.2a2 2 0 0 0 2 1.6h8.6a2 2 0 0 0 2-1.5L21.5 7H6.3"/><circle cx="9.5" cy="20" r="1.4"/><circle cx="17.5" cy="20" r="1.4"/>', false),
            'arrow' => $axSvg('<path d="M4.5 12h14.5M13.5 6.5 19 12l-5.5 5.5"/>', false),
            'prev' => $axSvg('<path d="m14.5 5.5-6.5 6.5 6.5 6.5"/>', false),
            'next' => $axSvg('<path d="m9.5 5.5 6.5 6.5-6.5 6.5"/>', false),
            'people' => $axSvg('<circle cx="12" cy="7" r="3.2"/><path d="M6.5 20v-2.2c0-3 2.5-5.3 5.5-5.3s5.5 2.3 5.5 5.3V20z"/><circle cx="5.2" cy="9.2" r="2.3"/><path d="M1 19.5v-1.4c0-2.3 1.8-4 4.1-4 .7 0 1.3.1 1.9.4-1.2 1.2-1.9 2.8-1.9 4.6v.4z"/><circle cx="18.8" cy="9.2" r="2.3"/><path d="M23 19.5v-1.4c0-2.3-1.8-4-4.1-4-.7 0-1.3.1-1.9.4 1.2 1.2 1.9 2.8 1.9 4.6v.4z"/>'),
            'layers' => $axSvg('<path d="M12 3 2.5 8 12 13l9.5-5zM2.5 12 12 17l9.5-5M2.5 16 12 21l9.5-5"/>', false),
            'medal' => $axSvg('<path d="M7 2h4l1 3.5L13 2h4l-2.6 6.3A6.5 6.5 0 1 1 9.6 8.3zM12 10.5a4.5 4.5 0 1 0 0 9 4.5 4.5 0 0 0 0-9zm0 1.6 1.2 2.4 2.6.4-1.9 1.8.5 2.6-2.4-1.2-2.4 1.2.5-2.6-1.9-1.8 2.6-.4z"/>'),
            'pen' => $axSvg('<path d="M14.5 2.5l7 7-2.2 2.2-1-1L13 16l-1.3 4.8L3 22l1.2-8.7L9 12l5.3-5.3-1-1z"/>'),
        ];
        // Œuvres publiées (même ordre que l'accueil : vedettes puis plus récentes), par pages de 4.
        $axWorks = \App\Models\Artwork::published()->with(['provider', 'category'])->orderByDesc('is_featured')->latest()->limit(12)->get();
        $axPages = $axWorks->chunk(4)->values();
        // Catégories d'œuvres actives (filtre ?categorie= de la galerie).
        $axCats = \App\Models\ArtworkCategory::query()->where('is_active', 1)->orderBy('sort_order')->orderBy('id')->limit(6)->get();
        // Compteurs réels.
        $axArtists = \App\Models\Artwork::published()->distinct()->count('provider_id');
        $axCount = \App\Models\Artwork::published()->count();
        $axCatCount = \App\Models\ArtworkCategory::query()->where('is_active', 1)->count();
    @endphp

    <div class="artx relative" id="artx">

        {{-- Bandeau --}}
        @include('partials.home.section-banner', [
            'uid' => 'artx',
            'bannerKey' => 'art',
            'photo' => \App\Models\HomeSectionBanner::urlFor('art'),
            'photoPos' => '60% 25%',
            'badgeIcon' => $axIco['peintures'],
            'badge' => __('Galerie d\'artistes'),
            'titleA' => __('Art &'),
            'titleB' => __('Créations'),
            'lead1' => __('Peintures, sculptures, mode, artisanat, design…'),
            'lead2' => __('Découvrez les talents ivoiriens et leurs créations uniques.'),
            'stats' => array_merge(
                [['icon' => $axIco['layers'], 'value' => $axCount, 'label' => $axCount > 1 ? __('Créations en ligne') : __('Création en ligne'), 'url' => route('art.index')]],
                $axCats->take(4)->map(fn ($cat) => [
                    'icon' => $axIco[$cat->slug] ?? $axIco['peintures'],
                    'label' => app()->getLocale() === 'en' && $cat->name_en ? $cat->name_en : $cat->name_fr,
                    'url' => route('art.index', ['categorie' => $cat->id]),
                ])->all()
            ),
            'btnLabel' => __('Explorer la galerie'),
            'btnUrl' => route('art.index'),
            'arrow' => $axIco['arrow'],
        ])

        {{-- Catégories --}}
        <nav class="artx-cats" aria-label="{{ __('Catégories d\'œuvres') }}">
            <a href="{{ route('art.index') }}" class="artx-cat is-active" aria-current="true"><span class="artx-cat__ico">{!! $axIco['all'] !!}</span><span class="artx-cat__txt">{{ __('Toutes') }} <br>{{ __('les créations') }}</span></a>
            @foreach($axCats as $cat)
                <a href="{{ route('art.index', ['categorie' => $cat->id]) }}" class="artx-cat"><span class="artx-cat__ico">{!! $axIco[$cat->slug] ?? $axIco['peintures'] !!}</span><span class="artx-cat__txt">{{ app()->getLocale() === 'en' && $cat->name_en ? $cat->name_en : $cat->name_fr }}</span></a>
            @endforeach
        </nav>

        {{-- Œuvres --}}
        <div class="artx-car">
            @if($axPages->count() > 1)
                <button type="button" class="artx-arrow is-prev" data-artx-step="-1" aria-label="{{ __('Précédent') }}">{!! $axIco['prev'] !!}</button>
            @endif
            <div class="artx-pages">
                @forelse($axPages as $pi => $page)
                    <div class="artx-grid" data-artx-page="{{ $pi }}" @if($pi > 0) hidden @endif>
                        @foreach($page as $art)
                            @php
                                $axSold = $art->status === \App\Models\Artwork::STATUS_SOLD;
                                $axCat = $art->category ? (app()->getLocale() === 'en' && $art->category->name_en ? $art->category->name_en : $art->category->name_fr) : null;
                            @endphp
                            <article class="artx-card {{ $axSold ? 'is-sold' : '' }}">
                                <div class="artx-card__media">
                                    @if(!empty($art->images[0]))
                                        <img src="{{ $art->images[0] }}" alt="{{ $art->title }}" loading="lazy" decoding="async">
                                    @else
                                        <span class="artx-card__ph" aria-hidden="true">{!! $axIco['peintures'] !!}</span>
                                    @endif
                                    @if($axCat)<span class="artx-card__cat">{{ $axCat }}</span>@endif
                                    @if($axSold)<span class="artx-card__sold">{{ __('Vendue') }}</span>@endif
                                </div>
                                <div class="artx-card__body">
                                    <h3 class="artx-card__title"><a href="{{ route('art.show', $art->slug) }}" class="artx-card__link">{{ $art->title }}</a></h3>
                                    <p class="artx-card__artist">{!! $axIco['user'] !!}@if($art->provider)<a href="{{ route('providers.show', $art->provider->slug) }}">{{ $art->provider->name }}</a>@else{{ __('Artiste indépendant') }}@endif</p>
                                    @unless($axSold)<p class="artx-card__cert">{!! $axIco['check'] !!}{{ __('Certificat d\'authenticité') }}</p>@endunless
                                    <div class="artx-card__foot">
                                        <span class="artx-card__price">{{ number_format((int) $art->price_xof, 0, ',', ' ') }} <small>{{ __('FCFA') }}</small></span>
                                        <span class="artx-card__btn" aria-hidden="true">{{ $axSold ? __('Voir l\'œuvre') : __('Acquérir') }}{!! $axSold ? $axIco['arrow'] : $axIco['cart'] !!}</span>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                        {{-- Moins de 4 œuvres : on complète par la commande sur mesure et la galerie complète. --}}
                        @if($loop->last && $page->count() < 4)
                            @if($page->count() < 3)
                                <a href="{{ route('art.index') }}" class="artx-more-card is-green">
                                    <span class="artx-more-card__ico">{!! $axIco['pen'] !!}</span>
                                    <span class="artx-more-card__h">{{ __('Commandez une œuvre sur mesure') }}</span>
                                    <span class="artx-more-card__p">{{ __('Décrivez votre projet à un artiste ivoirien : sujet, format, technique. Il vous répond avec un devis, payable en ligne.') }}</span>
                                    <span class="artx-more-card__btn">{{ __('Trouver un artiste') }}{!! $axIco['arrow'] !!}</span>
                                </a>
                            @endif
                            <a href="{{ route('art.index') }}" class="artx-more-card">
                                <span class="artx-more-card__ico">{!! $axIco['all'] !!}</span>
                                <span class="artx-more-card__h">{{ __('Toute la galerie') }}</span>
                                <span class="artx-more-card__p">{{ __('Peintures, sculptures et créations d\'artistes ivoiriens, à découvrir et à acquérir.') }}</span>
                                <span class="artx-more-card__btn">{{ __('Voir toutes les créations') }}{!! $axIco['arrow'] !!}</span>
                            </a>
                        @endif
                    </div>
                @empty
                    <p class="artx-empty">{{ __('Aucune œuvre disponible pour le moment.') }}</p>
                @endforelse
            </div>
            @if($axPages->count() > 1)
                <button type="button" class="artx-arrow is-next" data-artx-step="1" aria-label="{{ __('Suivant') }}">{!! $axIco['next'] !!}</button>
            @endif
        </div>
        @if($axPages->count() > 1)
            <div class="artx-dots" role="group" aria-label="{{ __('Pages des œuvres') }}">
                @foreach($axPages as $pi => $page)
                    <button type="button" class="artx-dot {{ $pi === 0 ? 'is-on' : '' }}" data-artx-dot="{{ $pi }}" aria-label="{{ __('Page :n', ['n' => $pi + 1]) }}" @if($pi === 0) aria-current="true" @endif></button>
                @endforeach
            </div>
        @endif

        {{-- Pied : compteurs et lien --}}
        <div class="artx-foot">
            <ul class="artx-stats">
                <li><span class="artx-stats__ico">{!! $axIco['people'] !!}</span><span><b>{{ $axArtists }}</b>{{ $axArtists > 1 ? __('Artistes référencés') : __('Artiste référencé') }}</span></li>
                <li><span class="artx-stats__ico">{!! $axIco['layers'] !!}</span><span><b>{{ $axCount }}</b>{{ $axCount > 1 ? __('Créations en ligne') : __('Création en ligne') }}</span></li>
                <li><span class="artx-stats__ico">{!! $axIco['medal'] !!}</span><span><b>{{ $axCatCount }}</b>{{ __('Catégories d\'œuvres') }}</span></li>
            </ul>
            <a href="{{ route('art.index') }}" class="artx-all">{{ __('Voir toute la galerie') }}{!! $axIco['arrow'] !!}</a>
        </div>
    </div>
    <script>
    (function () {
        var root = document.getElementById('artx'); if (!root) return;
        var pages = root.querySelectorAll('[data-artx-page]'), dots = root.querySelectorAll('[data-artx-dot]'), cur = 0;
        function go(n) {
            if (!pages.length) return;
            cur = (n + pages.length) % pages.length;
            pages.forEach(function (p, i) { p.hidden = i !== cur; });
            dots.forEach(function (d, i) { d.classList.toggle('is-on', i === cur); if (i === cur) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
        }
        dots.forEach(function (d, i) { d.addEventListener('click', function () { go(i); }); });
        root.querySelectorAll('[data-artx-step]').forEach(function (b) { b.addEventListener('click', function () { go(cur + parseInt(b.getAttribute('data-artx-step'), 10)); }); });
    })();
    </script>
</section>

{{-- ══════════════════════════════════════════════════════════
     SECTION : PARTENAIRES
══════════════════════════════════════════════════════════ --}}
<section id="partenaires" class="ptx-section relative overflow-clip" aria-labelledby="ptx-title">
    @php
        $ptxIco = [
            'hands' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M11 17l2 2a1.4 1.4 0 0 0 2-2"/><path d="M14 14l2.5 2.5a1.4 1.4 0 0 0 2-2l-3.9-3.9a3 3 0 0 0-4.2 0l-.9.9a1.4 1.4 0 0 1-2-2l2.8-2.8a5.1 5.1 0 0 1 6.1-.8l.5.3a3 3 0 0 0 2.1.3L21 6"/><path d="M21 3v8h-2"/><path d="M3 3h2l7 7"/><path d="M3 4v7h2l4 4a1.4 1.4 0 0 0 2-2"/></svg>',
            'medal' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M7.5 2h3l1.5 3 1.5-3h3l-2.7 5.4A7 7 0 1 1 7.6 7.4L7.5 7.3z" opacity=".55"/><circle cx="12" cy="14" r="6"/><path d="M9.3 14.1l1.8 1.8 3.6-3.6" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'people' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><circle cx="12" cy="7.5" r="3.2"/><circle cx="5.2" cy="9" r="2.4"/><circle cx="18.8" cy="9" r="2.4"/><path d="M6.5 19.5a5.5 5.5 0 0 1 11 0z"/><path d="M1 18.5a4.2 4.2 0 0 1 5.6-4 7 7 0 0 0-1.5 4z"/><path d="M23 18.5a4.2 4.2 0 0 0-5.6-4 7 7 0 0 1 1.5 4z"/></svg>',
            'chart' => '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><rect x="3" y="14" width="3.5" height="7" rx="1"/><rect x="8.5" y="11" width="3.5" height="10" rx="1"/><rect x="14" y="8" width="3.5" height="13" rx="1"/><path d="M3 10.5l6-5 4 3 6.5-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/><path d="M15.5 2.5h4.5V7" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>',
            'link' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M14 4h6v6"/><path d="M20 4l-9 9"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/></svg>',
        ];
        $ptxList = ($homePartners ?? collect())->values();
        $ptxInitials = fn ($name) => collect(preg_split('/[\s\-’\']+/u', $name))
            ->reject(fn ($w) => mb_strlen($w) < 3 || in_array(mb_strtolower($w), ['des', 'les', 'aux', 'pour', 'and', 'the'], true))
            ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join('') ?: mb_strtoupper(mb_substr($name, 0, 2));
    @endphp
    <img class="ptx-deco ptx-deco--kente" src="{{ asset('images/partenaires/deco-kente.jpg') }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
    <img class="ptx-deco ptx-deco--wave" src="{{ asset('images/partenaires/deco-gauche.jpg') }}" alt="" aria-hidden="true" loading="lazy" decoding="async">
    <img class="ptx-deco ptx-deco--savane" src="{{ asset('images/partenaires/deco-savane.jpg') }}" alt="" aria-hidden="true" loading="lazy" decoding="async">

    <div class="ptx relative">
        <header class="ptx-hero">
            <div class="ptx-hero__txt">
                <img class="ptx-map" src="{{ asset('images/brand/filigrane-ci.webp') }}" alt="" aria-hidden="true" width="640" height="614" loading="lazy" decoding="async">
                <div class="ptx-brandrow">
                    <img src="{{ asset('images/brand/logo-horizontal-compact.png') }}" alt="{{ $siteBrand['site_name'] }}" class="ptx-brandrow__logo" loading="lazy" decoding="async">
                    <span class="ptx-brandrow__sep" aria-hidden="true"></span>
                    <p class="ptx-brandrow__tag">{!! $ptxIco['hands'] !!}{{ __('Nos partenaires') }}</p>
                </div>
                <h2 class="ptx-h" id="ptx-title">{{ __('Nos partenaires') }}</h2>
                <p class="ptx-lead">{{ __('Institutions, entreprises, acteurs culturels et touristiques, ils soutiennent la valorisation de la culture, du patrimoine et du') }} <strong>{{ __('tourisme ivoiriens.') }}</strong></p>
                <ul class="ptx-perks">
                    <li><span class="ptx-perks__ico">{!! $ptxIco['medal'] !!}</span><span>{{ __('Un réseau engagé') }} <br>{{ __('pour la culture') }}</span></li>
                    <li><span class="ptx-perks__ico">{!! $ptxIco['people'] !!}</span><span>{{ __('Des collaborations') }} <br>{{ __('durables') }}</span></li>
                    <li><span class="ptx-perks__ico">{!! $ptxIco['chart'] !!}</span><span>{{ __('Un impact positif') }} <br>{{ __('sur le tourisme') }}</span></li>
                </ul>
            </div>
            <div class="ptx-hero__photo" aria-hidden="true">
                <img src="{{ asset('images/partenaires/collage.jpg') }}" alt="" loading="lazy" decoding="async">
            </div>
        </header>

        <div class="ptx-band"><p class="ptx-band__pill">{{ __('Ils nous font confiance') }}</p></div>

        @if($ptxList->isNotEmpty())
            {{-- Partenaires publiés dans l'administration (logo, sinon initiales) ; lien vers leur site s'il est renseigné. --}}
            <ul class="ptx-grid" role="list">
                @foreach($ptxList as $partner)
                    @php $ptxTag = $partner->website_url ? 'a' : 'div'; @endphp
                    <li>
                        <{{ $ptxTag }} class="ptx-card" @if($partner->website_url) href="{{ $partner->website_url }}" target="_blank" rel="noopener noreferrer" @endif>
                            @if($partner->logo_url)
                                <span class="ptx-card__logo"><img src="{{ $partner->logo_url }}" alt="" loading="lazy" decoding="async"></span>
                            @else
                                <span class="ptx-card__mono" aria-hidden="true">{{ $ptxInitials($partner->name) }}</span>
                            @endif
                            <span class="ptx-card__name">{{ $partner->name }}</span>
                            @if($partner->website_url)<span class="ptx-card__go">{!! $ptxIco['link'] !!}<span class="sr-only">{{ __('(ouvre le site dans un nouvel onglet)') }}</span></span>@endif
                        </{{ $ptxTag }}>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="ptx-empty">{{ __('Les logos de nos partenaires seront affichés ici dès leur publication dans l’administration.') }}</p>
        @endif
    </div>
</section>

@include('partials.homepage-footer')

{{-- ══════════════════════════════════════════════════════════
     SCRIPTS
══════════════════════════════════════════════════════════ --}}
<script>
    // Reveal on scroll
    const reveals = document.querySelectorAll('.reveal');
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                setTimeout(() => entry.target.classList.add('visible'), i * 80);
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });
    reveals.forEach(el => observer.observe(el));

    // Close mobile menu on nav click
    document.querySelectorAll('#mobile-menu a').forEach(a => {
        a.addEventListener('click', () => {
            document.getElementById('mobile-menu').classList.remove('open');
        });
    });

    // Categories strip: scroll arrows + molette horizontale (la liste dépasse la largeur visible)
    document.querySelectorAll('.categories-nav').forEach((nav) => {
        const strip = nav.querySelector('.categories-strip');
        const prev = nav.querySelector('.categories-nav-arrow--left');
        const next = nav.querySelector('.categories-nav-arrow--right');
        if (!strip || !prev || !next) return;

        const updateArrows = () => {
            const max = strip.scrollWidth - strip.clientWidth;
            prev.hidden = strip.scrollLeft <= 4;
            next.hidden = max <= 4 || strip.scrollLeft >= max - 4;
            // Fondus de bord (accueil) : seulement du côté où il reste des rubriques à faire défiler.
            strip.classList.toggle('is-start', prev.hidden);
            strip.classList.toggle('is-end', next.hidden);
        };
        const scrollByStep = (dir) => {
            strip.scrollBy({ left: dir * Math.round(strip.clientWidth * 0.7), behavior: 'smooth' });
        };

        prev.addEventListener('click', () => scrollByStep(-1));
        next.addEventListener('click', () => scrollByStep(1));
        strip.addEventListener('scroll', updateArrows, { passive: true });
        strip.addEventListener('wheel', (e) => {
            if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                strip.scrollLeft += e.deltaY;
                e.preventDefault();
            }
        }, { passive: false });
        window.addEventListener('resize', updateArrows);
        updateArrows();
    });

    // Hero background carousel (images + vidéos)
    (function () {
        const layers = document.querySelectorAll('[data-hero-bg-layer]');
        if (!layers.length) return;

        // ── Source responsive selon la largeur d'écran ────────────────────
        function resolveVideoSrc(video) {
            const w = window.innerWidth;
            if (w >= 1024) return video.dataset.srcDesktop || '';
            if (w >= 640)  return video.dataset.srcTablet  || video.dataset.srcDesktop || '';
            return              video.dataset.srcMobile    || video.dataset.srcTablet  || video.dataset.srcDesktop || '';
        }

        // ── Initialise/corrige la src de chaque vidéo ─────────────────────
        document.querySelectorAll('[data-hero-video]').forEach(function (video) {
            const src = resolveVideoSrc(video);
            if (src && video.getAttribute('src') !== src) {
                video.src = src;
                video.load();
            }
        });

        // ── Play robuste : retry sur canplay si la vidéo n'est pas prête ──
        function tryPlay(video) {
            if (!video.src) return;
            var p = video.play();
            if (p !== undefined) {
                p.catch(function () {
                    video.addEventListener('canplay', function handler() {
                        video.removeEventListener('canplay', handler);
                        video.play().catch(function () {});
                    }, { once: true });
                });
            }
        }

        function getVideo(layer) {
            return layer.querySelector('[data-hero-video]');
        }

        // Slide unique : juste démarrer la vidéo (avec ended → retour au début)
        if (layers.length < 2) {
            var v = getVideo(layers[0]);
            if (v) {
                tryPlay(v);
                v.addEventListener('ended', function () { v.currentTime = 0; tryPlay(v); });
            }
            return;
        }

        const dots   = document.querySelectorAll('[data-hero-bg-dot]');
        const prevBtns = [
            document.getElementById('hero-bg-prev'),
            document.getElementById('hero-bg-prev-mobile'),
        ].filter(Boolean);
        const nextBtns = [
            document.getElementById('hero-bg-next'),
            document.getElementById('hero-bg-next-mobile'),
        ].filter(Boolean);

        let index = 0;
        let timer = null;

        // ── Démarre le timer fixe (pour les slides image) ─────────────────
        function start() { stop(); timer = setInterval(function () { next(); }, 7000); }
        function stop()  { if (timer) { clearInterval(timer); timer = null; } }

        // ── Adapte l'avancement au type du slide actif ────────────────────
        function scheduleAfterCurrent() {
            var layer = layers[index];
            var video = getVideo(layer);
            if (video) {
                // Slide vidéo : le timer est suspendu, c'est ended qui avance
                stop();
                video.addEventListener('ended', onVideoEnded);
            } else {
                // Slide image : timer fixe de 7 s
                start();
            }
        }

        function onVideoEnded() {
            this.removeEventListener('ended', onVideoEnded);
            next();
        }

        // ── Rendu d'un slide ──────────────────────────────────────────────
        function render() {
            layers.forEach(function (el, i) {
                const active = i === index;
                el.classList.toggle('opacity-100', active);
                el.classList.toggle('z-10',        active);
                el.classList.toggle('opacity-0',   !active);
                el.classList.toggle('z-0',         !active);

                const video = getVideo(el);
                if (video) {
                    // Nettoyer l'écouteur ended au cas où
                    video.removeEventListener('ended', onVideoEnded);
                    if (active) {
                        if (!video.src) {
                            const src = resolveVideoSrc(video);
                            if (src) { video.src = src; video.load(); }
                        }
                        video.currentTime = 0;
                        tryPlay(video);
                    } else {
                        video.pause();
                        video.currentTime = 0;
                    }
                }
            });

            dots.forEach(function (dot, i) {
                const active = i === index;
                dot.classList.toggle('w-6',               active);
                dot.classList.toggle('bg-gold-400',       active);
                dot.classList.toggle('w-2',               !active);
                dot.classList.toggle('bg-white/35',       !active);
                dot.classList.toggle('hover:bg-white/60', !active);
                dot.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            scheduleAfterCurrent();
        }

        function next() { index = (index + 1) % layers.length; render(); }
        function prev() { index = (index - 1 + layers.length) % layers.length; render(); }

        render();

        const root = document.getElementById('hero-bg-carousel');
        if (root) {
            // Survol : pause sur image, pause vidéo sur vidéo
            root.addEventListener('mouseenter', function () {
                stop();
                var v = getVideo(layers[index]);
                if (v) { v.removeEventListener('ended', onVideoEnded); v.pause(); }
            });
            root.addEventListener('mouseleave', function () {
                var v = getVideo(layers[index]);
                if (v) { tryPlay(v); v.addEventListener('ended', onVideoEnded); }
                else   { start(); }
            });
        }

        prevBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var v = getVideo(layers[index]);
                if (v) v.removeEventListener('ended', onVideoEnded);
                prev();
            });
        });
        nextBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var v = getVideo(layers[index]);
                if (v) v.removeEventListener('ended', onVideoEnded);
                next();
            });
        });
        dots.forEach(function (dot, i) {
            dot.addEventListener('click', function () {
                var v = getVideo(layers[index]);
                if (v) v.removeEventListener('ended', onVideoEnded);
                index = i; render();
            });
        });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stop();
                document.querySelectorAll('[data-hero-video]').forEach(function (v) {
                    v.removeEventListener('ended', onVideoEnded);
                    v.pause();
                });
            } else {
                var activeVideo = getVideo(layers[index]);
                if (activeVideo) {
                    tryPlay(activeVideo);
                    activeVideo.addEventListener('ended', onVideoEnded);
                } else {
                    start();
                }
            }
        });
    })();

    // Dropdown "Mon espace" : géré par partials/public-top-nav.blade.php (inclus plus haut sur cette page).
</script>

{{-- Bandeaux des sections (Annuaire, Régions, Cultures, Événements, Art) : modèle « carte flottante ».
     Photo dans un cadre arrondi, texte dans une carte blanche posée sur le bas de la photo.
     Placé en fin de page et préfixé par « section » pour passer devant les styles propres à chaque section. --}}
<style>
    section#annuaire .anx-hero, section#regions-touristiques .rgx-hero, section#cultures-ivoiriennes .clx-hero, section#evenements .evx-hero, section#art-creations .artx-hero {
        position: relative; display: block; min-height: 0; padding: 24px 0 0; margin-bottom: 28px; }
    section#evenements .evx-cats, section#art-creations .artx-cats { margin-top: 0; }
    section#annuaire .anx-hero__photo, section#regions-touristiques .rgx-hero__photo, section#cultures-ivoiriennes .clx-hero__photo, section#evenements .evx-hero__photo, section#art-creations .artx-hero__photo {
        position: absolute; z-index: 0; top: 24px; left: 0; right: 0; bottom: auto; width: auto; height: 340px; border-radius: 28px; opacity: 1;
        -webkit-mask-image: none; mask-image: none; box-shadow: 0 24px 50px -30px rgba(40,25,5,.5); }
    section#cultures-ivoiriennes .clx-hero::before, section#cultures-ivoiriennes .clx-hero__kente { display: none; }
    section#annuaire .anx-hero__txt, section#regions-touristiques .rgx-hero__txt, section#cultures-ivoiriennes .clx-hero__txt, section#evenements .evx-hero__txt, section#art-creations .artx-hero__txt {
        position: relative; z-index: 2; box-sizing: border-box; width: min(620px, 100%); max-width: none; margin: 180px 0 0 48px; padding: 30px 34px 32px;
        border-radius: 24px; background: #fff; box-shadow: 0 24px 50px -24px rgba(40,25,5,.45); }
    section#annuaire .anx-h, section#regions-touristiques .rgx-h, section#cultures-ivoiriennes .clx-h, section#evenements .evx-h, section#art-creations .artx-h {
        margin-top: 12px; font-size: clamp(30px, 1.6vw + 18px, 46px); line-height: 1.08; white-space: normal; }
    section#annuaire .anx-lead2, section#regions-touristiques .rgx-lead, section#cultures-ivoiriennes .clx-lead, section#evenements .evx-lead, section#art-creations .artx-lead {
        margin-top: 14px; font-size: 16.5px; line-height: 1.55; }
    /* Cultures : texte blanc prévu pour le bandeau vert, repassé en foncé sur la carte. */
    section#cultures-ivoiriennes .clx-h span { display: inline; color: #111111 !important; }
    section#cultures-ivoiriennes .clx-lead { color: #111111 !important; text-shadow: none; }
    section#cultures-ivoiriennes .clx-tiles { margin-top: 0; }

    /* Cultures : bandeau sur maquette (photo pleine, bas crème ondulé, carte centrale, rangée de repères).
       Mesures en cqw (largeur du bandeau) relevées sur la maquette de 1774 × 887 px. */
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb { position: relative; container-type: inline-size; aspect-ratio: 1774 / 540; margin: 24px calc(50% - min(50vw - 24px, 820px)) 36px; border-radius: 28px; overflow: hidden; background: #FFFFFF; box-shadow: 0 18px 40px -28px rgba(17,17,17,.35); font-family: 'Montserrat', sans-serif; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-photo { position: absolute; inset: 0 0 21% 0; background-size: cover; background-position: 15% 0; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-deco { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-card { position: absolute; left: 5.1%; bottom: 20.5%; width: 68%; min-height: 33.3%; box-sizing: border-box; padding: 2.9cqw 11cqw 1cqw 9cqw; display: flex; flex-direction: column; align-items: center; text-align: center;
        border-radius: 2.2cqw 6.5cqw 4.5cqw 2.2cqw; background: rgba(255,255,255,.96); box-shadow: 0 1.4cqw 3cqw -1.6cqw rgba(60,35,10,.45); }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-badge { position: absolute; top: 0; left: 49%; transform: translate(-50%, -50%); display: inline-flex; align-items: center; gap: .7cqw; margin: 0; padding: .75cqw 1.4cqw .75cqw 1.1cqw; border-radius: 999px;
        background: #FCE6CF; color: #0B5B36 !important; font-size: 1.36cqw; font-weight: 800; letter-spacing: .01em; text-transform: uppercase; white-space: nowrap; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-badge svg { width: 1.7cqw; height: 1.7cqw; color: #EB6E00; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-h { margin: 0; font-size: var(--hsb-title, 4.2cqw); font-weight: 800; line-height: 1.05; letter-spacing: -.015em; max-width: 50cqw; text-wrap: balance; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-h span { color: #111111 !important; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-h em { font-style: normal; color: #111111 !important; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-lead { margin: 1.3cqw 0 0; font-size: 1.3cqw; font-weight: 500; line-height: 1.5; color: #1E1E1E !important; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-map { position: absolute; right: .8cqw; bottom: 1.3cqw; width: 12.2cqw; height: auto; pointer-events: none; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stats { position: absolute; left: 5.9%; right: 4.2%; top: 83.4%; display: flex; align-items: center; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat { flex: none; display: flex; align-items: center; gap: .9cqw; padding: 0 1.15cqw; text-decoration: none; color: #1E1E1E !important; font-size: 1.24cqw; font-weight: 500; line-height: 1.3; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat:first-child { padding-left: 0; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat + .hsb-stat { border-left: 1px solid rgba(235,110,0,.55); }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat svg { flex: none; width: 3.4cqw; height: 3.4cqw; color: #EB6E00; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-deco--front { z-index: 2; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat span { display: flex; flex-direction: column; max-width: 9cqw; text-wrap: balance; hyphens: manual; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat b { font-size: 1.6cqw; font-weight: 800; line-height: 1.1; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat:hover span { color: #EB6E00; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-btn { margin-left: auto; display: inline-flex; align-items: center; gap: .8cqw; height: 3.75cqw; padding: 0 1.9cqw; border-radius: 999px; background: linear-gradient(180deg, #F7861F, #E86400);
        color: #fff !important; font-size: 1.3cqw; font-weight: 700; text-decoration: none; white-space: nowrap; box-shadow: 0 .8cqw 1.6cqw -.8cqw rgba(232,100,0,.7); }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-btn svg { width: 1.5cqw; height: 1.5cqw; fill: none; stroke: currentColor; stroke-width: 2.4; }
    :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-btn:hover { filter: brightness(1.06); }
    /* Tablette étroite et mobile : la maquette ne tient plus en une image, on empile photo, carte et repères. */
    @media (max-width: 1023px) {
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb { aspect-ratio: auto; container-type: normal; margin-left: 0; margin-right: 0; border-radius: 22px; padding-bottom: 20px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-photo { position: relative; inset: auto; height: 260px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-deco { display: none; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-card { position: relative; left: auto; top: auto; bottom: auto; width: auto; height: auto; margin: -56px 14px 0; padding: 34px 20px 22px; border-radius: 20px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-badge { gap: 7px; padding: 7px 14px 7px 11px; font-size: 12.5px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-badge svg { width: 17px; height: 17px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-h { font-size: clamp(28px, 7vw, 40px); white-space: normal; max-width: none; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-lead { margin-top: 14px; font-size: 15px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-map { display: none; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stats { position: static; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px 10px; margin: 18px 14px 0; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat, :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat:first-child { padding: 0; gap: 10px; font-size: 14px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat + .hsb-stat { border-left: 0; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat svg { width: 32px; height: 32px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat span { max-width: none; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stat b { font-size: 17px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-btn { grid-column: 1 / -1; justify-content: center; margin: 6px 0 0; height: 50px; padding: 0 22px; gap: 8px; font-size: 15.5px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-btn svg { width: 18px; height: 18px; }
    }
    @media (min-width: 640px) and (max-width: 1023px) {
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-stats { grid-template-columns: repeat(3, minmax(0, 1fr)); margin-left: 24px; margin-right: 24px; }
        :is(#annuaire,#regions-touristiques,#cultures-ivoiriennes,#evenements,#art-creations) .hsb-photo { height: 320px; }
    }
    /* Régions : les chiffres clés restent dans la carte, en pastilles claires. */
    section#regions-touristiques .rgx-stats { gap: 10px; margin-top: 16px; }
    section#regions-touristiques .rgx-stats li { min-height: 52px; padding: 6px 16px 6px 12px; background: #FBF7F1; box-shadow: none; }

    @media (max-width: 1023px) {
        section#annuaire .anx-hero__photo, section#regions-touristiques .rgx-hero__photo, section#cultures-ivoiriennes .clx-hero__photo, section#evenements .evx-hero__photo, section#art-creations .artx-hero__photo { height: 280px; }
        section#annuaire .anx-hero__txt, section#regions-touristiques .rgx-hero__txt, section#cultures-ivoiriennes .clx-hero__txt, section#evenements .evx-hero__txt, section#art-creations .artx-hero__txt { margin: 150px 0 0 24px; }
    }
    @media (max-width: 639px) {
        section#annuaire .anx-hero, section#regions-touristiques .rgx-hero, section#cultures-ivoiriennes .clx-hero, section#evenements .evx-hero, section#art-creations .artx-hero { padding-top: 16px; }
        section#annuaire .anx-hero__photo, section#regions-touristiques .rgx-hero__photo, section#cultures-ivoiriennes .clx-hero__photo, section#evenements .evx-hero__photo, section#art-creations .artx-hero__photo { top: 16px; height: 200px; border-radius: 20px; }
        section#annuaire .anx-hero__txt, section#regions-touristiques .rgx-hero__txt, section#cultures-ivoiriennes .clx-hero__txt, section#evenements .evx-hero__txt, section#art-creations .artx-hero__txt { width: auto; margin: 140px 10px 0; padding: 20px 20px 22px; border-radius: 20px; }
        section#annuaire .anx-hero, section#regions-touristiques .rgx-hero, section#cultures-ivoiriennes .clx-hero, section#evenements .evx-hero, section#art-creations .artx-hero { margin-bottom: 20px; }
    }
</style>
    <style>
        /* Accueil sur fond blanc : le bandeau « Autour de moi » suit la page. */
        .nb-top__bg { background: #FFFFFF !important; }
        .nb-top__bg::after { background: linear-gradient(180deg, rgba(255,255,255,0) 52%, #FFFFFF 100%) !important; }
    </style>

@include('partials.image-protection')
</body>
</html>
