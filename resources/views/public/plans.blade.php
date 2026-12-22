<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if(!empty($siteBrand['favicon_url']))
        <link rel="icon" href="{{ $siteBrand['favicon_url'] }}" type="image/png">
    @endif
    <title>{{ __('Nos offres') }} — {{ $siteBrand['site_name'] }}</title>
    <meta name="description" content="Choisissez le plan qui correspond à votre activité et boostez votre visibilité sur {{ $siteBrand['site_name'] }}.">
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>
        body { font-family: 'Montserrat', sans-serif; background: #E6F0EA; color: #111111; }
        /* Page Abonnements : parcours en 2 étapes (secteur puis forfait), charte du site et couleurs du logo.
           Aplats, ombre au survol seulement. Classes conservées pour le script : .category-card / .cat-panel /
           .price-monthly / .price-yearly / #btn-monthly / #btn-yearly / .toggle-btn.active. */
        .lc { --c: 235,110,0; }
        .lc.c2 { --c: 0,107,63; } .lc.c3 { --c: 0,107,63; } .lc.c4 { --c: 235,110,0; } .lc.c5 { --c: 0,107,63; } .lc.c6 { --c: 235,110,0; } .lc.c7 { --c: 184,86,0; }
        .ab-wrap { max-width: 1120px; margin: 0 auto; padding: 0 20px; }
        .ab-flash { padding: 10px 16px; text-align: center; font-size: 14px; }
        .ab-flash.is-info { background: #E6F0EA; color: #006B3F; }
        .ab-flash.is-error { background: #fdecea; color: #b42318; }

        /* Héros */
        .ab-hero { position: relative; overflow: hidden; background: #C3DACD; border-bottom: 1px solid #C3DACD; }
        .ab-hero .ivm-g { opacity: .16 !important; }
        .ab-hero__in { position: relative; z-index: 1; max-width: 860px; margin: 0 auto; padding: 44px 20px 56px; text-align: center; }
        .ab-hero__card { padding: 30px 32px; border-radius: 30px; background: #E6F0EA; border: 1px solid #C3DACD; }
        .ab-kicker { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #B85600; }
        .ab-kicker .ico { font-size: 15px; }
        .ab-title { margin: 16px 0 0; font-family: 'Montserrat', serif; font-size: clamp(34px, 2.6vw + 18px, 56px); font-weight: 700; line-height: 1.05; letter-spacing: -.015em; color: #111111; }
        .ab-title em { font-style: italic; color: #EB6E00; }
        .ab-lead { margin: 14px auto 0; max-width: 620px; font-size: 16.5px; line-height: 1.65; color: #111111; }
        .ab-trust { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px 20px; margin: 18px 0 0; padding: 0; list-style: none; font-size: 13.5px; color: #111111; }
        .ab-trust li { display: inline-flex; align-items: center; gap: 7px; }
        .ab-trust .ico { color: #006B3F; font-size: 17px; }

        /* Bascule mensuel / annuel */
        .ab-billing { display: inline-flex; align-items: center; gap: 4px; margin-top: 22px; padding: 5px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; }
        .toggle-btn { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 20px; border: 0; border-radius: 999px; background: transparent; color: #333333; font-size: 14px; font-weight: 700; cursor: pointer; transition: background .15s ease, color .15s ease; }
        .toggle-btn.active { background: #006B3F; color: #fff !important; }
        .toggle-btn em { font-style: normal; padding: 3px 8px; border-radius: 999px; background: #E6F0EA; color: #EB6E00; font-size: 11px; font-weight: 800; }
        .toggle-btn.active em { background: #FFFFFF; color: #006B3F; }
        .toggle-btn:focus-visible, .category-card:focus-visible, .pl-cta:focus-visible, .ab-faq summary:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        /* Étapes */
        .ab-step { display: flex; align-items: center; gap: 12px; margin: 0 0 18px; }
        .ab-step b { flex: none; width: 36px; height: 36px; border-radius: 999px; background: #006B3F; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 15px; }
        .ab-step h2 { margin: 0; font-family: 'Montserrat', serif; font-size: clamp(22px, 1vw + 18px, 30px); color: #111111; }
        .ab-step span { margin-left: auto; font-size: 13.5px; color: #557466; }

        /* Secteurs */
        .ab-cats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; }
        .category-card { position: relative; display: flex; align-items: center; gap: 12px; padding: 14px; border-radius: 20px; background: #fff; border: 1.5px solid #C3DACD; text-align: left; cursor: pointer; transition: border-color .15s ease, background .15s ease, box-shadow .2s ease; }
        .category-card:hover { border-color: rgba(var(--c), .5); box-shadow: 0 16px 30px -26px rgba(14,59,42,.5); }
        .category-card .ab-cat__ic { flex: none; width: 46px; height: 46px; border-radius: 15px; background: rgba(var(--c), .12); color: rgb(var(--c)); display: flex; align-items: center; justify-content: center; font-size: 19px; transition: background .15s ease, color .15s ease; }
        .category-card b { display: block; font-size: 14.5px; line-height: 1.3; color: #111111; }
        .category-card small { display: block; margin-top: 2px; font-size: 12.5px; color: #557466; }
        .category-card .ab-check { position: absolute; top: 10px; right: 10px; width: 22px; height: 22px; border-radius: 999px; background: rgb(var(--c)); color: #fff; font-size: 12px; font-weight: 800; display: none; align-items: center; justify-content: center; }
        .category-card.is-selected { border-color: rgb(var(--c)); background: rgba(var(--c), .06); }
        .category-card.is-selected .ab-cat__ic { background: rgb(var(--c)); color: #fff; }
        .category-card.is-selected .ab-check { display: flex; }

        /* Forfaits */
        .ab-plans { position: relative; padding: 46px 0 20px; }
        .plans-bg { background-size: cover; background-position: center; background-repeat: no-repeat; }
        .plans-bg[style*="--plans-bg-image"] { background-image: var(--plans-bg-image, none); }
        .cat-panel { animation: cat-panel-in .3s ease; }
        @keyframes cat-panel-in { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
        .ab-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 18px; align-items: start; }
        .ab-empty { padding: 34px; border-radius: 24px; background: #fff; border: 1px dashed #8AA99B; text-align: center; color: #557466; }

        .pl-card { position: relative; display: flex; flex-direction: column; padding: 26px 24px 24px; border-radius: 28px; background: #fff; border: 1.5px solid #C3DACD; transition: border-color .15s ease, box-shadow .2s ease; }
        .pl-card:hover { border-color: rgba(var(--c), .45); box-shadow: 0 22px 40px -30px rgba(14,59,42,.55); }
        .pl-card.is-popular { border-color: #006B3F; border-width: 2px; padding-top: 44px; }
        .pl-card__ribbon { position: absolute; left: -2px; right: -2px; top: -2px; margin: 0; display: flex; align-items: center; justify-content: center; gap: 7px; height: 34px; border-radius: 28px 28px 0 0; background: #006B3F; color: #fff; font-size: 12.5px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
        .pl-card__ribbon .ico { color: #FFFFFF; }
        .pl-card__ic { display: flex; width: 50px; height: 50px; border-radius: 16px; background: rgba(var(--c), .12); color: rgb(var(--c)); align-items: center; justify-content: center; font-size: 22px; }
        .pl-card__head h3 { margin: 16px 0 0; font-family: 'Montserrat', serif; font-size: 24px; color: #111111; }
        .pl-card__head p { margin: 6px 0 0; font-size: 14px; line-height: 1.55; color: #333333; min-height: 44px; }
        .pl-card__price { margin-top: 18px; padding: 16px 18px; border-radius: 18px; background: rgba(var(--c), .07); }
        .pl-amount { margin: 0; display: flex; align-items: baseline; flex-wrap: wrap; gap: 6px; }
        .pl-amount b { font-family: 'Montserrat', serif; font-size: 38px; line-height: 1; color: #111111; }
        .pl-amount span { font-size: 13.5px; font-weight: 600; color: #557466; }
        .pl-note { margin: 6px 0 0; display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 12.5px; color: #557466; }
        .pl-save { font-style: normal; padding: 2px 8px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 11.5px; font-weight: 800; }
        .pl-cta { display: flex; align-items: center; justify-content: center; gap: 8px; height: 50px; margin-top: 18px; border-radius: 999px; background: #fff; border: 1.5px solid #EB6E00; color: #B85600; font-size: 15px; font-weight: 800; text-decoration: none; transition: background .15s ease, color .15s ease; }
        .pl-cta:hover { background: #E6F0EA; color: #B85600; }
        .pl-card.is-popular .pl-cta { background: #EB6E00; color: #fff; border-color: #EB6E00; }
        .pl-card.is-popular .pl-cta:hover { background: #B85600; }
        .pl-inc { margin: 18px 0 10px; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #557466; }
        .pl-feats { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 9px; }
        .pl-feats li { display: flex; align-items: flex-start; gap: 10px; font-size: 14px; line-height: 1.4; color: #111111; }
        .pl-feats li.is-no { color: #8AA99B; }
        .pl-tick { flex: none; width: 22px; height: 22px; border-radius: 999px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; background: #E6F0EA; color: #006B3F; }
        .pl-feats li.is-no .pl-tick { background: #E6F0EA; color: #8AA99B; }

        /* Garanties */
        .ab-guar { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; margin-top: 40px; }
        .ab-g { display: flex; align-items: center; gap: 14px; padding: 18px; border-radius: 22px; background: #fff; border: 1px solid #C3DACD; }
        .ab-g > span { flex: none; width: 46px; height: 46px; border-radius: 15px; background: rgba(var(--c), .12); color: rgb(var(--c)); display: flex; align-items: center; justify-content: center; font-size: 20px; }
        .ab-g b { display: block; font-size: 15px; color: #111111; }
        .ab-g small { display: block; margin-top: 2px; font-size: 13px; color: #557466; }

        /* FAQ */
        .ab-faq { margin-top: 56px; display: grid; grid-template-columns: minmax(0, .8fr) minmax(0, 1.2fr); gap: 28px; align-items: start; }
        .ab-faq h2 { margin: 6px 0 0; font-family: 'Montserrat', serif; font-size: clamp(24px, 1vw + 18px, 32px); color: #111111; }
        .ab-faq p.ab-sub { margin: 10px 0 0; font-size: 15px; line-height: 1.6; color: #333333; }
        .ab-label { margin: 0; font-size: 12px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #EB6E00; }
        .ab-faq details { border-radius: 18px; background: #fff; border: 1px solid #C3DACD; }
        .ab-faq details + details { margin-top: 10px; }
        .ab-faq summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 16px 18px; font-size: 15px; font-weight: 700; color: #111111; cursor: pointer; list-style: none; border-radius: 18px; }
        .ab-faq summary::-webkit-details-marker { display: none; }
        .ab-faq summary::after { content: '+'; flex: none; width: 28px; height: 28px; border-radius: 999px; background: #E6F0EA; color: #EB6E00; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 700; }
        .ab-faq details[open] summary::after { content: '–'; }
        .ab-faq details p { margin: 0; padding: 0 18px 16px; font-size: 14.5px; line-height: 1.65; color: #333333; }

        /* Appel final */
        .ab-cta { position: relative; overflow: hidden; margin: 56px 0 72px; padding: 36px 36px; border-radius: 30px; background: #006B3F; color: #fff; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 20px; align-items: center; }
        .ab-cta .ivm-g { opacity: .06 !important; }
        .ab-cta > :not(.ivm) { position: relative; z-index: 1; }
        .ab-cta h2 { margin: 0; font-family: 'Montserrat', serif; font-size: clamp(24px, 1.2vw + 18px, 34px); line-height: 1.15; }
        .ab-cta p { margin: 8px 0 0; font-size: 15px; color: #C3DACD; }
        .ab-cta__btns { display: flex; flex-wrap: wrap; gap: 10px; }
        .ab-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 50px; padding: 0 20px; border-radius: 999px; font-size: 14.5px; font-weight: 700; text-decoration: none; border: 0; cursor: pointer; white-space: nowrap; }
        .ab-btn .ico { font-size: 18px; }
        .ab-btn.is-white { background: #fff; color: #006B3F; }
        .ab-btn.is-white:hover { background: #E6F0EA; }
        .ab-btn.is-ghost { background: transparent; color: #fff; border: 1.5px solid rgba(255,255,255,.5); }
        .ab-btn.is-ghost:hover { border-color: #fff; }

        /* Plusieurs secteurs : forfait choisi par secteur + barre récapitulative (total calculé en direct) */
        .cat-panel + .cat-panel { margin-top: 42px; }
        .pl-cta { width: 100%; cursor: pointer; font-family: inherit; }
        .pl-cta .pl-cta__on { display: none; }
        .pl-card.is-picked { border-color: #006B3F; border-width: 2px; box-shadow: inset 0 0 0 1px #006B3F; }
        .pl-card.is-picked .pl-cta { background: #006B3F; border-color: #006B3F; color: #fff; }
        .pl-card.is-picked .pl-cta .pl-cta__off { display: none; }
        .pl-card.is-picked .pl-cta .pl-cta__on { display: inline; }
        .ab-owned { display: inline-block; margin-top: 4px; padding: 2px 8px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 11px; font-weight: 800; }
        .ab-sum { position: fixed; left: 50%; bottom: 16px; z-index: 60; width: min(1080px, calc(100% - 24px)); transform: translate(-50%, 140%); display: grid; grid-template-columns: minmax(0, 1fr) auto auto; align-items: center; gap: 18px; padding: 12px 12px 12px 20px; border-radius: 22px; background: #006B3F; color: #fff; box-shadow: 0 18px 40px -18px rgba(0,107,63,.6); transition: transform .3s ease; }
        .ab-sum.is-on { transform: translate(-50%, 0); }
        .ab-sum__items { display: flex; flex-wrap: wrap; gap: 6px; min-width: 0; }
        .ab-sum__item { display: inline-flex; align-items: center; gap: 6px; max-width: 100%; height: 30px; padding: 0 11px; border-radius: 999px; background: rgba(255,255,255,.12); font-size: 12.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .ab-sum__item.is-missing { background: rgba(255,255,255,.2); color: #FFFFFF; }
        .ab-sum__total { text-align: right; line-height: 1.15; }
        .ab-sum__total small { display: block; font-size: 11.5px; color: #C3DACD; }
        .ab-sum__total b { font-family: 'Montserrat', serif; font-size: 24px; }
        .ab-sum__total span { font-size: 12.5px; color: #C3DACD; }
        .ab-sum__go { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 50px; padding: 0 22px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 15px; font-weight: 800; text-decoration: none; white-space: nowrap; transition: background .15s ease; }
        .ab-sum__go:hover { background: #B85600; }
        .ab-sum__go[aria-disabled="true"] { background: #557466; pointer-events: none; }
        .ab-sum__go:focus-visible { outline: 3px solid #FFFFFF; outline-offset: 2px; }
        body.has-sum { padding-bottom: 110px; }

        @media (max-width: 1023px) {
            .ab-cats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .ab-grid { grid-template-columns: minmax(0, 1fr); max-width: 520px; margin: 0 auto; }
            .ab-faq, .ab-cta { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 640px) {
            .ab-wrap { padding: 0 16px; }
            /* Mobile : en-tête compact, bande de motifs visible autour de la carte */
            .ab-hero .ivm-g { opacity: .3 !important; }
            .ab-hero__in { padding: 30px 14px 30px; }
            .ab-hero__card { padding: 14px 14px 12px; border-radius: 18px; }
            .ab-kicker { font-size: 10.5px; padding: 5px 10px; }
            .ab-title { margin-top: 8px; font-size: clamp(22px, 6.4vw, 26px); line-height: 1.1; }
            .ab-lead { margin-top: 6px; font-size: 13px; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
            .ab-billing { margin-top: 16px; }
            .ab-trust { margin-top: 10px; gap: 5px; }
            .ab-trust li { gap: 5px; padding: 4px 9px 4px 4px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; font-size: 11px; font-weight: 600; }
            .ab-trust li > .ico:first-child { width: 22px !important; height: 22px !important; margin: 0 !important; font-size: 11px !important; }
            .ab-trust li > .ico:first-child > svg { width: 12px !important; height: 12px !important; }
            .toggle-btn { padding: 0 14px; font-size: 13.5px; }
            .ab-cats { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
            .category-card { flex-direction: column; align-items: flex-start; gap: 10px; padding: 12px; }
            .ab-step span { display: none; }
            .ab-guar { grid-template-columns: minmax(0, 1fr); }
            .ab-cta { padding: 26px 20px; border-radius: 24px; }
            .ab-cta__btns .ab-btn { flex: 1 1 100%; }
            .ab-sum { bottom: 76px; grid-template-columns: minmax(0, 1fr) auto; gap: 10px; padding: 10px 10px 10px 14px; border-radius: 18px; }
            .ab-sum__items { grid-column: 1 / -1; }
            .ab-sum__item { height: 26px; font-size: 11.5px; }
            .ab-sum__total { text-align: left; white-space: nowrap; }
            .ab-sum__total small { display: inline; margin-right: 6px; }
            .ab-sum__total b { font-size: 20px; }
            .ab-sum__go { height: 44px; padding: 0 16px; font-size: 14px; }
            body.has-sum { padding-bottom: 210px; }
        }
        @media (prefers-reduced-motion: reduce) { .cat-panel { animation: none; } }
    </style>
    <style>
        /* ═══ Abonnements — maquette « Choisissez votre offre » (surcharge de présentation) ═══ */
        body { background: #FFFFFF; }
        .ab-wrap { max-width: 1180px; }
        html body .ab-page i.ico, html body .ab-page .ico { background: none !important; border: 0 !important; box-shadow: none !important; padding: 0 !important; width: auto !important; height: auto !important; border-radius: 0 !important; }
        html body .ab-page .ico > svg { width: 1.15em !important; height: 1.15em !important; }

        /* Héros */
        .ab-hero { overflow: hidden; background: linear-gradient(180deg, #FFFFFF 0%, #FFF8EF 100%); border: 0; }
        .ab-hero .ivm { display: none; }
        .ab-hero__woman { position: absolute; left: max(0px, calc(50% - 720px)); bottom: 26px; height: min(90%, 400px); width: auto; max-width: 30vw; object-fit: cover; object-position: center top; z-index: 0; -webkit-mask-image: linear-gradient(90deg, #000 78%, transparent 100%); mask-image: linear-gradient(90deg, #000 78%, transparent 100%), linear-gradient(180deg, transparent 0%, #000 14%); -webkit-mask-composite: source-in; mask-composite: intersect; }
        .ab-hero__city { position: absolute; right: max(0px, calc(50% - 720px)); bottom: 26px; width: clamp(170px, 19vw, 300px); height: auto; z-index: 0; -webkit-mask-image: linear-gradient(270deg, #000 70%, transparent 100%); mask-image: linear-gradient(270deg, #000 70%, transparent 100%), linear-gradient(180deg, transparent 0%, #000 16%); -webkit-mask-composite: source-in; mask-composite: intersect; }
        .ab-hero__wave { position: absolute; left: 0; right: 0; bottom: 0; z-index: 1; width: 100%; height: 44px; display: block; }
        .ab-hero__in { max-width: 760px; padding: 26px 20px 74px; }
        .ab-hero__card { padding: 0; border: 0; border-radius: 0; background: none; }
        .ab-kicker { gap: 10px; padding: 7px 18px; border: 2px solid #F6C9A0; background: #FFFFFF; color: #0B3D24; font-size: 14px; letter-spacing: .02em; box-shadow: 0 6px 16px -10px rgba(235,110,0,.6); }
        html body .ab-kicker .ico { font-size: 19px !important; color: #EB6E00; }
        .ab-title { margin-top: 16px; font-size: clamp(32px, 2.4vw + 16px, 50px); font-weight: 900; line-height: 1.08; color: #0B3D24; }
        .ab-title em { display: block; font-style: normal; color: #EB6E00; }
        .ab-lead { max-width: 560px; margin-top: 12px; font-size: 16px; line-height: 1.55; color: #222222; }
        .ab-feats { display: flex; justify-content: center; margin: 20px 0 0; padding: 0; list-style: none; }
        .ab-feats li { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 0 22px; font-size: 13.5px; font-weight: 800; color: #111111; }
        .ab-feats li + li { border-left: 1.5px solid #E5DCCF; }
        html body .ab-feats .ico { font-size: 30px !important; color: #EB6E00; }
        .ab-billing { margin-top: 18px; }

        /* Secteurs */
        .ab-step h2 { font-size: clamp(22px, 1vw + 18px, 30px); font-weight: 800; }
        .ab-step b { width: 40px; height: 40px; background: #0B5A33; font-size: 17px; }
        .ab-step span { color: #333333; }
        .ab-cats { gap: 14px; }
        .category-card { min-height: 78px; padding: 14px 16px; border: 1.5px solid #EDE6DB; border-radius: 16px; box-shadow: 0 8px 20px -16px rgba(17,17,17,.35); }
        .category-card .ab-cat__ic { width: 50px; height: 50px; border-radius: 50%; font-size: 20px; }
        .category-card b { font-size: 14.5px; font-weight: 800; }
        .category-card small { color: #555555; }
        .category-card.is-selected { border: 2.5px solid #EB6E00; background: #FFF4E8; box-shadow: 0 12px 24px -16px rgba(235,110,0,.7); }
        .category-card.is-selected .ab-cat__ic { background: #EB6E00; }
        .category-card .ab-check { background: #EB6E00; }

        /* Bandeau du forfait */
        .ab-band { position: relative; display: flex; align-items: center; gap: 18px; min-height: 92px; margin: 0 0 26px; padding: 14px 22px; overflow: hidden; border-radius: 18px; background: linear-gradient(90deg, #EAF3EC 0%, #F6FAF7 45%, #FFFFFF 60%); box-shadow: 0 10px 26px -20px rgba(17,17,17,.45); }
        .ab-band::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 8px; background: linear-gradient(180deg, #EB6E00, #F6A23C); }
        .ab-band__ic { flex: none; display: flex; align-items: center; justify-content: center; width: 58px; height: 58px; border-radius: 50%; background: #EB6E00; color: #fff; font-size: 24px; box-shadow: 0 8px 18px -8px rgba(235,110,0,.8); }
        .ab-band h2 { position: relative; z-index: 1; margin: 0; font-size: clamp(22px, 1.2vw + 16px, 32px); font-weight: 800; color: #111111; }
        .ab-band__img { position: absolute; right: 0; top: 0; bottom: 0; width: 38%; height: 100%; object-fit: cover; -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 35%); mask-image: linear-gradient(90deg, transparent 0%, #000 35%); }

        /* Cartes forfait */
        .ab-grid { gap: 22px; align-items: stretch; }
        .pl-card { padding: 24px 22px 0; overflow: hidden; border: 1.5px solid #ECE6DC; border-radius: 20px; box-shadow: 0 14px 30px -22px rgba(17,17,17,.4); }
        .pl-card.is-popular { overflow: visible; padding-top: 30px; border: 3px solid #0B5A33; box-shadow: 0 22px 40px -24px rgba(11,90,51,.6); }
        .pl-card__ribbon { left: 50%; right: auto; top: -17px; transform: translateX(-50%); height: 32px; padding: 0 18px; border-radius: 10px 10px 0 0; background: #0B5A33; font-size: 12px; white-space: nowrap; }
        html body .pl-card__ribbon .ico { color: #F6B400; font-size: 16px !important; }
        .pl-card__head { display: grid; grid-template-columns: 56px minmax(0, 1fr); column-gap: 12px; align-items: start; }
        .pl-card__medal { grid-row: span 2; width: 56px; height: auto; }
        .pl-card__head h3 { margin: 2px 0 0; font-size: 26px; font-weight: 800; color: #111111; }
        .pl-card__head p { min-height: 0; margin: 2px 0 0; font-size: 12.5px; line-height: 1.4; color: #333333; }
        .pl-card__price { margin-top: 18px; padding: 14px 16px; border-radius: 14px; background: #F4F7F3; }
        .pl-card.is-popular .pl-card__price { background: #FFF1E3; }
        .pl-amount b { font-size: 36px; font-weight: 900; }
        .pl-card.is-popular .pl-amount b { color: #EB6E00; }
        .pl-amount span { font-size: 17px; font-weight: 700; color: #111111; }
        .pl-note { font-size: 13px; color: #444444; }
        .pl-cta { height: 44px; margin-top: 16px; border-width: 2px; color: #EB6E00; font-size: 16px; }
        .pl-card.is-popular .pl-cta { box-shadow: 0 10px 20px -12px rgba(235,110,0,.9); }
        .pl-inc { margin: 20px 0 10px; font-size: 13.5px; letter-spacing: .02em; color: #0B5A33; }
        .pl-feats { gap: 7px; padding-bottom: 18px; }
        .pl-feats li { gap: 12px; font-size: 14.5px; }
        .pl-tick { width: 18px; height: 18px; background: none; color: #1E8E3E; font-size: 17px; }
        .pl-feats li.is-no .pl-tick { background: none; }
        .pl-card__kente { display: block; height: 22px; margin: auto -22px 0; background: url('{{ asset('images/abonnements/kente.jpg') }}') repeat-x left center / auto 100%; }
        .pl-card.is-popular .pl-card__kente { border-radius: 0 0 16px 16px; }

        /* Garanties */
        .ab-g { padding: 18px 20px; border: 1px solid #ECE6DC; border-radius: 16px; box-shadow: 0 10px 24px -20px rgba(17,17,17,.4); }
        .ab-g > span { width: 52px; height: 52px; border-radius: 50%; font-size: 24px; }
        .ab-g b { font-size: 16px; font-weight: 800; }
        .ab-g small { color: #333333; }

        /* FAQ */
        .ab-faq { margin-top: 60px; }
        .ab-label { padding-left: 12px; border-left: 4px solid #EB6E00; font-size: 14px; letter-spacing: .04em; }
        .ab-faq h2 { margin-top: 14px; font-size: clamp(28px, 1.4vw + 18px, 38px); font-weight: 900; line-height: 1.1; }
        .ab-faq h2 em { display: block; font-style: normal; color: #EB6E00; }
        .ab-faq p.ab-sub { color: #222222; }
        .ab-faq__art { display: block; width: 100%; max-width: 340px; height: auto; margin-top: 18px; opacity: .22; filter: saturate(.6); }
        .ab-faq details { border: 1.5px solid #ECE6DC; border-radius: 14px; box-shadow: 0 8px 20px -18px rgba(17,17,17,.4); }
        .ab-faq summary { font-weight: 800; }
        .ab-faq summary::after { content: ''; width: 28px; height: 28px; background: #FFF1E3 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23EB6E00' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") center / 16px no-repeat; }
        .ab-faq details[open] summary::after { content: ''; background-color: #EB6E00; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23FFFFFF' stroke-width='3' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 15 6-6 6 6'/%3E%3C/svg%3E"); }

        /* Appel final */
        .ab-cta { grid-template-columns: minmax(0, 1fr) auto; min-height: 220px; padding: 34px 40px 64px; border-radius: 24px; background: #02542C; }
        .ab-cta .ivm { display: none; }
        .ab-cta__txt { display: grid; grid-template-columns: 64px minmax(0, 1fr); column-gap: 18px; }
        .ab-cta__bubble { display: flex; align-items: center; justify-content: center; width: 64px; height: 64px; border-radius: 50%; background: #EB6E00; color: #fff; font-size: 30px; }
        html body .ab-cta__bubble .ico { font-size: 30px !important; }
        .ab-cta h2 { font-size: clamp(24px, 1.2vw + 18px, 32px); font-weight: 900; }
        .ab-cta h2 em { display: block; font-style: normal; color: #F39A2E; }
        .ab-cta p { grid-column: 1 / -1; margin-top: 12px; color: #FFFFFF; max-width: 46ch; }
        .ab-cta__tags { grid-column: 1 / -1; justify-self: start; margin-top: 12px; padding: 6px 14px; border: 1.5px solid rgba(255,255,255,.85); border-radius: 999px; font-size: 12.5px; font-weight: 800; }
        .ab-cta__btns { align-self: start; padding-left: 28px; border-left: 1.5px solid rgba(255,255,255,.4); }
        .ab-btn { height: 46px; font-weight: 800; }
        .ab-btn.is-white { color: #0B5A33; }
        .ab-btn.is-ghost { background: #EB6E00; border: 2px solid #FFFFFF; }
        .ab-btn.is-ghost:hover { background: #D46200; }
        .ab-cta__sky { position: absolute; right: 24px; bottom: 0; width: min(46%, 440px); height: auto; z-index: 1; -webkit-mask-image: linear-gradient(90deg, transparent 0%, #000 18%, #000 92%, transparent 100%), linear-gradient(180deg, transparent 0%, #000 25%); -webkit-mask-composite: source-in; mask-image: linear-gradient(90deg, transparent 0%, #000 18%, #000 92%, transparent 100%), linear-gradient(180deg, transparent 0%, #000 25%); mask-composite: intersect; }
        .ab-cta > .ab-cta__sky, .ab-cta > .ab-cta__wave { position: absolute; }
        .ab-cta__wave { position: absolute; left: 0; right: 0; bottom: 0; width: 100%; height: 30px; z-index: 0; }

        /* Images détourées (Mian, monument) : pas de fondu, posées sur la vague. */        .ab-hero__woman.is-cut { height: min(96%, 410px); max-width: none; bottom: 18px; left: max(8px, calc(50% - 700px)); -webkit-mask-image: none; mask-image: none; object-fit: contain; }        .ab-hero__city.is-cut { width: clamp(220px, 24vw, 380px); bottom: 20px; right: max(0px, calc(50% - 720px)); -webkit-mask-image: none; mask-image: none; }        .ab-band__img[src*="lodge"] { width: 30%; object-fit: contain; object-position: right center; background: #fff; }        @media (max-width: 1100px) { .ab-hero__woman, .ab-hero__city { opacity: .35; } }
        @media (max-width: 1023px) {
            .ab-cta__btns { padding-left: 0; border-left: 0; }
            .ab-band__img { width: 30%; }
            .pl-card.is-popular { margin-top: 12px; }
        }
        @media (max-width: 640px) {
            .ab-hero__woman, .ab-hero__city { display: none; }
            .ab-hero__in { padding: 22px 14px 54px; }
            .ab-title { font-size: clamp(24px, 7vw, 30px); }
            .ab-feats li { padding: 0 10px; font-size: 11.5px; }
            html body .ab-feats .ico { font-size: 24px !important; }
            .ab-band { min-height: 72px; padding: 12px 14px 12px 18px; }
            .ab-band__ic { width: 46px; height: 46px; font-size: 19px; }
            .ab-band__img { display: none; }
            .ab-cta { padding: 26px 20px 60px; }
            .ab-cta__txt { grid-template-columns: 48px minmax(0, 1fr); column-gap: 12px; }
            .ab-cta__bubble { width: 48px; height: 48px; }
            .ab-cta__sky { width: 70%; right: 0; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-a2d53ae5.css') }}?v={{ @filemtime(public_path('css/tw-a2d53ae5.css')) }}">
</head>
<body class="antialiased">
    @include('partials.page-background')
@include('partials.public-top-nav')

@if(session('info'))<div class="ab-flash is-info" role="status">{{ session('info') }}</div>@endif
@if(session('error'))<div class="ab-flash is-error" role="alert">{{ session('error') }}</div>@endif

@php
    $sectorIcons = ['hotels' => 'fa-bed', 'restaurants' => 'fa-utensils', 'sites-touristiques' => 'fa-mountain-sun', 'agences-voyages' => 'fa-plane-departure', 'loisirs-culture' => 'fa-masks-theater', 'transports' => 'fa-van-shuttle', 'art-creations' => 'fa-palette'];
@endphp

{{-- ══ HÉROS ══ --}}
<section class="ab-hero ab-page">
    <img class="ab-hero__woman is-cut" src="{{ asset('images/abonnements/mian.webp') }}" alt="" width="560" height="841" fetchpriority="high">
    <img class="ab-hero__city is-cut" src="{{ asset('images/abonnements/monument.webp') }}" alt="" width="800" height="600">
    <svg class="ab-hero__wave" viewBox="0 0 1440 44" preserveAspectRatio="none" aria-hidden="true"><path d="M0 30 C 360 4, 760 44, 1440 14 L1440 44 L0 44 Z" fill="#FFFFFF"/><path d="M0 28 C 360 2, 760 42, 1440 12" fill="none" stroke="#006B3F" stroke-width="5"/><path d="M0 36 C 380 12, 780 48, 1440 22" fill="none" stroke="#EB6E00" stroke-width="4"/></svg>
    <div class="ab-hero__in">
        <div class="ab-hero__card">
            <span class="ab-kicker"><i class="fas fa-bullhorn ico" aria-hidden="true"></i>{{ __('Visibilité & croissance') }}</span>
            <h1 class="ab-title">{{ __('Choisissez votre offre') }} <em>{{ __('et faites-vous connaître') }}</em></h1>
            <p class="ab-lead">{{ __('Référencez votre activité sur le premier magazine culturel et touristique de Côte d\'Ivoire et touchez des milliers de visiteurs qualifiés.') }}</p>
            <ul class="ab-feats">
                <li><i class="fas fa-chart-column ico" aria-hidden="true"></i>{{ __('Présence média crédible') }}</li>
                <li><i class="fas fa-users ico" aria-hidden="true"></i>{{ __('Visibilité durable') }}</li>
                <li><i class="fas fa-bullseye ico" aria-hidden="true"></i>{{ __('Accompagnement dédié') }}</li>
            </ul>

            @if($showMonthly || $showYearly)
                <div class="ab-billing" role="group" aria-label="{{ __('Période de facturation') }}">
                    @if($showMonthly)
                        <button id="btn-monthly" type="button" onclick="setBilling('monthly')" class="toggle-btn active">{{ __('Mensuel') }}</button>
                    @endif
                    @if($showYearly)
                        <button id="btn-yearly" type="button" onclick="setBilling('yearly')" class="toggle-btn {{ ! $showMonthly ? 'active' : '' }}">
                            {{ __('Annuel') }} @if($yearlySavingsLabel)<em>{{ $yearlySavingsLabel }}</em>@endif
                        </button>
                    @endif
                </div>
            @endif

        </div>
    </div>
</section>

@php
    $plansImage = \Illuminate\Support\Facades\Schema::hasTable('plans_section_images')
        ? \App\Models\PlansSectionImage::query()->find(1)
        : null;
@endphp

<main class="ab-wrap ab-page">
    {{-- ══ ÉTAPE 1 : SECTEUR ══ --}}
    <section style="padding-top: 40px" aria-labelledby="ab-step1">
        <div class="ab-step"><b>1</b><h2 id="ab-step1">{{ __('Vos secteurs d\'activité') }}</h2><span>{{ __('Choisissez un ou plusieurs secteurs') }}</span></div>
        <div class="ab-cats" id="category-cards">
            @foreach($rootCategories as $cat)
                @php $planCount = ($plansByCategory[$cat->slug] ?? collect())->count(); $isSel = in_array($cat->slug, $selectedSlugs, true); @endphp
                <button type="button" class="category-card lc c{{ ($loop->index % 7) + 1 }} {{ $isSel ? 'is-selected' : '' }}" data-category-slug="{{ $cat->slug }}" data-category-name="{{ $cat->localized('name') }}" aria-pressed="{{ $isSel ? 'true' : 'false' }}">
                    <span class="ab-cat__ic"><i class="fas {{ $cat->icon ?: ($sectorIcons[$cat->slug] ?? 'fa-tag') }}" aria-hidden="true"></i></span>
                    <span class="min-w-0"><b>{{ $cat->localized('name') }}</b><small>{{ $planCount }} {{ $planCount > 1 ? __('forfaits disponibles') : __('forfait disponible') }}</small>
                        @if(in_array($cat->slug, $ownedSectors, true))<span class="ab-owned">{{ __('Votre secteur') }}</span>@endif</span>
                    <span class="ab-check" aria-hidden="true">✓</span>
                </button>
            @endforeach
        </div>
    </section>

    {{-- ══ ÉTAPE 2 : FORFAIT ══ --}}
    <section class="ab-plans {{ ($plansImage && $plansImage->isVisible()) ? 'plans-bg' : '' }}"
        @if($plansImage && $plansImage->isVisible()) style="--plans-bg-image: url('{{ $plansImage->image_url }}');" @endif
        id="plans-section">
        <p id="no-category-hint" class="ab-empty {{ $selectedSlugs ? 'hidden' : '' }}">{{ __('Sélectionnez un ou plusieurs secteurs ci-dessus pour découvrir leurs forfaits.') }}</p>

        @foreach($rootCategories as $cat)
            @php $catPlans = $plansByCategory[$cat->slug] ?? collect(); @endphp
            <div class="cat-panel {{ in_array($cat->slug, $selectedSlugs, true) ? '' : 'hidden' }}" data-category-panel="{{ $cat->slug }}">
                <div class="ab-band">
                    <span class="ab-band__ic"><i class="fas {{ $cat->icon ?: ($sectorIcons[$cat->slug] ?? 'fa-tag') }}" aria-hidden="true"></i></span>
                    <h2>{{ __('Votre forfait') }} – {{ $cat->localized('name') }}</h2>
                    <img class="ab-band__img" src="{{ asset('images/abonnements/'.($cat->slug === 'hotels' ? 'lodge' : 'ville').'.jpg') }}" alt="" loading="lazy">
                </div>
                @if($catPlans->isEmpty())
                    <p class="ab-empty">{{ __('Aucun forfait actif pour cette catégorie pour le moment.') }}</p>
                @else
                    <div class="ab-grid">
                        @foreach($catPlans as $i => $plan)
                            @include('public.partials._plan-card', ['plan' => $plan, 'i' => $i, 'count' => $catPlans->count(), 'category' => $cat])
                        @endforeach
                    </div>
                @endif
            </div>
        @endforeach

        {{-- Garanties --}}
        <div class="ab-guar">
            <div class="ab-g lc c2"><span><i class="fas fa-shield-halved" aria-hidden="true"></i></span><div><b>{{ __('Paiement sécurisé') }}</b><small>{{ __('CinetPay, Mobile Money, carte bancaire') }}</small></div></div>
            <div class="ab-g lc c1"><span><i class="fas fa-file-lines" aria-hidden="true"></i></span><div><b>{{ __('Résiliation libre') }}</b><small>{{ __('Sans engagement pour les offres mensuelles') }}</small></div></div>
            <div class="ab-g lc c1"><span><i class="fas fa-headset" aria-hidden="true"></i></span><div><b>{{ __('Support dédié') }}</b><small>{{ __('Une équipe disponible pour vous accompagner') }}</small></div></div>
        </div>
    </section>

    {{-- ══ FAQ ══ --}}
    <section class="ab-faq" aria-labelledby="ab-faq-t">
        <div>
            <p class="ab-label">{{ __('Questions fréquentes') }}</p>
            <h2 id="ab-faq-t">{{ __('Tout savoir avant') }} <em>{{ __('de vous abonner ?') }}</em></h2>
            <p class="ab-sub">{{ __('Une autre question ? Notre équipe vous répond.') }}</p>
            <img class="ab-faq__art" src="{{ asset('images/abonnements/savane.webp') }}" alt="" width="720" height="437" loading="lazy">
        </div>
        <div>
            <details open>
                <summary>{{ __('Comment se passe le paiement ?') }}</summary>
                <p>{{ __('Le paiement est sécurisé par CinetPay : Mobile Money ou carte bancaire. Le montant et la période choisie sont rappelés avant validation.') }}</p>
            </details>
            <details>
                <summary>{{ __('Puis-je arrêter mon abonnement ?') }}</summary>
                <p>{{ __('Oui : les offres mensuelles sont sans engagement et résiliables à tout moment.') }}</p>
            </details>
            <details>
                <summary>{{ __('Mensuel ou annuel : quelle différence ?') }}</summary>
                <p>{{ __('Le même forfait, payé en une fois pour l\'année à un prix réduit. Le prix mensuel équivalent et l\'économie réalisée sont indiqués sur chaque forfait.') }}</p>
            </details>
            <details>
                <summary>{{ __('J\'ai plusieurs activités : puis-je choisir plusieurs secteurs ?') }}</summary>
                <p>{{ __('Oui. Sélectionnez chaque secteur (par exemple Hôtel et Restaurant), puis un forfait pour chacun : le total est calculé automatiquement et réglé en un seul paiement. Votre tableau de bord regroupe ensuite tous vos secteurs.') }}</p>
            </details>
            <details>
                <summary>{{ __('Je n\'ai pas encore de compte prestataire') }}</summary>
                <p>{{ __('Choisissez simplement votre forfait : vous serez guidé pour créer votre compte prestataire, puis vers le paiement. Votre fiche est rattachée au secteur choisi.') }}</p>
            </details>
        </div>
    </section>

    {{-- ══ APPEL FINAL ══ --}}
    <section class="ab-cta">
        <svg class="ab-cta__wave" viewBox="0 0 1200 30" preserveAspectRatio="none" aria-hidden="true"><path d="M0 12 C 300 30, 700 0, 1200 18 L1200 30 L0 30 Z" fill="#FFFFFF"/><path d="M0 8 C 300 28, 700 -4, 1200 14" fill="none" stroke="#EB6E00" stroke-width="5"/></svg>
        <div class="ab-cta__txt">
            <span class="ab-cta__bubble"><i class="fas fa-comment-dots" aria-hidden="true"></i></span>
            <h2>{{ __('Besoin d\'un conseil') }} <em>{{ __('pour choisir ?') }}</em></h2>
            <p>{{ __('Dites-nous ce que vous proposez : nous vous orientons vers la formule la plus adaptée.') }}</p>
            <span class="ab-cta__tags">{{ __("Hôtels & Hébergements • Restauration • Loisirs • Tourisme") }}</span>
        </div>
        <div class="ab-cta__btns">
            <button type="button" class="ab-btn is-white" onclick="window.openContactModal && window.openContactModal()"><i class="fas fa-phone" aria-hidden="true"></i>{{ __('Contactez-nous') }}</button>
            <a href="{{ route('register', ['role' => 'provider']) }}" class="ab-btn is-ghost"><i class="fas fa-calendar-check" aria-hidden="true"></i>{{ __('Créer un compte prestataire') }}</a>
        </div>
    </section>
</main>

{{-- Barre récapitulative : secteurs et forfaits choisis, total en direct, accès au paiement unique. --}}
<div class="ab-sum" id="ab-sum" role="region" aria-label="{{ __('Votre sélection') }}" aria-live="polite">
    <div class="ab-sum__items" id="ab-sum-items"></div>
    <p class="ab-sum__total"><small id="ab-sum-count"></small><b id="ab-sum-amount">0</b> <span id="ab-sum-period">{{ __('FCFA / mois') }}</span></p>
    <a href="#" class="ab-sum__go" id="ab-sum-go" aria-disabled="true">{{ __('Continuer') }} <span aria-hidden="true">→</span></a>
</div>

<script>
    const SHOW_MONTHLY = @json((bool) $showMonthly);
    const SHOW_YEARLY  = @json((bool) $showYearly);
    let billing = SHOW_MONTHLY ? 'monthly' : 'yearly';

    function setBilling(type) {
        billing = type;
        const btnM = document.getElementById('btn-monthly');
        const btnY = document.getElementById('btn-yearly');
        if (btnM) { btnM.classList.toggle('active', type === 'monthly'); btnM.setAttribute('aria-pressed', type === 'monthly' ? 'true' : 'false'); }
        if (btnY) { btnY.classList.toggle('active', type === 'yearly'); btnY.setAttribute('aria-pressed', type === 'yearly' ? 'true' : 'false'); }
        document.querySelectorAll('.price-monthly').forEach(el => el.classList.toggle('hidden', type !== 'monthly'));
        document.querySelectorAll('.price-yearly').forEach(el => el.classList.toggle('hidden', type !== 'yearly'));
        if (window.abRenderSummary) window.abRenderSummary();
    }

    document.addEventListener('DOMContentLoaded', function () {
        setBilling(!SHOW_MONTHLY && SHOW_YEARLY ? 'yearly' : 'monthly');
    });

    // Plusieurs secteurs : chaque carte secteur s'active / se désactive ; un forfait choisi par secteur ;
    // la barre du bas affiche la sélection et le total (mensuel ou annuel), puis mène au paiement unique.
    (function () {
        const cards = Array.from(document.querySelectorAll('.category-card'));
        const panels = Array.from(document.querySelectorAll('.cat-panel'));
        const hint = document.getElementById('no-category-hint');
        const sum = document.getElementById('ab-sum');
        const itemsEl = document.getElementById('ab-sum-items');
        const amountEl = document.getElementById('ab-sum-amount');
        const periodEl = document.getElementById('ab-sum-period');
        const countEl = document.getElementById('ab-sum-count');
        const go = document.getElementById('ab-sum-go');
        const checkoutTpl = {{ \Illuminate\Support\Js::from(route('subscriptions.checkout', ['plan' => '__PLAN__'])) }};
        const T = {{ \Illuminate\Support\Js::from(['month' => __('FCFA / mois'), 'year' => __('FCFA / an'), 'pick' => __('forfait à choisir'), 'one' => __('1 secteur'), 'many' => __(':n secteurs'), 'go' => __('Continuer'), 'goMany' => __('Continuer avec :n secteurs')]) }};
        let selected = {{ \Illuminate\Support\Js::from($selectedSlugs) }};   // ordre de sélection des secteurs
        const picks = {};                         // secteur -> bouton du forfait choisi
        const fmt = n => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ');

        function render() {
            cards.forEach(c => { const on = selected.includes(c.dataset.categorySlug); c.classList.toggle('is-selected', on); c.setAttribute('aria-pressed', on ? 'true' : 'false'); });
            panels.forEach(p => p.classList.toggle('hidden', !selected.includes(p.dataset.categoryPanel)));
            // Les panneaux suivent l'ordre de sélection.
            const parent = panels[0]?.parentNode;
            selected.forEach(slug => { const p = panels.find(x => x.dataset.categoryPanel === slug); if (p && parent) parent.insertBefore(p, parent.querySelector('.ab-guar')); });
            if (hint) hint.classList.toggle('hidden', selected.length > 0);
            document.querySelectorAll('[data-pick-plan]').forEach(b => {
                const on = picks[b.dataset.sector] === b;
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
                b.closest('.pl-card')?.classList.toggle('is-picked', on);
            });
            renderSummary();
            const url = new URL(window.location.href);
            url.searchParams.delete('categorie');
            selected.length ? url.searchParams.set('secteurs', selected.join(',')) : url.searchParams.delete('secteurs');
            window.history.replaceState({}, '', url);
        }

        function renderSummary() {
            const yearly = billing === 'yearly';
            let total = 0, missing = 0;
            itemsEl.innerHTML = '';
            selected.forEach(slug => {
                const card = cards.find(c => c.dataset.categorySlug === slug);
                const btn = picks[slug];
                const chip = document.createElement('span');
                chip.className = 'ab-sum__item' + (btn ? '' : ' is-missing');
                chip.textContent = (card?.dataset.categoryName || slug) + ' · ' + (btn ? btn.dataset.planName : T.pick);
                itemsEl.appendChild(chip);
                if (btn) total += Number(yearly ? btn.dataset.y : btn.dataset.m); else missing++;
            });
            amountEl.textContent = fmt(total);
            periodEl.textContent = yearly ? T.year : T.month;
            countEl.textContent = selected.length > 1 ? T.many.replace(':n', selected.length) : T.one;
            const ready = selected.length > 0 && missing === 0;
            go.setAttribute('aria-disabled', ready ? 'false' : 'true');
            go.firstChild.textContent = (selected.length > 1 ? T.goMany.replace(':n', selected.length) : T.go) + ' ';
            if (ready) {
                const [first, ...rest] = selected;
                const url = new URL(checkoutTpl.replace('__PLAN__', picks[first].dataset.pickPlan), window.location.origin);
                url.searchParams.set('categorie', first);
                if (rest.length) url.searchParams.set('avec', rest.map(s => s + ':' + picks[s].dataset.pickPlan).join(','));
                go.href = url.toString();
            } else {
                go.href = '#plans-section';
            }
            const show = selected.length > 0;
            sum.classList.toggle('is-on', show);
            document.body.classList.toggle('has-sum', show);
        }
        window.abRenderSummary = renderSummary;

        cards.forEach(card => card.addEventListener('click', () => {
            const slug = card.dataset.categorySlug;
            if (selected.includes(slug)) {
                selected = selected.filter(s => s !== slug);
                delete picks[slug];
            } else {
                selected.push(slug);
            }
            render();
            if (selected.includes(slug)) document.querySelector('[data-category-panel="' + slug + '"]')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }));
        document.querySelectorAll('[data-pick-plan]').forEach(btn => btn.addEventListener('click', () => {
            picks[btn.dataset.sector] = btn;
            render();
        }));
        render();
    })();
</script>

@include('partials.homepage-footer')
</body>
</html>
