<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="scroll-smooth overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $settings->banner_title ?: __('Nos Prestations') }} — {{ $siteBrand['site_name'] }}</title>
    <meta name="description" content="{{ __('Visibilité éditoriale, référencement, réservation en ligne et vidéo : les prestations de :s pour les professionnels du tourisme et de la culture en Côte d\'Ivoire.', ['s' => $siteBrand['site_name']]) }}">
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>
        body { font-family: 'Montserrat', sans-serif; background: #E6F0EA; color: #111111; }
        .font-serif { font-family: 'Montserrat', Georgia, serif; }
        /* Page « Nos prestations » (offre B2B), charte du site : crème, vert forêt, orange, Playfair.
           Aplats, ombre au survol seulement, motifs ivoiriens discrets. */
        .pr-wrap { max-width: 1180px; margin: 0 auto; padding: 0 20px; }
        .pr-label { margin: 0 0 8px; font-size: 12px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #EB6E00; }
        .pr-h2 { margin: 0; font-family: 'Montserrat', serif; font-size: clamp(26px, 1.6vw + 18px, 40px); font-weight: 700; line-height: 1.1; color: #111111; }
        .pr-sub { margin: 12px 0 0; max-width: 620px; font-size: 16px; line-height: 1.65; color: #333333; }
        .pr-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px 30px; margin-bottom: 30px; }
        .pr-sec { padding: 72px 0; }
        .pr-btn { display: inline-flex; align-items: center; justify-content: center; gap: 9px; height: 52px; padding: 0 22px; border-radius: 999px; font-size: 15px; font-weight: 700; text-decoration: none; border: 0; cursor: pointer; white-space: nowrap; transition: background .15s ease, border-color .15s ease, color .15s ease; }
        .pr-btn .ico { font-size: 19px; }
        .pr-btn.is-main { background: #EB6E00; color: #fff; }
        .pr-btn.is-main:hover { background: #B85600; color: #fff; }
        .pr-btn.is-line { background: #fff; color: #B85600; border: 1.5px solid #EB6E00; }
        .pr-btn.is-line:hover { background: #E6F0EA; }
        .pr-btn.is-white { background: #fff; color: #006B3F; }
        .pr-btn.is-white:hover { background: #E6F0EA; color: #006B3F; }
        .pr-btn.is-ghost { background: transparent; color: #fff; border: 1.5px solid rgba(255,255,255,.5); }
        .pr-btn.is-ghost:hover { border-color: #fff; background: rgba(255,255,255,.08); }
        .pr-btn:focus-visible, .pr-card:focus-within, .prestation-banner-dot:focus-visible, .prestation-banner-arrow:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        /* Héros */
        .pr-hero { position: relative; overflow: hidden; background: #C3DACD; border-bottom: 1px solid #C3DACD; }
        .pr-hero__in { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.05fr); gap: 40px; align-items: center; padding: 56px 20px 64px; max-width: 1180px; margin: 0 auto; }
        .pr-hero__txt { padding: 28px 30px; border-radius: 28px; background: #E6F0EA; border: 1px solid #C3DACD; }
        .pr-kicker { display: inline-flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; font-size: 12px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: #B85600; }
        .pr-kicker .ico { font-size: 15px; }
        .pr-title { margin: 16px 0 0; font-family: 'Montserrat', serif; font-size: clamp(36px, 3vw + 18px, 62px); font-weight: 700; line-height: 1.03; letter-spacing: -.015em; color: #111111; }
        .pr-title em { font-style: italic; color: #EB6E00; }
        .pr-lead { margin: 16px 0 0; font-size: 17px; line-height: 1.65; color: #333333; }
        .pr-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 24px; }
        .pr-trust { display: flex; flex-wrap: wrap; gap: 8px 18px; margin: 20px 0 0; padding: 0; list-style: none; font-size: 13.5px; color: #333333; }
        .pr-trust li { display: inline-flex; align-items: center; gap: 7px; }
        .pr-trust .ico { color: #006B3F; font-size: 17px; }

        /* Visuel : bannières administrées (carrousel conservé) */
        .pr-visual { position: relative; }
        .prestation-cover-frame { position: relative; aspect-ratio: 4 / 3; border-radius: 28px; overflow: hidden; background: #0E3B2A; border: 1px solid #C3DACD; }
        .prestation-banner-slide { position: absolute; inset: 0; }
        .prestation-banner-slide img { width: 100%; height: 100%; object-fit: cover; }
        .pr-slide-card { position: absolute; left: 14px; right: 14px; bottom: 14px; padding: 16px 18px; border-radius: 20px; background: #fff; color: #111111; }
        .pr-slide-card small { display: block; font-size: 11px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #EB6E00; }
        .pr-slide-card b { display: block; margin-top: 4px; font-family: 'Montserrat', serif; font-size: 21px; line-height: 1.2; }
        .pr-slide-card p { margin: 6px 0 0; font-size: 14px; line-height: 1.5; color: #333333; display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .pr-slide-card a { display: inline-flex; align-items: center; gap: 6px; margin-top: 10px; font-size: 13.5px; font-weight: 700; color: #B85600; text-decoration: none; }
        .pr-slide-card a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .pr-carousel-ui { position: absolute; top: 14px; right: 14px; display: flex; align-items: center; gap: 8px; z-index: 5; }
        .prestation-banner-dots { display: flex; gap: 6px; padding: 8px 10px; border-radius: 999px; background: #fff; }
        .prestation-banner-dot { width: 8px; height: 8px; padding: 0; border-radius: 999px; border: 0; background: #C3DACD; cursor: pointer; transition: width .25s ease, background .25s ease; }
        .prestation-banner-dot.is-active { width: 22px; background: #EB6E00; }
        .prestation-banner-arrow { width: 36px; height: 36px; border-radius: 999px; border: 0; background: #fff; color: #B85600; font-size: 18px; font-weight: 700; cursor: pointer; }
        .prestation-banner-arrow:hover { background: #E6F0EA; }
        .pr-visual--empty { aspect-ratio: 4 / 3; border-radius: 28px; background: #006B3F; color: #fff; display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 18px; }
        .pr-visual--empty div { border-radius: 20px; background: rgba(255,255,255,.08); padding: 18px; display: flex; flex-direction: column; justify-content: flex-end; }
        .pr-visual--empty .ico { font-size: 28px; color: #FFFFFF; margin-bottom: auto; }
        .pr-visual--empty b { font-size: 16px; }

        /* Chiffres */
        .pr-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-top: -34px; position: relative; z-index: 2; }
        .pr-stat { padding: 20px 22px; border-radius: 22px; background: #fff; border: 1px solid #C3DACD; }
        .pr-stat b { display: block; font-family: 'Montserrat', serif; font-size: 38px; line-height: 1; color: #111111; }
        .pr-stat span { display: flex; align-items: center; gap: 7px; margin-top: 8px; font-size: 13.5px; color: #557466; }
        .pr-stat .ico { color: #EB6E00; font-size: 16px; }

        /* Prestations */
        .pr-cards { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
        .pr-card { position: relative; display: flex; flex-direction: column; border-radius: 24px; overflow: hidden; background: #fff; border: 1px solid #C3DACD; transition: border-color .15s ease, box-shadow .2s ease; }
        .pr-card:hover { border-color: #8AA99B; box-shadow: 0 20px 38px -28px rgba(14,59,42,.55); }
        .pr-card__img { aspect-ratio: 16 / 10; background: #E6F0EA; overflow: hidden; }
        .pr-card__img img { width: 100%; height: 100%; object-fit: cover; transition: transform .6s ease; }
        .pr-card:hover .pr-card__img img { transform: scale(1.04); }
        .pr-card__body { flex: 1; display: flex; flex-direction: column; padding: 22px; }
        .pr-card__top { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
        .pr-card__ic { width: 48px; height: 48px; border-radius: 16px; background: #E6F0EA; color: #EB6E00; display: flex; align-items: center; justify-content: center; font-size: 22px; }
        .pr-card__num { font-family: 'Montserrat', serif; font-size: 26px; font-weight: 700; color: #C3DACD; }
        .pr-card h3 { margin: 16px 0 0; font-family: 'Montserrat', serif; font-size: 21px; line-height: 1.25; color: #111111; }
        .pr-card p { margin: 8px 0 0; font-size: 14.5px; line-height: 1.6; color: #333333; }
        .pr-card__link { margin-top: auto; padding-top: 18px; display: inline-flex; align-items: center; gap: 7px; font-size: 14px; font-weight: 700; color: #B85600; text-decoration: none; }
        .pr-card__link::after { content: ''; position: absolute; inset: 0; }
        .pr-card__link:hover { text-decoration: underline; text-underline-offset: 3px; }
        .pr-empty { padding: 34px; border-radius: 24px; background: #fff; border: 1px dashed #8AA99B; text-align: center; color: #557466; }

        /* Méthode */
        .pr-steps { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin: 0; padding: 0; list-style: none; counter-reset: st; }
        .pr-step { position: relative; padding: 24px 22px; border-radius: 24px; background: #fff; border: 1px solid #C3DACD; }
        .pr-step b.n { display: flex; width: 40px; height: 40px; border-radius: 999px; background: #006B3F; color: #fff; align-items: center; justify-content: center; font-size: 15px; font-weight: 800; }
        .pr-step h3 { margin: 16px 0 0; font-size: 17px; font-weight: 800; color: #111111; }
        .pr-step p { margin: 6px 0 0; font-size: 14px; line-height: 1.6; color: #333333; }
        .pr-step small { display: inline-flex; margin-top: 12px; padding: 4px 10px; border-radius: 999px; background: #E6F0EA; font-size: 12px; font-weight: 700; color: #557466; }

        /* Atouts */
        .pr-pillars { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 16px; }
        .pr-pillar-main { padding: 32px; border-radius: 28px; background: #006B3F; color: #fff; display: flex; flex-direction: column; justify-content: space-between; gap: 22px; }
        .pr-pillar-main h3 { margin: 0; font-family: 'Montserrat', serif; font-size: clamp(24px, 1.2vw + 18px, 32px); line-height: 1.15; }
        .pr-pillar-main p { margin: 10px 0 0; font-size: 15.5px; line-height: 1.65; color: #C3DACD; }
        .pr-pillar-main ul { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 10px; font-size: 14.5px; }
        .pr-pillar-main li { display: flex; align-items: center; gap: 10px; }
        .pr-pillar-main li .ico { color: #FFFFFF; font-size: 18px; }
        .pr-pillar-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .pr-pillar { padding: 22px; border-radius: 22px; background: #fff; border: 1px solid #C3DACD; }
        .pr-pillar .ico { width: 44px; height: 44px; border-radius: 14px; background: #E6F0EA; color: #EB6E00; justify-content: center; font-size: 21px; }
        .pr-pillar b { display: block; margin-top: 14px; font-size: 16px; color: #111111; }
        .pr-pillar span { display: block; margin-top: 5px; font-size: 13.5px; line-height: 1.55; color: #333333; }

        /* Vidéo & catalogue */
        .pr-video { border-radius: 28px; overflow: hidden; aspect-ratio: 16 / 9; background: #000; border: 1px solid #C3DACD; }
        .pr-video iframe, .pr-video video { width: 100%; height: 100%; border: 0; display: block; }
        .df-catalog-frame { border: 1px solid #C3DACD; border-radius: 24px; background: #fff; min-height: 420px; }
        .pr-catalog-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 18px; }

        /* Appel final */
        .pr-cta { position: relative; overflow: hidden; border-radius: 32px; background: #006B3F; color: #fff; padding: 44px 40px; display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 24px; align-items: center; }
        .pr-cta h2 { margin: 0; font-family: 'Montserrat', serif; font-size: clamp(26px, 1.6vw + 18px, 40px); line-height: 1.12; }
        .pr-cta p { margin: 10px 0 0; max-width: 560px; font-size: 16px; line-height: 1.6; color: #C3DACD; }
        .pr-cta__actions { display: flex; flex-wrap: wrap; gap: 10px; }
        .pr-cta__in { position: relative; z-index: 1; }

        /* Motifs ivoiriens plus discrets sur cette page (en-tête et appel final) */
        .pr-hero .ivm-g { opacity: .05 !important; }
        .pr-cta .ivm-g { opacity: .04 !important; }
        /* En-tête plus compact */
        .pr-hero__in { padding: 34px 20px 52px; gap: 32px; grid-template-columns: minmax(0, 1fr) minmax(0, .95fr); }
        .pr-hero__txt { padding: 22px 26px; }
        .pr-kicker { font-size: 11px; padding: 5px 11px; }
        .pr-title { margin-top: 12px; font-size: clamp(30px, 1.8vw + 16px, 46px); line-height: 1.06; }
        .pr-lead { margin-top: 12px; font-size: 15.5px; line-height: 1.6; }
        .pr-actions { margin-top: 18px; }
        .pr-actions .pr-btn { height: 46px; padding: 0 18px; font-size: 14px; }
        .pr-trust { margin-top: 14px; font-size: 13px; }
        .prestation-cover-frame, .pr-visual--empty { aspect-ratio: 16 / 11; }
        .pr-slide-card { padding: 12px 16px; }
        .pr-slide-card b { font-size: 18px; }
        @media (max-width: 1023px) { .pr-hero__in { grid-template-columns: minmax(0, 1fr); padding: 26px 20px 52px; } }
        @media (max-width: 640px) { .pr-hero__in { padding: 20px 16px 50px; } .pr-hero__txt { padding: 18px 16px; } .pr-title { font-size: clamp(26px, 7vw, 32px); } .pr-lead { font-size: 14.5px; } .prestation-cover-frame, .pr-visual--empty { aspect-ratio: 4 / 3.2; } }
        /* Chiffres aux couleurs du logo : coucher de soleil, palmier, lagune, anneau doré */
        .pr-stat { --c: #EB6E00; --t: #E6F0EA; position: relative; overflow: hidden; display: grid; grid-template-columns: auto minmax(0, 1fr); grid-template-rows: auto auto; column-gap: 14px; align-items: center; padding: 20px 20px 18px; background: var(--t); border: 1.5px solid #C3DACD; }
        .pr-stat::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 4px; background: var(--c); }
        .pr-stat.is-sun { --c: #EB6E00; --t: #E6F0EA; }
        .pr-stat.is-palm { --c: #006B3F; --t: #E6F0EA; }
        .pr-stat.is-lagoon { --c: #006B3F; --t: #E6F0EA; }
        .pr-stat.is-gold { --c: #EB6E00; --t: #E6F0EA; }
        .pr-stat__ic { grid-row: 1 / span 2; width: 52px; height: 52px; border-radius: 16px; background: var(--c); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 24px; }
        .pr-stat__ic .ico { color: #fff; }
        .pr-stat b { color: var(--c); font-size: 36px; }
        .pr-stat > span:last-child { margin-top: 4px; font-size: 13.5px; font-weight: 600; color: #111111; }
        @media (max-width: 640px) { .pr-stat { grid-template-columns: minmax(0, 1fr); padding: 16px; } .pr-stat__ic { grid-row: auto; width: 40px; height: 40px; border-radius: 12px; font-size: 19px; margin-bottom: 10px; } .pr-stat b { font-size: 28px; } }
        .reveal { opacity: 0; transform: translateY(16px); transition: opacity .6s ease, transform .6s ease; }
        .reveal.visible { opacity: 1; transform: none; }
        @media (prefers-reduced-motion: reduce) { .reveal { opacity: 1; transform: none; transition: none; } .pr-card__img img { transition: none; } }

        @media (max-width: 1023px) {
            .pr-hero__in { grid-template-columns: minmax(0, 1fr); gap: 22px; padding: 40px 20px 60px; }
            .pr-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .pr-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .pr-steps { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .pr-pillars { grid-template-columns: minmax(0, 1fr); }
            .pr-cta { grid-template-columns: minmax(0, 1fr); }
        }
        @media (max-width: 640px) {
            .pr-wrap { padding: 0 16px; }
            .pr-sec { padding: 52px 0; }
            .pr-hero__in { padding: 28px 16px 56px; }
            .pr-hero__txt { padding: 20px 18px; border-radius: 22px; }
            .pr-lead { font-size: 15.5px; }
            .pr-actions .pr-btn { flex: 1 1 auto; }
            .prestation-cover-frame, .pr-visual--empty { border-radius: 22px; aspect-ratio: 4 / 3.4; }
            .pr-stat { padding: 16px; }
            .pr-stat b { font-size: 30px; }
            .pr-cards, .pr-steps, .pr-pillar-grid { grid-template-columns: minmax(0, 1fr); }
            .pr-pillar-main { padding: 24px; border-radius: 22px; }
            .pr-cta { padding: 30px 22px; border-radius: 24px; }
            .pr-cta__actions .pr-btn { flex: 1 1 100%; }
        }
        /* ═══ Maquette « Espace prestataires » (2026-12) ═══ */
        body { background: #fff; }
        .px-in { max-width: 1240px; margin: 0 auto; padding: 0 clamp(16px, 3vw, 28px); }
        .px a:focus-visible, .px button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
        .px :is(.px-ben__ic, .px-card__ic, .px-step__ic, .px-stat__ic, .px-badge, .px-btn) > i,
        .px :is(.px-ben__ic, .px-card__ic, .px-step__ic, .px-stat__ic) i { width: auto; height: auto; margin: 0; border: 0; border-radius: 0; background: none; }
        .px-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 50px; padding: 0 26px; border-radius: 999px; font-size: 16px; font-weight: 700; text-decoration: none; border: 0; cursor: pointer; white-space: nowrap; transition: background .15s ease, color .15s ease; }
        .px-btn--orange { background: #EB6E00; color: #fff; box-shadow: 0 12px 24px -14px rgba(235,110,0,.9); }
        .px-btn--orange:hover { background: #B85600; color: #fff; }
        .px-btn--line { background: #fff; color: #006B3F; border: 2px solid #006B3F; }
        .px-btn--line:hover { background: #E8F3ED; }
        .px-btn--white-line { background: transparent; color: #fff; border: 2px solid #fff; }
        .px-btn--white-line:hover { background: rgba(255,255,255,.12); }

        /* Héros */
        .px-hero { position: relative; overflow: hidden; background: linear-gradient(90deg, #fff 0%, #FBF7F0 45%, #fff 100%); }
        .px-hero__grid { position: relative; display: grid; grid-template-columns: 28% minmax(0, 1fr) 31%; min-height: 470px; }
        .px-hero__woman { position: relative; }
        .px-hero__woman img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: 50% 12%; -webkit-mask-image: linear-gradient(90deg, #000 62%, transparent); mask-image: linear-gradient(90deg, #000 62%, transparent); }
        .px-hero__txt { position: relative; z-index: 2; padding: 36px 10px 92px 24px; }
        .px-badge { display: inline-flex; align-items: center; gap: 10px; height: 38px; padding: 0 18px; border: 2px solid #EB6E00; border-radius: 999px; background: #fff; color: #B85600; font-size: 14px; font-weight: 800; letter-spacing: .03em; text-transform: uppercase; }
        .px-badge i { color: #EB6E00; font-size: 16px; }
        .px-hero h1 { margin: 16px 0 0; font-size: clamp(30px, 1.9vw + 14px, 46px); font-weight: 800; line-height: 1.08; color: #006B3F; letter-spacing: -.01em; }
        .px-hero h1 em { font-style: italic; color: #EB6E00; }
        .px-hero__lead { margin: 14px 0 0; max-width: 560px; font-size: 15.5px; line-height: 1.6; color: #333; }
        .px-hero__btns { display: flex; flex-wrap: wrap; gap: 14px; margin-top: 22px; }
        .px-hero__side { position: relative; }
        .px-hero__side > span, .px-hero__visual { position: absolute; inset: 0; }
        .px-hero__side > .b1 { background: #EB6E00; clip-path: polygon(12% 0, 100% 0, 100% 100%, 0 100%); }
        .px-hero__side > .b2 { background: #fff; clip-path: polygon(14% 0, 100% 0, 100% 100%, 2% 100%); }
        .px-hero__side > .b3 { background: #006B3F; clip-path: polygon(15.5% 0, 100% 0, 100% 100%, 3.5% 100%); }
        .px-hero__visual { clip-path: polygon(17.5% 0, 100% 0, 100% 100%, 5.5% 100%); background: #F4EFE4; overflow: hidden; }
        .px-hero__visual > img { width: 100%; height: 100%; object-fit: cover; object-position: 40% 60%; }
        .px-hero__visual .prestation-cover-frame { position: absolute; inset: 0; aspect-ratio: auto; border: 0; border-radius: 0; }
        .px-hero__visual .pr-slide-card { left: 22%; right: 12px; bottom: 78px; padding: 12px 14px; border-radius: 16px; }
        .px-hero__visual .pr-slide-card b { font-size: 16px; }
        .px-hero__visual .pr-carousel-ui { top: 12px; right: 12px; }

        /* Avantages */
        .px-ben { position: relative; z-index: 3; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: -60px auto 0; padding: 16px 10px; border-radius: 20px; background: #fff; box-shadow: 0 18px 40px -24px rgba(0,0,0,.45); border: 1px solid #EFEFEF; list-style: none; }
        .px-ben li { display: flex; align-items: center; gap: 14px; padding: 6px 18px; border-left: 2px solid #F3C8A0; font-size: 14px; line-height: 1.35; color: #333; }
        .px-ben li:first-child { border-left: 0; }
        .px-ben b { display: block; color: #111; font-weight: 700; }
        .px-ben__ic { flex: none; width: 58px; height: 58px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; }
        .px-ben__ic.is-g { background: #E8F3ED; color: #006B3F; } .px-ben__ic.is-o { background: #FDEBDA; color: #EB6E00; }

        /* Titres de section */
        .px-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 10px 30px; margin: 46px 0 22px; }
        .px-h2 { margin: 0; font-size: clamp(28px, 1.3vw + 18px, 38px); font-weight: 800; color: #006B3F; line-height: 1.1; }
        .px-h2::after { content: none; display: block; width: 58px; height: 5px; margin-top: 8px; border-radius: 99px; background: #EB6E00; }
        .px-head p { margin: 0; font-size: 16.5px; color: #333; }

        /* Cartes prestations */
        .px-cards { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 18px; }
        .px-card { display: flex; flex-direction: column; border-radius: 18px; overflow: hidden; background: #fff; border: 1px solid #ECECEC; box-shadow: 0 14px 30px -22px rgba(0,0,0,.45); text-align: center; }
        .px-card__img { position: relative; aspect-ratio: 16 / 9.5; background: #F4EFE4; }
        .px-card__img img { width: 100%; height: 100%; object-fit: cover; display: block; }
        .px-card__ic { position: absolute; left: 50%; bottom: -30px; width: 60px; height: 60px; margin-left: -30px; border-radius: 999px; border: 4px solid #fff; background: #EB6E00; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; box-shadow: 0 8px 16px -8px rgba(0,0,0,.4); }
        .px-card__body { display: flex; flex: 1; flex-direction: column; align-items: center; padding: 40px 18px 22px; }
        .px-card h3 { margin: 0; font-size: 20px; font-weight: 800; line-height: 1.15; color: #111; }
        .px-card p { margin: 8px 0 0; font-size: 14.5px; line-height: 1.5; color: #333; }
        .px-card__link { margin-top: auto; padding-top: 12px; font-size: 14px; font-weight: 700; color: #B85600; background: none; border: 0; cursor: pointer; }
        .px-card__link:hover { text-decoration: underline; }

        /* Bandeau 4 étapes */
        .px-steps { position: relative; display: grid; grid-template-columns: 370px minmax(0, 1fr); align-items: center; margin-top: 30px; border-radius: 22px; overflow: hidden; background: linear-gradient(100deg, #02542C, #006B3F 60%, #0B6B40); color: #fff; }
        .px-steps__intro { position: relative; display: flex; align-items: center; gap: 4px; min-height: 150px; padding: 14px 10px 14px 0; }
        .px-steps__intro img { width: 118px; height: 118px; object-fit: contain; flex: none; margin: 0 14px 0 18px; padding: 6px; border-radius: 999px; background: #fff; box-shadow: 0 8px 18px -10px rgba(0,0,0,.5); }
        .px-steps__intro h2 { margin: 0; font-size: 23px; font-weight: 800; line-height: 1.15; }
        .px-steps__intro h2 em { display: inline-block; font-style: normal; color: #F7A23B; }
        .px-steps ol { display: flex; align-items: flex-start; justify-content: space-between; gap: 6px; margin: 0; padding: 18px 22px 18px 6px; list-style: none; }
        .px-step { position: relative; flex: 1; text-align: center; }
        .px-step + .px-step::before { content: "›"; position: absolute; left: -10px; top: 18px; font-size: 30px; line-height: 1; color: rgba(255,255,255,.75); }
        .px-step__ic { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 58px; height: 58px; border-radius: 999px; background: #fff; color: #EB6E00; font-size: 25px; }
        .px-step__n { position: absolute; left: -12px; top: 14px; width: 26px; height: 26px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 13px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; border: 2px solid #fff; }
        .px-step b { display: block; margin-top: 8px; font-size: 16px; font-weight: 800; }
        .px-step > span:not(.px-step__ic) { display: block; margin-top: 2px; font-size: 13px; line-height: 1.35; color: rgba(255,255,255,.88); }

        /* Vidéo + pourquoi nous */
        .px-duo { display: grid; grid-template-columns: minmax(0, 1.05fr) minmax(0, 1fr); gap: 18px; margin-top: 26px; }
        .px-video { position: relative; min-height: 300px; border-radius: 20px; overflow: hidden; background: #0B3B26; }
        .px-video iframe, .px-video video, .px-video__poster { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
        .px-video__poster { object-fit: cover; }
        .px-video__play { position: absolute; inset: 0; display: flex; align-items: center; gap: 22px; padding: 0 34px; border: 0; background: linear-gradient(90deg, rgba(0,0,0,.55), rgba(0,0,0,.05)); color: #fff; text-align: left; cursor: pointer; }
        .px-video__play b { font-size: clamp(26px, 1.4vw + 14px, 36px); font-weight: 800; font-style: italic; line-height: 1.1; text-shadow: 0 2px 10px rgba(0,0,0,.4); }
        .px-video__play i { flex: none; width: 72px; height: 72px; border-radius: 999px; background: #E62117; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 28px; padding-left: 5px; box-shadow: 0 10px 24px rgba(0,0,0,.35); }
        .px-video__play:hover i { background: #C4120A; }
        .px-why { position: relative; padding: 24px 26px; border-radius: 20px; overflow: hidden; background: #FBF7F0; border: 1px solid #F0E6D6; }
        .px-why__deco { position: absolute; right: -20px; bottom: -10px; width: 62%; opacity: .2; pointer-events: none; }
        .px-why h2 { position: relative; margin: 0; font-size: 25px; font-weight: 800; line-height: 1.15; color: #111; }
        .px-why h2 em { display: block; font-style: normal; font-size: 30px; color: #EB6E00; text-transform: uppercase; }
        .px-why ul { position: relative; margin: 16px 0 0; padding: 0; list-style: none; }
        .px-why li { display: flex; align-items: center; gap: 12px; padding: 6px 0; font-size: 15px; color: #222; }
        .px-why li i { flex: none; width: 24px; height: 24px; border-radius: 999px; background: #1E9E4A; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; }

        /* Chiffres */
        .px-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin-top: 22px; margin-bottom: 56px; padding: 14px 8px; border-radius: 18px; background: #fff; border: 1px solid #ECECEC; box-shadow: 0 14px 30px -24px rgba(0,0,0,.45); }
        .px-stat { display: flex; align-items: center; justify-content: center; gap: 14px; padding: 6px 12px; border-left: 1px solid #EAEAEA; }
        .px-stat:first-child { border-left: 0; }
        .px-stat__ic { flex: none; width: 54px; height: 54px; border-radius: 999px; background: #FDEBDA; color: #EB6E00; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; }
        .px-stat b { display: block; font-size: 28px; font-weight: 800; line-height: 1; color: #111; }
        .px-stat > span:last-child > span { display: block; margin-top: 3px; font-size: 13.5px; color: #333; }

        /* Appel final */
        .px-cta { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 22px 30px; margin: 28px 0 56px; padding: 26px 30px; border-radius: 22px; background: linear-gradient(100deg, #02542C, #006B3F); color: #fff; }
        .px-cta h2 { margin: 0; font-size: clamp(24px, 1vw + 16px, 30px); font-weight: 800; line-height: 1.15; }
        .px-cta h2 em { font-style: normal; color: #F7A23B; }
        .px-cta p { margin: 0; padding-left: 26px; border-left: 2px solid rgba(255,255,255,.4); font-size: 16px; line-height: 1.5; color: rgba(255,255,255,.92); }
        .px-cta__btns { display: flex; flex-wrap: wrap; gap: 12px; }

        @media (max-width: 1199px) {
            .px-hero__grid { grid-template-columns: 24% minmax(0, 1fr) 27%; }
            .px-ben { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 12px; }
            .px-ben li:nth-child(3) { border-left: 0; }
            .px-cards { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .px-steps { grid-template-columns: minmax(0, 1fr); }
            .px-steps__intro { padding: 14px 20px 0 10px; min-height: 0; }
            .px-steps__intro img { width: 96px; height: 96px; margin-left: 10px; }
            .px-cta { grid-template-columns: minmax(0, 1fr); }
            .px-cta p { padding-left: 0; border-left: 0; }
        }
        @media (max-width: 1023px) {
            .px-hero__grid { grid-template-columns: minmax(0, 1fr); min-height: 0; }
            .px-hero__woman, .px-hero__side { display: none; }
            .px-hero__txt { padding: 30px clamp(16px, 4vw, 28px) 84px; }
            .px-duo { grid-template-columns: minmax(0, 1fr); }
            .px-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 14px; }
            .px-stat:nth-child(3) { border-left: 0; }
        }
        @media (max-width: 639px) {
            .px-ben { grid-template-columns: minmax(0, 1fr); }
            .px-ben li { border-left: 0; padding: 4px 8px; }
            .px-cards { grid-template-columns: minmax(0, 1fr); }
            .px-steps__intro h2 { font-size: 20px; }
            .px-steps ol { flex-direction: column; align-items: stretch; gap: 14px; padding: 16px 20px 22px; }
            .px-step { display: grid; grid-template-columns: 58px minmax(0, 1fr); column-gap: 14px; text-align: left; align-items: center; }
            .px-step + .px-step::before { display: none; }
            .px-step__ic { grid-row: span 2; }
            .px-step b { margin-top: 0; }
            .px-stats { grid-template-columns: minmax(0, 1fr); }
            .px-stat { justify-content: flex-start; border-left: 0; }
            .px-video { min-height: 220px; }
            .px-video__play { padding: 0 20px; gap: 14px; }
            .px-video__play i { width: 56px; height: 56px; font-size: 22px; }
            .px-hero__btns .px-btn { flex: 1 1 100%; }
            .px-cta__btns .px-btn { flex: 1 1 100%; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-354c0e2d.css') }}?v={{ @filemtime(public_path('css/tw-354c0e2d.css')) }}">
</head>
<body class="min-h-screen">
    @include('partials.page-background')
@include('partials.public-top-nav')
@php
    $fmtN = fn ($n) => number_format((int) $n, 0, ',', ' ');
@endphp

{{-- ══ HÉROS (maquette « Espace prestataires ») ══ --}}
@php
    $pxImg = fn (string $f) => asset('images/prestations/'.$f).'?v='.@filemtime(public_path('images/prestations/'.$f));
    $pxDefaults = [
        ['img' => 'reportages.webp', 'icon' => 'fas fa-bed', 'title' => __('Reportages & magazines'), 'text' => __('Mettez en valeur votre établissement.')],
        ['img' => 'referencement.webp', 'icon' => 'fas fa-utensils', 'title' => __('Référencement premium'), 'text' => __('Soyez visible dans notre annuaire touristique et culturel.')],
        ['img' => 'videos.webp', 'icon' => 'fas fa-play', 'title' => __('Réalisation de vidéos'), 'text' => __('Valorisez vos offres avec des vidéos professionnelles et attractives.')],
        ['img' => 'diffusion.webp', 'icon' => 'fas fa-laptop', 'title' => __('Diffusion & visibilité'), 'text' => __('Profitez de notre site, de nos réseaux sociaux et de notre web TV.')],
    ];
    $pxYt = null;
    if ($settings->hasVideo() && $settings->video_source !== 'upload' && preg_match('~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?v=)|youtu\.be/)([\w-]{11})~', (string) $settings->video_embed_src, $m)) {
        $pxYt = $m[1];
    }
@endphp
<div class="px">
<section class="px-hero">
    <div class="px-hero__grid">
        <div class="px-hero__woman" aria-hidden="true"><img src="{{ $pxImg('femme.webp') }}" alt="" width="640" height="800" fetchpriority="high"></div>
        <div class="px-hero__txt reveal">
            <span class="px-badge"><i class="fas fa-handshake" aria-hidden="true"></i>{{ __('Espace prestataires') }}</span>
            <h1>{{ __('Donnez plus de visibilité à votre établissement') }}<br><em>{{ __('en Côte d\'Ivoire') }}</em></h1>
            <p class="px-hero__lead">{{ __('Hôtels, restaurants, agences de voyages, sites touristiques, artisans, organisateurs d\'événements… Rejoignez la plateforme de référence du tourisme, de la culture et du patrimoine ivoiriens.') }}</p>
            <div class="px-hero__btns">
                <a href="{{ route('register') }}" class="px-btn px-btn--orange"><i class="fas fa-handshake" aria-hidden="true"></i>{{ __('Devenir prestataire') }}<i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                <a href="{{ route('plans.public') }}" class="px-btn px-btn--line"><i class="far fa-circle-play" aria-hidden="true"></i>{{ __('Voir nos offres') }}</a>
            </div>
        </div>
        <div class="px-hero__side">
            <span class="b1" aria-hidden="true"></span><span class="b2" aria-hidden="true"></span><span class="b3" aria-hidden="true"></span>
            <div class="px-hero__visual">
                @if($banners->isNotEmpty())
                    <div class="prestation-cover-frame" id="prestation-banner-carousel">
                        @foreach($banners as $i => $banner)
                            <div class="prestation-banner-slide {{ $i === 0 ? '' : 'hidden' }}">
                                @if($banner->image_url)<img src="{{ $banner->image_url }}" alt="{{ $banner->title ?: __('Nos Prestations') }}" @if($i > 0) loading="lazy" @endif>@endif
                                @if($banner->title || $banner->content || $banner->link_url)
                                    <div class="pr-slide-card">
                                        <small>{{ __('Trésors d\'Ivoire') }}</small>
                                        @if($banner->title)<b>{{ $banner->title }}</b>@endif
                                        @if($banner->content)<p>{{ $banner->content }}</p>@endif
                                        @if($banner->link_url)<a href="{{ $banner->link_url }}">{{ $banner->link_label ?: __('Demander un devis') }} →</a>@endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                        @if($banners->count() > 1)
                            <div class="pr-carousel-ui">
                                <div class="prestation-banner-dots">
                                    @foreach($banners as $i => $banner)
                                        <button type="button" class="prestation-banner-dot {{ $i === 0 ? 'is-active' : '' }}" aria-label="{{ __('Bannière :n', ['n' => $i + 1]) }}"></button>
                                    @endforeach
                                </div>
                                <button type="button" class="prestation-banner-arrow" id="prestation-banner-prev" aria-label="{{ __('Bannière précédente') }}">‹</button>
                                <button type="button" class="prestation-banner-arrow" id="prestation-banner-next" aria-label="{{ __('Bannière suivante') }}">›</button>
                            </div>
                        @endif
                    </div>
                @else
                    <img src="{{ $pxImg('lodge.webp') }}" alt="" aria-hidden="true" width="900" height="675">
                @endif
            </div>
        </div>
    </div>
</section>

<div class="px-in">
    <ul class="px-ben reveal" aria-label="{{ __('Vos avantages') }}">
        <li><span class="px-ben__ic is-g"><i class="fas fa-chart-column" aria-hidden="true"></i></span><span><b>{{ __('Plus de visibilité') }}</b>{{ __('au niveau national et international') }}</span></li>
        <li><span class="px-ben__ic is-o"><i class="fas fa-users" aria-hidden="true"></i></span><span><b>{{ __('Une audience qualifiée') }}</b>{{ __('(passionnés de tourisme et de culture)') }}</span></li>
        <li><span class="px-ben__ic is-o"><i class="fas fa-bullseye" aria-hidden="true"></i></span><span><b>{{ __('Un accompagnement') }}</b>{{ __('professionnel et personnalisé') }}</span></li>
        <li><span class="px-ben__ic is-g"><i class="fas fa-shield-halved" aria-hidden="true"></i></span><span><b>{{ __('Une plateforme fiable') }}</b>{{ __('et sécurisée') }}</span></li>
    </ul>

    {{-- Prestations : celles publiées dans l'administration, sinon les 4 prestations de base --}}
    <section id="prestation-items" class="scroll-mt-20" aria-labelledby="px-services-title">
        <div class="px-head">
            <h2 class="px-h2" id="px-services-title">{{ __('Nos prestations') }}</h2>
            <p>{{ __('Des solutions sur mesure pour valoriser votre activité.') }}</p>
        </div>
        <div class="px-cards">
            @if($items->isNotEmpty())
                @foreach($items as $item)
                    @php $fallback = $pxDefaults[$loop->index % 4]; @endphp
                    <article class="px-card reveal">
                        <div class="px-card__img">
                            <img src="{{ $item->image_url ?: $pxImg($fallback['img']) }}" alt="{{ $item->title }}" loading="lazy" decoding="async">
                            <span class="px-card__ic"><i class="{{ $item->icon && str_contains($item->icon, 'fa-') ? $item->icon : $fallback['icon'] }}" aria-hidden="true"></i></span>
                        </div>
                        <div class="px-card__body">
                            <h3>{{ $item->title }}</h3>
                            @if($item->description)<p>{{ $item->description }}</p>@endif
                            @if($item->link_url)
                                <a href="{{ $item->link_url }}" class="px-card__link">{{ $item->link_label ?: __('En savoir plus') }} →</a>
                            @else
                                <button type="button" class="px-card__link" onclick="window.openContactModal && window.openContactModal('devis')">{{ __('Demander un devis') }} →</button>
                            @endif
                        </div>
                    </article>
                @endforeach
            @else
                @foreach($pxDefaults as $d)
                    <article class="px-card reveal">
                        <div class="px-card__img">
                            <img src="{{ $pxImg($d['img']) }}" alt="{{ $d['title'] }}" loading="lazy" decoding="async" width="720" height="450">
                            <span class="px-card__ic"><i class="{{ $d['icon'] }}" aria-hidden="true"></i></span>
                        </div>
                        <div class="px-card__body">
                            <h3>{{ $d['title'] }}</h3>
                            <p>{{ $d['text'] }}</p>
                            <button type="button" class="px-card__link" onclick="window.openContactModal && window.openContactModal('devis')">{{ __('Demander un devis') }} →</button>
                        </div>
                    </article>
                @endforeach
            @endif
        </div>
    </section>

    {{-- Méthode en 4 étapes --}}
    <section class="px-steps reveal" aria-labelledby="px-steps-title">
        <div class="px-steps__intro">
            <img src="{{ $pxImg('lodge.webp') }}" alt="" aria-hidden="true" loading="lazy">
            <h2 id="px-steps-title">{{ __('Un accompagnement') }}<br>{{ __('en') }} <em>{{ __('4 étapes') }}</em></h2>
        </div>
        <ol>
            <li class="px-step"><span class="px-step__ic"><span class="px-step__n">1</span><i class="far fa-file-lines" aria-hidden="true"></i></span><b>{{ __('Votre demande') }}</b><span>{{ __('(décrivez votre besoin)') }}</span></li>
            <li class="px-step"><span class="px-step__ic"><span class="px-step__n">2</span><i class="fas fa-headset" aria-hidden="true"></i></span><b>{{ __('Notre analyse') }}</b><span>{{ __('(étude et proposition)') }}</span></li>
            <li class="px-step"><span class="px-step__ic"><span class="px-step__n">3</span><i class="fas fa-gear" aria-hidden="true"></i></span><b>{{ __('La production') }}</b><span>{{ __('(reportage, fiche, vidéo…)') }}</span></li>
            <li class="px-step"><span class="px-step__ic"><span class="px-step__n">4</span><i class="fas fa-bullhorn" aria-hidden="true"></i></span><b>{{ __('La diffusion') }}</b><span>{{ __('sur nos canaux (site, web TV, réseaux)') }}</span></li>
        </ol>
    </section>

    {{-- Vidéo de présentation + pourquoi nous choisir --}}
    <div class="px-duo">
        <div class="px-video reveal" id="px-video">
            @if($pxYt)
                <img class="px-video__poster" src="https://i.ytimg.com/vi/{{ $pxYt }}/hqdefault.jpg" alt="" loading="lazy">
                <button type="button" class="px-video__play" data-yt="{{ $pxYt }}" aria-label="{{ __('Lire la vidéo de présentation') }}"><b>{{ __('Découvrez') }}<br>{{ __('la Côte d\'Ivoire') }}<br>{{ __('autrement') }}</b><i class="fas fa-play" aria-hidden="true"></i></button>
            @elseif($settings->hasVideo() && $settings->video_source === 'upload')
                <video src="{{ $settings->video_url }}" @if($settings->video_poster_url) poster="{{ $settings->video_poster_url }}" @endif controls preload="none"></video>
            @elseif($settings->hasVideo())
                <iframe src="{{ $settings->video_embed_src }}" title="{{ __('Vidéo de présentation — Nos Prestations') }}" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
            @else
                <img class="px-video__poster" src="{{ $pxImg('lodge.webp') }}" alt="" loading="lazy">
                <a href="{{ route('plans.public') }}" class="px-video__play" style="text-decoration:none"><b>{{ __('Découvrez') }}<br>{{ __('la Côte d\'Ivoire') }}<br>{{ __('autrement') }}</b></a>
            @endif
        </div>
        <section class="px-why reveal" aria-labelledby="px-why-title">
            <img class="px-why__deco" src="{{ asset('images/abonnements/savane.webp') }}" alt="" aria-hidden="true" loading="lazy">
            <h2 id="px-why-title">{{ __('Pourquoi choisir') }} <em>{{ __('Trésors d\'Ivoire ?') }}</em></h2>
            <ul>
                <li><i class="fas fa-check" aria-hidden="true"></i>{{ __('Un média dédié au tourisme, à la culture et au patrimoine') }}</li>
                <li><i class="fas fa-check" aria-hidden="true"></i>{{ __('Une communauté engagée et grandissante') }}</li>
                <li><i class="fas fa-check" aria-hidden="true"></i>{{ __('Des contenus de qualité (articles, photos, vidéos)') }}</li>
                <li><i class="fas fa-check" aria-hidden="true"></i>{{ __('Une mise en relation avec de nouveaux visiteurs') }}</li>
                <li><i class="fas fa-check" aria-hidden="true"></i>{{ __('Un véritable partenaire de votre croissance') }}</li>
            </ul>
        </section>
    </div>

    {{-- Chiffres réels de la plateforme --}}
    <div class="px-stats reveal" aria-label="{{ __('La plateforme en chiffres') }}">
        <div class="px-stat"><span class="px-stat__ic"><i class="fas fa-store" aria-hidden="true"></i></span><span><b>{{ $fmtN($stats['providers']) }}</b><span>{{ __('établissements partenaires') }}</span></span></div>
        <div class="px-stat"><span class="px-stat__ic"><i class="fas fa-city" aria-hidden="true"></i></span><span><b>{{ $fmtN($stats['cities']) }}</b><span>{{ __('villes et destinations') }}</span></span></div>
        <div class="px-stat"><span class="px-stat__ic"><i class="fas fa-location-dot" aria-hidden="true"></i></span><span><b>{{ $fmtN($stats['sites']) }}</b><span>{{ __('sites touristiques référencés') }}</span></span></div>
        <div class="px-stat"><span class="px-stat__ic"><i class="far fa-newspaper" aria-hidden="true"></i></span><span><b>{{ $fmtN($stats['articles']) }}</b><span>{{ __('articles publiés') }}</span></span></div>
    </div>
</div>
</div>

{{-- ══ CATALOGUE INTERACTIF ══ --}}
@if($settings->catalog_enabled && $settings->catalog_file_url)
<section class="pr-sec" style="padding-top: 0">
    <div class="pr-wrap">
        <div class="pr-head reveal">
            <div>
                <p class="pr-label">{{ __('Catalogue') }}</p>
                <h2 class="pr-h2">{{ $settings->catalog_title ?: __('Notre catalogue de prestations') }}</h2>
            </div>
            <a href="{{ $settings->catalog_file_url }}" target="_blank" rel="noopener" class="pr-btn is-line"><x-icon name="upload" />{{ __('Télécharger le PDF') }}</a>
        </div>

        {{--
            Feuilletage interactif ("page qui tourne") rendu avec PDF.js (Mozilla) +
            page-flip (StPageFlip) — deux librairies open-source chargées depuis leurs
            CDN officiels. Dégradation progressive : le lien de téléchargement reste
            affiché tant que le feuilletage n'a pas fini de s'initialiser, et redevient
            visible si le rendu échoue (PDF illisible, script bloqué, etc.).
        --}}
        <div class="text-center">
            <div id="pdf-flipbook-wrap" class="hidden justify-center">
                <div id="pdf-flipbook" data-pdf-url="{{ $settings->catalog_file_url }}"></div>
            </div>
            <div id="pdf-flipbook-loading" class="df-catalog-frame flex flex-col items-center justify-center gap-3 py-16">
                <i class="fas fa-circle-notch fa-spin text-3xl" style="color:#EB6E00"></i>
                <p class="text-sm" style="color:#557466">{{ __('Chargement du feuilletage…') }}</p>
            </div>
            <div id="pdf-flipbook-fallback" class="df-catalog-frame hidden flex-col items-center justify-center gap-4 py-16 text-center px-6">
                <x-icon name="book" class="text-4xl" style="color:#EB6E00" />
                <p class="max-w-md" style="color:#333333">{{ __('Le feuilletage interactif n\'a pas pu se charger. Le catalogue reste disponible en téléchargement.') }}</p>
                <a href="{{ $settings->catalog_file_url }}" target="_blank" rel="noopener" class="pr-btn is-main"><x-icon name="book" />{{ __('Ouvrir le catalogue (PDF)') }}</a>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/page-flip@2.0.7/dist/js/page-flip.browser.js"></script>
        <script type="module">
            (async () => {
                const container = document.getElementById('pdf-flipbook');
                const wrap = document.getElementById('pdf-flipbook-wrap');
                const loading = document.getElementById('pdf-flipbook-loading');
                const fallback = document.getElementById('pdf-flipbook-fallback');
                if (!container) return;

                const showFallback = () => {
                    loading?.remove();
                    fallback?.classList.remove('hidden');
                    fallback?.classList.add('flex');
                };

                try {
                    if (typeof St === 'undefined') throw new Error('page-flip non chargé');

                    const pdfjsLib = await import('https://cdnjs.cloudflare.com/ajax/libs/pdf.js/6.2.108/pdf.min.mjs');
                    pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/6.2.108/pdf.worker.min.mjs';

                    const pdf = await pdfjsLib.getDocument({ url: container.dataset.pdfUrl }).promise;
                    const renderScale = 1.6;
                    const images = [];
                    let baseWidth = 500, baseHeight = 700;

                    for (let i = 1; i <= pdf.numPages; i++) {
                        const page = await pdf.getPage(i);
                        if (i === 1) {
                            const baseViewport = page.getViewport({ scale: 1 });
                            baseWidth = baseViewport.width;
                            baseHeight = baseViewport.height;
                        }
                        const viewport = page.getViewport({ scale: renderScale });
                        const canvas = document.createElement('canvas');
                        canvas.width = viewport.width;
                        canvas.height = viewport.height;
                        await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
                        images.push(canvas.toDataURL('image/jpeg', 0.9));
                    }

                    if (!images.length) throw new Error('PDF vide');

                    loading?.remove();
                    wrap.classList.remove('hidden');
                    wrap.classList.add('flex');

                    const pageFlip = new St.PageFlip(container, {
                        width: baseWidth,
                        height: baseHeight,
                        size: 'stretch',
                        minWidth: 280,
                        maxWidth: 1000,
                        minHeight: 360,
                        maxHeight: 1400,
                        showCover: true,
                        mobileScrollSupport: true,
                        maxShadowOpacity: 0.5,
                    });
                    pageFlip.loadFromImages(images);
                } catch (e) {
                    console.error('Feuilletage catalogue : échec du chargement', e);
                    showFallback();
                }
            })();
        </script>
    </div>
</section>
@endif

{{-- ══ APPEL FINAL ══ --}}
<div class="px">
    <div class="px-in">
        <section class="px-cta reveal" aria-labelledby="px-cta-title">
            <h2 id="px-cta-title">{{ __('Prêt à accueillir') }}<br>{{ __('plus de') }} <em>{{ __('visiteurs ?') }}</em></h2>
            <p>{{ __('Rejoignez dès maintenant le réseau des prestataires de Trésors d\'Ivoire.') }}</p>
            <div class="px-cta__btns">
                <button type="button" class="px-btn px-btn--orange" onclick="window.openContactModal && window.openContactModal('devis')"><i class="fas fa-handshake" aria-hidden="true"></i>{{ __('Demander un devis') }}</button>
                <a href="{{ route('register') }}" class="px-btn px-btn--white-line"><i class="fas fa-user-plus" aria-hidden="true"></i>{{ __('Créer mon compte pro') }}</a>
            </div>
        </section>
    </div>
</div>

@include('partials.homepage-footer')

@if($banners->count() > 1)
<script>
    (function () {
        const section = document.getElementById('prestation-banner-carousel');
        const slides = section.querySelectorAll('.prestation-banner-slide');
        const dots = section.querySelectorAll('.prestation-banner-dot');
        const prev = document.getElementById('prestation-banner-prev');
        const next = document.getElementById('prestation-banner-next');
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        let current = 0;
        let timer = null;

        function goTo(index) {
            slides[current].classList.add('hidden');
            dots[current].classList.remove('is-active');
            current = (index + slides.length) % slides.length;
            slides[current].classList.remove('hidden');
            dots[current].classList.add('is-active');
        }
        function start() { if (!reduce) timer = setInterval(() => goTo(current + 1), 6000); }
        function stop() { clearInterval(timer); }
        function restart() { stop(); start(); }

        dots.forEach((dot, i) => dot.addEventListener('click', () => { goTo(i); restart(); }));
        prev.addEventListener('click', () => { goTo(current - 1); restart(); });
        next.addEventListener('click', () => { goTo(current + 1); restart(); });
        section.addEventListener('mouseenter', stop);
        section.addEventListener('mouseleave', start);
        section.addEventListener('focusin', stop);
        start();
    })();
</script>
@endif
<script>
    document.querySelectorAll('.px-video__play[data-yt]').forEach(btn => btn.addEventListener('click', () => {
        const box = btn.closest('.px-video');
        const f = document.createElement('iframe');
        f.src = 'https://www.youtube.com/embed/' + btn.dataset.yt + '?autoplay=1&rel=0';
        f.title = btn.getAttribute('aria-label');
        f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture';
        f.allowFullscreen = true;
        box.replaceChildren(f);
    }));
</script>
<script>
    const revealEls = document.querySelectorAll('.reveal');
    const revealObs = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                setTimeout(() => entry.target.classList.add('visible'), i * 60);
                revealObs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.06 });
    revealEls.forEach(el => revealObs.observe(el));
</script>
@include('partials.image-protection')
</body>
</html>
