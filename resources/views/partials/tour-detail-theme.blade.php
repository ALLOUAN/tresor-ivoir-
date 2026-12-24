{{-- Fiche circuit d'agence (maquette « Circuit découverte d'Abidjan ») : présentation seule. --}}
<style>
    .cx { box-sizing: border-box; font-family: 'Montserrat', sans-serif; color: #111111; }
    .cx *, .cx *::before, .cx *::after { box-sizing: border-box; }
    /* Icônes nues (la règle générale du site les met sinon dans une pastille). */
    html body .cx i[class*="fa-"] { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; }
    /* Couleurs d'icônes propres à la maquette (le thème du site les passe sinon toutes en orange). */
    html body .cx .cx-list i.is-ok { color: #1E9C55 !important; }
    html body .cx .cx-list i.is-no { color: #E53935 !important; }
    html body .cx .cx-list i.is-or, html body .cx .cx-meta i, html body .cx .cx-other__meta i { color: #EB6E00 !important; }
    html body .cx .cx-list i.is-gr, html body .cx .cx-tabs a:not(.is-active) i, html body .cx .cx-tiles li:nth-child(even) i { color: #006B3F !important; }
    html body .cx .cx-tiles li:nth-child(odd) i { color: #EB6E00 !important; }
    html body .cx .cx-tabs a.is-active i, html body .cx .cx-other__go i { color: #fff !important; }
    html body .cx .cx-card__h i { width: 30px !important; height: 30px !important; display: inline-flex !important; align-items: center; justify-content: center; border-radius: 8px !important; background: #EB6E00 !important; color: #fff !important; font-size: 14px; }
    html body .cx .cx-round { background: #fff !important; color: #111111 !important; }
    html body .cx .cx-round:hover { background: #EB6E00 !important; color: #fff !important; }
    html body .cx .cx-round i { color: inherit !important; }
    .cx-wrap { max-width: 1240px; margin: 0 auto; padding: 0 20px; }
    .cx a { text-decoration: none; }
    .cx button { font-family: inherit; }
    .cx :focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

    /* ── En-tête ── */
    .cx-hero { position: relative; overflow: hidden; background: #00552F; color: #fff; }
    .cx-hero__photo { position: absolute; top: 0; right: 0; bottom: 0; width: 62%; background-size: cover; background-position: center; }
    .cx-hero__photo::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #00552F 0%, rgba(0,85,47,.85) 14%, rgba(0,85,47,.3) 38%, rgba(0,85,47,0) 58%), linear-gradient(0deg, rgba(0,60,33,.75) 0%, rgba(0,60,33,0) 40%); }
    .cx-hero__in { position: relative; z-index: 1; padding-top: 18px; padding-bottom: 26px; }
    .cx-hero__txt { max-width: 720px; }
    .cx-crumb { display: flex; flex-wrap: wrap; align-items: center; gap: 6px 10px; margin: 0; font-size: 14px; color: #fff; }
    .cx-crumb a { color: #fff !important; }
    .cx-crumb a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .cx-crumb > i { font-size: 10px; opacity: .8; }
    .cx-crumb strong { font-weight: 700; color: #fff; }
    .cx-type { display: inline-flex; align-items: center; gap: 9px; height: 34px; margin-top: 16px; padding: 0 16px; border-radius: 10px; background: #EB6E00; color: #fff; font-size: 15px; font-weight: 800; text-transform: uppercase; letter-spacing: .02em; }
    .cx-title { margin: 12px 0 0; font-size: clamp(34px, 3vw + 12px, 54px); font-weight: 800; line-height: 1.05; letter-spacing: -.02em; color: #fff !important; }
    .cx-title em { font-style: normal; color: #EB6E00 !important; }
    .cx-lead { margin: 14px 0 0; max-width: 46ch; font-size: 17px; line-height: 1.45; color: #fff !important; }
    .cx-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 0; margin: 16px 0 0; padding: 0; list-style: none; font-size: 15px; font-weight: 600; color: #fff; }
    .cx-meta li { display: inline-flex; align-items: center; gap: 8px; }
    .cx-meta li + li { margin-left: 14px; padding-left: 14px; border-left: 1.5px solid rgba(255,255,255,.5); }
    .cx-meta i { color: #EB6E00; font-size: 17px; }
    .cx-meta a { color: #fff !important; }
    .cx-meta a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .cx-actions { position: absolute; top: 18px; right: 20px; z-index: 2; display: flex; gap: 12px; }
    .cx-round { width: 46px; height: 46px; display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 999px; background: #fff; color: #111111; font-size: 17px; box-shadow: 0 6px 16px rgba(0,0,0,.25); cursor: pointer; }
    .cx-round:hover { background: #EB6E00; color: #fff; }
    .cx-mcta { display: none; }

    .cx-strip { position: relative; margin-top: 24px; }
    .cx-strip__track { display: flex; gap: 12px; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; scrollbar-width: none; padding: 2px; }
    .cx-strip__track::-webkit-scrollbar { display: none; }
    .cx-strip__item { flex: 0 0 calc((100% - 36px) / 4); height: 116px; padding: 0; overflow: hidden; border: 3px solid #fff; border-radius: 14px; background: #E6F0EA; scroll-snap-align: start; cursor: zoom-in; }
    .cx-strip__item img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .3s ease; }
    .cx-strip__item:hover img { transform: scale(1.05); }
    .cx-strip__nav { position: absolute; top: 50%; z-index: 2; width: 42px; height: 42px; margin-top: -21px; display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 999px; background: #fff; color: #111111; font-size: 15px; box-shadow: 0 4px 14px rgba(0,0,0,.3); cursor: pointer; }
    .cx-strip__nav:hover { background: #EB6E00; color: #fff; }
    .cx-strip__nav.is-prev { left: -12px; } .cx-strip__nav.is-next { right: -12px; }

    /* ── Corps ── */
    .cx-body { display: grid; grid-template-columns: minmax(0, 1fr) 380px; gap: 32px; align-items: start; padding-top: 22px; padding-bottom: 20px; }
    .cx-main > section { margin-top: 34px; scroll-margin-top: 110px; }
    .cx-tabs { display: flex; gap: 4px; padding: 6px; border-radius: 16px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 8px 24px -14px rgba(0,40,20,.3); overflow-x: auto; scrollbar-width: none; }
    .cx-tabs::-webkit-scrollbar { display: none; }
    .cx-tabs a { flex: 1 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 9px; min-height: 44px; padding: 0 18px; border-radius: 11px; color: #111111 !important; font-size: 15px; font-weight: 700; white-space: nowrap; }
    .cx-tabs a i { color: #006B3F; font-size: 17px; }
    .cx-tabs a:hover { background: #F3F7F4; }
    .cx-tabs a.is-active { background: #EB6E00; color: #fff !important; box-shadow: 0 6px 14px -6px rgba(235,110,0,.7); }
    .cx-tabs a.is-active i { color: #fff; }

    .cx-h2 { position: relative; margin: 0 0 22px; padding-bottom: 12px; font-size: 26px; font-weight: 800; line-height: 1.2; color: #006B3F !important; }
    .cx-h2::after { content: none; position: absolute; left: 0; bottom: 0; width: 48px; height: 4px; border-radius: 4px; background: #EB6E00; }
    .cx-text { margin: 0; max-width: 62ch; font-size: 15.5px; line-height: 1.6; color: #333333; white-space: pre-line; }
    .cx-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(118px, 1fr)); gap: 12px; margin: 20px 0 0; padding: 0; list-style: none; }
    .cx-tiles li { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; min-height: 92px; padding: 12px 10px; border-radius: 14px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 6px 18px -12px rgba(0,40,20,.35); text-align: center; font-size: 13.5px; font-weight: 700; line-height: 1.25; color: #111111; }
    .cx-tiles li i { color: #006B3F; font-size: 24px; }
    .cx-tiles li:nth-child(odd) i { color: #EB6E00; }

    .cx-sub { margin: -6px 0 16px; font-size: 17px; font-weight: 800; color: #111111; }
    .cx-time { position: relative; margin: 0; padding: 0; list-style: none; }
    .cx-time::before { content: ''; position: absolute; left: 7px; top: 14px; bottom: 14px; width: 2.5px; border-radius: 2px; background: #EB6E00; }
    .cx-time > li { position: relative; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: start; gap: 16px; padding: 0 0 22px 30px; }
    .cx-time > li:last-child { padding-bottom: 0; }
    .cx-time > li::before { content: ''; position: absolute; left: 0; top: 9px; width: 17px; height: 17px; border-radius: 999px; background: #EB6E00; box-shadow: 0 0 0 4px #FDEFE3; }
    .cx-time__badge { min-width: 70px; padding: 6px 12px; border-radius: 10px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 4px 12px -8px rgba(0,40,20,.4); text-align: center; font-size: 14px; font-weight: 800; color: #111111; white-space: nowrap; }
    .cx-time__title { margin: 2px 0 0; font-size: 16px; font-weight: 800; color: #111111 !important; }
    .cx-time__text { margin: 4px 0 0; font-size: 14px; line-height: 1.5; color: #333333; white-space: pre-line; }
    .cx-time__tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .cx-time__tags span { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; background: #FDEFE3; color: #B85600; font-size: 12.5px; font-weight: 700; }
    .cx-time__img { width: 104px; height: 60px; padding: 0; overflow: hidden; border: 0; border-radius: 10px; background: #E6F0EA; cursor: zoom-in; box-shadow: 0 4px 12px -6px rgba(0,0,0,.4); }
    .cx-time__img img { width: 100%; height: 100%; object-fit: cover; display: block; }

    .cx-deps { display: grid; gap: 10px; }
    .cx-dep { display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: 14px; padding: 10px 16px 10px 10px; border-radius: 16px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 6px 18px -12px rgba(0,40,20,.35); }
    .cx-dep.is-full { opacity: .6; }
    .cx-dep__date { width: 58px; padding: 6px 0; border-radius: 12px; background: #006B3F; color: #fff; text-align: center; line-height: 1.1; }
    .cx-dep__date b { display: block; font-size: 21px; font-weight: 800; }
    .cx-dep__date small { font-size: 11.5px; font-weight: 700; text-transform: uppercase; }
    .cx-dep__info strong { font-size: 15px; font-weight: 800; color: #111111; }
    .cx-dep__price { font-size: 17px; font-weight: 800; color: #EB6E00; text-align: right; white-space: nowrap; }
    .cx-dep__price small { display: block; font-size: 11.5px; font-weight: 600; color: #333333; }

    /* ── Colonne de droite ── */
    .cx-side { display: grid; gap: 22px; }
    .cx-book { overflow: hidden; border-radius: 22px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 16px 40px -18px rgba(0,40,20,.4); scroll-margin-top: 100px; }
    .cx-book__head { padding: 18px 26px 20px; border-radius: 22px 22px 22px 0; background: #00552F; color: #fff; }
    .cx-book__head small { display: block; font-size: 14px; }
    .cx-book__head strong { font-size: 34px; font-weight: 800; letter-spacing: -.01em; line-height: 1.15; }
    .cx-book__head span { font-size: 17px; font-weight: 600; }
    .cx-book__body { padding: 20px 18px 20px; }
    .cx-book__h { margin: 0 0 6px; font-size: 20px; font-weight: 800; color: #006B3F !important; }
    .cx-book .tp-label { display: block; margin: 14px 0 6px; font-size: 13px; font-weight: 700; color: #111111; }
    .cx-book .tp-select, .cx-book .tp-input { width: 100%; min-height: 48px; padding: 0 14px; border: 1.5px solid #D9DED9; border-radius: 12px; background-color: #fff; font-size: 14.5px; color: #111111; }
    .cx-book .tp-select:focus, .cx-book .tp-input:focus { border-color: #EB6E00; outline: none; box-shadow: 0 0 0 3px rgba(235,110,0,.18); }
    .cx-book .tp-step { border: 1.5px solid #D9DED9; border-radius: 12px; }
    .cx-book .tp-choice label { border-radius: 12px; }
    .cx-book .tp-submit { width: 100%; min-height: 52px; margin-top: 16px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 16px; font-weight: 800; box-shadow: 0 10px 20px -10px rgba(235,110,0,.85); cursor: pointer; }
    .cx-book .tp-submit:hover { background: #B85600; }
    .cx-book .tp-note { font-size: 13px; color: #333333; }

    .cx-card { padding: 4px 0 0; }
    .cx-card__h { display: flex; align-items: center; gap: 10px; margin: 0 0 10px; font-size: 19px; font-weight: 800; color: #006B3F !important; }
    .cx-card__h i { width: 30px !important; height: 30px !important; display: inline-flex !important; align-items: center; justify-content: center; border-radius: 8px !important; background: #EB6E00 !important; color: #fff; font-size: 14px; }
    .cx-box { padding: 14px 16px; border-radius: 16px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 8px 22px -14px rgba(0,40,20,.35); }
    .cx-box--warm { background: linear-gradient(180deg, #fff 0%, #FFF8F1 100%); }
    .cx-box h4 { margin: 0 0 6px; font-size: 13px; font-weight: 800; text-transform: uppercase; letter-spacing: .03em; }
    .cx-list { display: grid; gap: 6px; margin: 0; padding: 0; list-style: none; font-size: 14px; line-height: 1.4; color: #111111; }
    .cx-list li { display: flex; align-items: flex-start; gap: 10px; }
    .cx-list li > i { flex: none; margin-top: 2px; font-size: 16px; }
    .cx-list small { color: #333333; }
    .cx-sep { height: 1.5px; margin: 12px 0; background: #ECEFEC; }
    .cx-pay { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; }
    .cx-pay > div + div { padding-top: 12px; border-top: 1.5px solid #ECEFEC; }
    .cx-pay .cx-list { font-size: 13.5px; }
    .cx-foot-note { margin: 12px 0 0; padding-top: 10px; border-top: 1.5px solid #ECEFEC; font-size: 12.5px; line-height: 1.45; color: #333333; }

    /* ── Autres circuits ── */
    .cx-others { padding-top: 26px; padding-bottom: 48px; }
    .cx-others__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 22px; }
    .cx-other { display: grid; grid-template-columns: 170px minmax(0, 1fr) auto; align-items: center; gap: 16px; padding: 8px 18px 8px 8px; border-radius: 18px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 10px 28px -16px rgba(0,40,20,.35); color: #111111 !important; transition: transform .2s ease, box-shadow .2s ease; }
    .cx-other:hover { transform: translateY(-2px); box-shadow: 0 16px 34px -16px rgba(0,40,20,.45); }
    .cx-other__img { height: 104px; overflow: hidden; border-radius: 13px; background: #E6F0EA; display: flex; align-items: center; justify-content: center; color: #557466; font-size: 28px; }
    .cx-other__img img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .cx-other__name { margin: 0; font-size: 18px; font-weight: 800; line-height: 1.25; color: #111111 !important; }
    .cx-other__meta { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 0; margin: 8px 0 0; font-size: 13.5px; color: #333333; }
    .cx-other__meta span { display: inline-flex; align-items: center; gap: 7px; }
    .cx-other__meta span + span { margin-left: 10px; padding-left: 10px; border-left: 1.5px solid #D9DED9; }
    .cx-other__meta i { color: #EB6E00; }
    .cx-other__price { margin: 8px 0 0; font-size: 14px; color: #333333; }
    .cx-other__price b { font-size: 24px; font-weight: 800; color: #EB6E00; }
    .cx-other__go { width: 40px; height: 40px; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 15px; }

    @media (max-width: 1100px) {
        .cx-body { grid-template-columns: minmax(0, 1fr) 340px; gap: 24px; }
        .cx-others__grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 1023px) {
        .cx-body { grid-template-columns: minmax(0, 1fr); }
        .cx-hero__photo { width: 75%; opacity: .38; }
        .cx-strip__item { flex-basis: calc((100% - 24px) / 3); }
        .cx-tabs a { flex: 0 0 auto; }
        .cx-mcta { display: inline-flex; align-items: center; gap: 8px; margin-top: 18px; padding: 12px 20px; border-radius: 999px; background: #EB6E00; color: #fff !important; font-size: 14px; font-weight: 800; }
    }
    @media (max-width: 639px) {
        .cx-wrap { padding: 0 16px; }
        .cx-hero { display: flex; flex-direction: column; }
        .cx-hero__photo { position: relative; order: -1; width: 100%; height: 210px; opacity: 1; }
        .cx-hero__photo::before { background: linear-gradient(0deg, #00552F 0%, rgba(0,85,47,0) 55%); }
        .cx-hero__in { padding-top: 0; margin-top: -30px; }
        .cx-actions { top: 14px; right: 14px; }
        .cx-round { width: 40px; height: 40px; font-size: 15px; }
        .cx-crumb { font-size: 12.5px; }
        .cx-lead { font-size: 15.5px; }
        .cx-meta { flex-direction: column; align-items: flex-start; font-size: 14px; }
        .cx-meta li + li { margin-left: 0; padding-left: 0; border-left: 0; }
        .cx-strip__item { flex-basis: calc((100% - 12px) / 2); height: 96px; }
        .cx-strip__nav { display: none; }
        .cx-h2 { font-size: 22px; }
        .cx-time > li { grid-template-columns: minmax(0, 1fr); gap: 8px; padding-left: 28px; }
        .cx-time__badge { justify-self: start; }
        .cx-time__img { width: 100%; height: 140px; }
        .cx-dep { grid-template-columns: auto minmax(0, 1fr); }
        .cx-dep__price { grid-column: 1 / -1; text-align: left; }
        .cx-book__head strong { font-size: 28px; }
        .cx-other { grid-template-columns: 110px minmax(0, 1fr); padding-right: 12px; }
        .cx-other__img { height: 110px; }
        .cx-other__go { display: none; }
        .cx-other__name { font-size: 16px; }
        .cx-other__price b { font-size: 20px; }
    }
</style>
