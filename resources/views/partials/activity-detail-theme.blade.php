{{-- Styles des fiches activité et formule de loisirs (maquette « Visite guidée de la Basilique »). --}}
    <style>
        /* ═══ Fiche activité (maquette « Visite guidée de la Basilique ») ═══ */
        body.dx { background: #FFFFFF; }
        .ax { position: relative; font-family: 'Montserrat', sans-serif; color: #111111; }
        .ax * { box-sizing: border-box; }
        /* Icônes nues dans ce bloc (la règle générale du site les met sinon dans une pastille). */
        html body .ax i.ico:not(.ax-tick) { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; color: inherit; }
        html body .ax-where .ico { font-size: 24px !important; } html body .ax-chips .ico { font-size: 28px !important; }
        html body .ax-badge .ico { font-size: 20px !important; } html body .ax-round .ico { font-size: 22px !important; }
        html body .ax-tabs .ico { font-size: 25px !important; } html body .ax-hl h3 .ico { font-size: 24px !important; }
        html body .ax-book__head .ico { font-size: 34px !important; } html body .ax-book .tp-submit .ico { font-size: 24px !important; }
        html body .ax-access li .ico { font-size: 21px !important; } html body .ax-access__btns .ico { font-size: 19px !important; }
        html body .ax-other__dur .ico { font-size: 22px !important; } html body .ax-other__go .ico { font-size: 22px !important; }
        .ax-crumb svg { display: block; width: 19px; height: 19px; }
        html body .ax .ico > svg { width: 1.15em !important; height: 1.15em !important; }
        html body .ax i[class*="fa-"] { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; }
        .ax-wrap { position: relative; max-width: 1280px; margin: 0 auto; padding: 0 32px 56px; }
        .ax-chev { position: absolute; left: 0; width: 46px; pointer-events: none; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='46' height='52' viewBox='0 0 46 52'%3E%3Cpath d='M-6 2 18 26-6 50M12 2l24 24-24 24' fill='none' stroke='%23EB6E00' stroke-width='6'/%3E%3C/svg%3E") repeat-y; }
        .ax > .ax-chev { top: 520px; height: 340px; opacity: .22; }

        /* Héros */
        .ax-hero { position: relative; overflow: hidden; min-height: 452px; background: linear-gradient(90deg, #0A4A2A 0%, #006B3F 52%); color: #fff; }
        .ax-hero .ax-chev { top: 0; bottom: 0; height: auto; opacity: .5; filter: brightness(0) opacity(.28); }
        .ax-hero__photo { position: absolute; top: 0; right: 0; bottom: 0; left: 38%; background-size: cover; background-position: center; }
        .ax-hero__photo::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #04532F 0%, rgba(4,83,47,.86) 9%, rgba(4,83,47,.35) 24%, rgba(4,83,47,0) 40%); }
        .ax-hero__in { position: relative; z-index: 1; max-width: 1280px; margin: 0 auto; padding: 16px 32px 96px; }
        .ax-hero__txt { max-width: 590px; }
        .ax-crumb { width: max-content; max-width: min(92vw, 900px); display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; margin: 0; padding: 0; list-style: none; font-size: 15px; font-weight: 500; }
        .ax-crumb a { color: #fff !important; } .ax-crumb a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .ax-crumb li + li::before { content: '›'; margin-right: 10px; font-size: 18px; opacity: .9; }
        .ax-crumb .ico { font-size: 18px; vertical-align: -3px; }
        .ax-badge { display: inline-flex; align-items: center; gap: 9px; height: 36px; margin-top: 18px; padding: 0 18px; border-radius: 12px; background: #EB6E00; color: #fff; font-size: 14.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .01em; }
        .ax-badge .ico { font-size: 20px; }
        .ax-title { margin: 12px 0 0; font-size: clamp(34px, 2.6vw + 14px, 52px); font-weight: 900; line-height: 1.04; letter-spacing: -.015em; color: #fff !important; }
        .ax-title em { font-style: normal; color: #EB6E00 !important; }
        .ax-where { display: flex; align-items: center; gap: 10px; margin: 16px 0 0; font-size: 18px; font-weight: 700; color: #fff !important; }
        .ax-where a { color: #fff !important; } .ax-where a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .ax-where .ico { font-size: 24px; }
        .ax-chips { display: flex; flex-wrap: wrap; gap: 14px; margin: 18px 0 0; padding: 0; list-style: none; }
        .ax-chips li { display: flex; align-items: center; gap: 14px; min-height: 56px; padding: 6px 22px 6px 16px; border: 2px solid rgba(255,255,255,.9); border-radius: 18px; background: rgba(0,0,0,.08); }
        .ax-chips .ico { font-size: 28px; }
        .ax-chips span { display: flex; flex-direction: column; font-size: 15px; font-weight: 600; line-height: 1.2; }
        .ax-chips b { font-weight: 800; }
        .ax-acts { position: absolute; z-index: 2; top: 16px; right: max(32px, calc(50% - 608px)); display: flex; gap: 12px; }
        .ax-round { display: inline-flex; align-items: center; justify-content: center; width: 52px; height: 52px; border: 0; border-radius: 50%; background: #fff; color: #111111 !important; font-size: 22px; box-shadow: 0 8px 20px -8px rgba(0,0,0,.45); cursor: pointer; transition: transform .2s ease; }
        .ax-round:hover { transform: scale(1.06); } .ax-round.is-on { color: #EB6E00 !important; }
        .ax-round:focus-visible, .ax-tabs a:focus-visible, .ax-other:focus-visible, .ax-thumbs button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        /* Onglets flottants */
        .ax-tabs { position: relative; z-index: 3; display: flex; gap: 4px; max-width: 1140px; margin: -40px 0 0; padding: 8px; overflow-x: auto; scrollbar-width: none; border-radius: 18px; background: #fff; box-shadow: 0 16px 36px -20px rgba(17,17,17,.45); }
        .ax-tabs::-webkit-scrollbar { display: none; }
        .ax-tabs a { flex: 1 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 12px; height: 46px; padding: 0 16px; border-radius: 14px; font-size: 15px; font-weight: 700; color: #111111 !important; white-space: nowrap; transition: background-color .2s ease, color .2s ease; }
        .ax-tabs a .ico { font-size: 25px; color: #006B3F; }
        .ax-tabs a:hover { background: #F0F6F2; }
        .ax-tabs a.is-active { background: #EB6E00; color: #fff !important; box-shadow: 0 8px 18px -10px rgba(235,110,0,.9); }
        .ax-tabs a.is-active .ico { color: #fff; }

        /* Colonnes */
        .ax-grid { display: grid; grid-template-columns: minmax(0, 1fr) 400px; gap: 40px; align-items: start; margin-top: 22px; }
        .ax-main { display: flex; flex-direction: column; gap: 40px; min-width: 0; }
        .ax-sec { scroll-margin-top: 160px; }
        .ax .hx-kicker { display: none; }
        .ax-h2, .ax .tp-h2 { position: relative; margin: 0 0 18px; padding-bottom: 10px; font-size: 30px; font-weight: 800; line-height: 1.15; letter-spacing: -.01em; color: #111111; }
        .ax-h2::after, .ax .tp-h2::after { content: none; position: absolute; left: 0; bottom: 0; width: 64px; height: 5px; border-radius: 3px; background: #EB6E00; }
        .ax-brief { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 28px; align-items: start; }
        .ax-text { margin: 0; font-size: 16.5px; line-height: 1.6; color: #333333; }
        .ax-hl { padding: 18px 22px 20px; border-radius: 18px; background: #FFF3E3; }
        .ax-hl h3 { display: flex; align-items: center; gap: 10px; margin: 0 0 10px; font-size: 21px; font-weight: 800; color: #111111; }
        .ax-hl h3 .ico { font-size: 24px; color: #006B3F; }
        .ax-hl ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 9px; }
        .ax-hl li { display: grid; grid-template-columns: 22px minmax(0, 1fr); gap: 12px; align-items: start; font-size: 15.5px; line-height: 1.35; color: #111111; }
        .ax-hl li small { display: block; font-size: 13px; color: #555555; }
        .ax-tick { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; margin-top: 1px; border-radius: 50%; background: #EB6E00; color: #fff; font-size: 11px; }
        .ax-thumbs { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; margin-top: 26px; scroll-margin-top: 160px; }
        .ax-thumbs button { position: relative; display: block; height: 140px; padding: 0; overflow: hidden; border: 0; border-radius: 14px; cursor: zoom-in; }
        .ax-thumbs img { width: 100%; height: 100%; object-fit: cover; transition: transform .35s ease; }
        .ax-thumbs button:hover img { transform: scale(1.05); }
        .ax-thumbs__more { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; background: rgba(10,74,42,.6); color: #fff; font-size: 24px; font-weight: 800; }

        /* Autres activités */
        .ax-others { display: grid; gap: 14px; }
        .ax-other { display: grid; grid-template-columns: 184px minmax(0, 1fr) auto auto 52px; grid-template-areas: "img body dur price go"; align-items: center; gap: 24px; padding: 8px 16px 8px 8px; border-radius: 18px; background: #fff; color: #111111 !important; box-shadow: 0 12px 30px -20px rgba(17,17,17,.45); border: 1px solid #F0ECE4; transition: transform .2s ease, box-shadow .2s ease; }
        .ax-other:hover { transform: translateY(-2px); box-shadow: 0 18px 34px -20px rgba(17,17,17,.5); }
        .ax-other__img { grid-area: img; display: block; height: 104px; overflow: hidden; border-radius: 12px; background: #E6F0EA; }
        .ax-other__img img { width: 100%; height: 100%; object-fit: cover; }
        .ax-other__body { grid-area: body; min-width: 0; }
        .ax-other__body b { display: block; font-size: 19px; font-weight: 800; line-height: 1.2; }
        .ax-other__body small { display: block; margin-top: 4px; font-size: 14.5px; line-height: 1.4; color: #333333; }
        .ax-other__dur { grid-area: dur; display: inline-flex; align-items: center; gap: 8px; font-size: 15.5px; font-weight: 700; white-space: nowrap; }
        .ax-other__dur .ico { font-size: 22px; }
        .ax-other__price { grid-area: price; padding-left: 24px; border-left: 1px solid #E5E0D6; font-size: 20px; font-weight: 800; color: #006B3F; white-space: nowrap; }
        .ax-other__go { grid-area: go; display: inline-flex; align-items: center; justify-content: center; width: 50px; height: 50px; border-radius: 50%; background: #EB6E00; color: #fff; font-size: 22px; }

        /* Accès */
        .ax-access { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 18px; align-items: center; padding: 20px 22px; border-radius: 18px; background: #F5F9F6; border: 1px solid #E1ECE5; }
        .ax-access ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 10px; font-size: 15.5px; color: #333333; }
        .ax-access li { display: flex; gap: 10px; align-items: flex-start; } .ax-access li .ico { font-size: 21px; color: #006B3F; margin-top: 1px; }
        .ax-access a { color: #006B3F; font-weight: 700; }
        .ax-access__btns { display: flex; flex-direction: column; gap: 8px; }
        .ax-access__btns a { display: inline-flex; align-items: center; justify-content: center; gap: 8px; height: 44px; padding: 0 20px; border-radius: 999px; font-size: 14.5px; font-weight: 800; white-space: nowrap; }
        .ax-access__btns a.is-main { background: #006B3F; color: #fff; } .ax-access__btns a.is-ghost { border: 2px solid #006B3F; color: #006B3F; }

        /* Carte de réservation */
        .ax-side { position: relative; z-index: 2; }
        .ax .ax-book { padding: 0 !important; overflow: hidden; border: 1px solid #ECE7DE !important; border-radius: 24px !important; background: #fff !important; box-shadow: 0 22px 44px -26px rgba(17,17,17,.45) !important; }
        .ax-book__head { display: flex; align-items: center; gap: 16px; margin: 0; padding: 22px 26px; border-radius: 0 0 22px 22px; background: linear-gradient(90deg, #0A4A2A, #0F6A3A); color: #fff; font-size: 22px; font-weight: 800; line-height: 1.2; }
        .ax-book__head .ico { font-size: 34px; color: #F4B860; transform: rotate(-14deg); }
        .ax-book__price { padding: 18px 26px 2px; }
        .ax-book__price small { display: block; font-size: 15.5px; color: #333333; }
        .ax-book__price p { margin: 2px 0 0; font-size: 17px; font-weight: 800; color: #111111; }
        .ax-book__price b { font-size: 38px; font-weight: 900; letter-spacing: -.01em; color: #EB6E00; }
        .ax-book .ox-card__badges { margin-top: 10px; }
        .ax .ax-book .ox-card__body { padding: 10px 26px 26px !important; }
        .ax .ax-book .tp-submit { display: flex; width: 100%; height: 58px; align-items: center; justify-content: center; gap: 10px; border: 0; border-radius: 999px; background: #EB6E00 !important; color: #fff !important; font-size: 19px; font-weight: 800; box-shadow: 0 12px 24px -14px rgba(235,110,0,.95); }
        .ax .ax-book .tp-submit:hover { background: #D46200 !important; }
        .ax .ax-book .tp-submit .ico { font-size: 24px; }
        .ti-place-toast { position: fixed; left: 50%; bottom: 28px; z-index: 90; transform: translateX(-50%); padding: 12px 20px; border-radius: 999px; background: #111111; color: #fff; font-size: 14px; font-weight: 600; box-shadow: 0 12px 30px -12px rgba(0,0,0,.5); }

        @media (max-width: 1100px) {
            .ax-grid { grid-template-columns: minmax(0, 1fr) 360px; gap: 28px; }
            .ax-other { grid-template-columns: 132px minmax(0, 1fr) auto 46px; grid-template-areas: "img body price go"; gap: 16px; }
            .ax-other__dur { display: none; } .ax-other__go { width: 46px; height: 46px; }
        }
        @media (max-width: 1023px) {
            .ax-grid { grid-template-columns: minmax(0, 1fr); }
            .ax-side { max-width: 560px; }
        }
        @media (max-width: 760px) {
            .ax-hero { min-height: 0; }
            .ax-hero__photo { left: 0; }
            .ax-hero__photo::before { background: linear-gradient(0deg, rgba(4,83,47,.97) 38%, rgba(4,83,47,.55) 70%, rgba(4,83,47,.25)); }
            .ax-hero__in { padding: 84px 18px 76px; }
            .ax-acts { top: 14px; right: 18px; } .ax-round { width: 44px; height: 44px; font-size: 19px; }
            .ax-crumb { font-size: 13.5px; }
            .ax-where { font-size: 16px; }
            .ax-chips { gap: 10px; } .ax-chips li { min-height: 50px; padding: 5px 14px 5px 12px; } .ax-chips span { font-size: 13.5px; }
            .ax-wrap { padding: 0 16px 48px; }
            .ax-tabs { margin-top: -34px; } .ax-tabs a { flex: none; padding: 0 16px; font-size: 14.5px; }
            .ax-brief { grid-template-columns: minmax(0, 1fr); }
            .ax-h2, .ax .tp-h2 { font-size: 25px; }
            .ax-thumbs { grid-template-columns: repeat(2, minmax(0, 1fr)); } .ax-thumbs button { height: 120px; }
            .ax-other { grid-template-columns: 92px minmax(0, 1fr) 42px; grid-template-areas: "img body go" "img price go"; gap: 4px 14px; }
            .ax-other__img { height: 84px; } .ax-other__body b { font-size: 16px; } .ax-other__body small { display: none; }
            .ax-other__price { padding-left: 0; border: 0; font-size: 16px; } .ax-other__go { width: 42px; height: 42px; font-size: 19px; }
            .ax-access { grid-template-columns: minmax(0, 1fr); }
            .ax > .ax-chev { display: none; }
        }
        @media (prefers-reduced-motion: reduce) { .ax-thumbs img, .ax-other, .ax-round, .ax-tabs a { transition: none; } }
    </style>
