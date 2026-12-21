{{--
    « Autour de moi, maintenant » : liste + carte des lieux proches et ouverts (route nearby.places).
    Utilisé par la page /autour-de-moi et par l'accueil.
    Paramètres : $embedded (bool) — dans une page plus large (accueil) : titre h2, carte de hauteur fixe,
    bascule liste/carte intégrée à la section, carte Google chargée seulement à l'approche de la section.
    $cities (facultatif) — villes avec coordonnées ; à défaut, lues dans le catalogue.
--}}
@php
    $nbEmbedded = ! empty($embedded);
    $cities = $cities ?? collect(app(\App\Services\Ai\Catalog::class)->cities())->filter(fn ($c) => ! empty($c['lat']) && ! empty($c['lng']))->values();
    $filters = ['all' => ['widget', 'Tout'], 'eat' => ['chef-hat', 'Manger'], 'sleep' => ['bed', 'Dormir'], 'visit' => ['masks', 'Visiter'], 'leisure' => ['ferris-wheel', 'Se divertir'], 'move' => ['bus', 'Se déplacer']];
    $quickCities = collect($cities)->take(6);

    // Modèle « bandeau + carte » (déc. 2026) : icônes pleines dessinées pour la page (le jeu Solar du site
    // n'a ni couverts, ni note de musique, ni plein écran, ni zoom). Une icône par famille de lieux.
    $nbSvg = fn (string $body, bool $stroke = false) => '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"'
        .($stroke ? ' fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"' : ' fill="currentColor" fill-rule="evenodd"').'>'.$body.'</svg>';
    $nbIco = [
        'all' => $nbSvg('<rect x="3.2" y="3.2" width="7.3" height="7.3" rx="2.4"/><rect x="13.5" y="3.2" width="7.3" height="7.3" rx="2.4"/><rect x="3.2" y="13.5" width="7.3" height="7.3" rx="2.4"/><rect x="13.5" y="13.5" width="7.3" height="7.3" rx="2.4"/>', true),
        'eat' => $nbSvg('<path d="M4.6 2.6a.9.9 0 0 1 1.8 0v4.6h1.2V2.6a.9.9 0 0 1 1.8 0v4.6h1.2V2.6a.9.9 0 0 1 1.8 0v5.6a3.7 3.7 0 0 1-2.9 3.6v9a1.6 1.6 0 0 1-3.2 0v-9a3.7 3.7 0 0 1-2.9-3.6V2.6z"/><path d="M18.3 2.2c.8-.4 1.6.1 1.6 1V21a1.6 1.6 0 0 1-3.2 0v-7.4h-2.2V9.4c0-3.3 1.3-6 3.8-7.2z"/>'),
        'sleep' => $nbSvg('<path d="M2.5 5.6a1.2 1.2 0 0 1 2.4 0v6.6h16a2.6 2.6 0 0 1 2.6 2.6v4.6a1.2 1.2 0 0 1-2.4 0v-1.4H4.9v1.4a1.2 1.2 0 0 1-2.4 0V5.6z"/><circle cx="7.6" cy="9.4" r="2.2"/><path d="M11.2 7.6h7.1a3 3 0 0 1 3 3v.6H11.2V7.6z"/>'),
        'visit' => $nbSvg('<path d="M8.7 3.8h6.6c.5 0 1 .3 1.2.7l1 1.8H20a2.6 2.6 0 0 1 2.6 2.6v8.9A2.6 2.6 0 0 1 20 20.4H4a2.6 2.6 0 0 1-2.6-2.6V8.9A2.6 2.6 0 0 1 4 6.3h2.5l1-1.8c.2-.4.7-.7 1.2-.7zM12 8.6a4.1 4.1 0 1 0 0 8.2 4.1 4.1 0 0 0 0-8.2zm0 2.2a1.9 1.9 0 1 1 0 3.8 1.9 1.9 0 0 1 0-3.8z"/>'),
        'leisure' => $nbSvg('<path d="M20.6 2.9v12.6a3.3 3.3 0 1 1-2.2-3.1V7.6l-8.6 1.9v8.4a3.3 3.3 0 1 1-2.2-3.1V5.4c0-.5.4-1 .9-1.1l10.9-2.4c.6-.1 1.2.4 1.2 1z"/>'),
        'move' => $nbSvg('<path d="M6.3 2.4h11.4a3.2 3.2 0 0 1 3.2 3.2v11.6c0 .7-.4 1.2-1 1.5v1.8a1.3 1.3 0 0 1-2.6 0v-1.4H6.7v1.4a1.3 1.3 0 0 1-2.6 0v-1.8c-.6-.3-1-.8-1-1.5V5.6a3.2 3.2 0 0 1 3.2-3.2zM5.6 6.6v5.2h12.8V6.6H5.6zm1.9 7.6a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8zm9 0a1.4 1.4 0 1 0 0 2.8 1.4 1.4 0 0 0 0-2.8zM8.8 3.9a.8.8 0 0 0 0 1.6h6.4a.8.8 0 0 0 0-1.6H8.8z"/>'),
        'pin' => $nbSvg('<path d="M12 1.8a7.7 7.7 0 0 0-7.7 7.7c0 5.5 6.2 11.7 7 12.4.4.4 1 .4 1.4 0 .8-.7 7-6.9 7-12.4A7.7 7.7 0 0 0 12 1.8zm0 4.8a2.9 2.9 0 1 1 0 5.8 2.9 2.9 0 0 1 0-5.8z"/>'),
        'map' => $nbSvg('<path d="M3 6.6l6-2.2 6 2.2 6-2.2v13l-6 2.2-6-2.2-6 2.2v-13zM9 4.4v13M15 6.6v13"/>', true),
        'list' => $nbSvg('<path d="M9 6h11.5M9 12h11.5M9 18h11.5"/><circle cx="4.3" cy="6" r=".6"/><circle cx="4.3" cy="12" r=".6"/><circle cx="4.3" cy="18" r=".6"/>', true),
        'full' => $nbSvg('<path d="M3.8 9V5a1.2 1.2 0 0 1 1.2-1.2h4M15 3.8h4A1.2 1.2 0 0 1 20.2 5v4M20.2 15v4a1.2 1.2 0 0 1-1.2 1.2h-4M9 20.2H5A1.2 1.2 0 0 1 3.8 19v-4"/>', true),
        'target' => $nbSvg('<circle cx="12" cy="12" r="6.6"/><circle cx="12" cy="12" r="2.2" fill="currentColor"/><path d="M12 1.8v3.6M12 18.6v3.6M1.8 12h3.6M18.6 12h3.6"/>', true),
        'plus' => $nbSvg('<path d="M12 5v14M5 12h14"/>', true),
        'minus' => $nbSvg('<path d="M5 12h14"/>', true),
        'send' => $nbSvg('<path d="M21.3 2.7c.5-.2 1 .3.8.8l-7.7 18c-.3.7-1.3.6-1.5-.1l-1.8-7.1-7.1-1.8c-.7-.2-.8-1.2-.1-1.5l17.4-8.3z"/>'),
        'chev' => $nbSvg('<path d="M9 5.5l6.5 6.5L9 18.5"/>', true),
        'chev-down' => $nbSvg('<path d="M5.5 9l6.5 6.5L18.5 9"/>', true),
    ];
    // Vignettes des villes rapides (photos du site) ; une photo introuvable laisse place à un repère.
    $cityThumbs = \Illuminate\Support\Facades\DB::table('tourist_cities')->whereIn('id', $quickCities->pluck('id'))->pluck('thumbnail', 'id');
    // Statue détourée facultative à gauche du bandeau : déposer public/images/nearby/statue.png.
    $nbStatue = is_file(public_path('images/nearby/statue.png'));
@endphp
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Kaushan+Script&display=swap">
<style>
    /* « Autour de moi » : liste + carte côte à côte, façon application de cartes. Aplats, ombre au survol. */
    .nb { max-width: 1440px; margin: 0 auto; padding: 22px 20px 40px; font-family: 'Montserrat', sans-serif; color: #111111; }
    .nb-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 14px 24px; margin-bottom: 16px; }
    .nb-live { display: inline-flex; align-items: center; gap: 8px; margin: 0 0 8px; padding: 5px 12px 5px 8px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; }
    .nb-live__dot { width: 8px; height: 8px; border-radius: 999px; background: #006B3F; animation: nb-pulse 1.8s ease-out infinite; }
    @keyframes nb-pulse { 0% { box-shadow: 0 0 0 0 rgba(0,107,63,.5); } 100% { box-shadow: 0 0 0 9px rgba(0,107,63,0); } }
    .nb-title { margin: 0; font-family: 'Montserrat', serif; font-size: clamp(30px, 2.4vw + 16px, 46px); font-weight: 700; line-height: 1.05; letter-spacing: -.01em; color: #111111; }
    .nb-sub { margin: 8px 0 0; font-size: 15px; color: #333333; }

    /* Barre de recherche unifiée */
    .nb-bar { display: flex; align-items: center; gap: 6px; padding: 6px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; }
    .nb-locate { display: inline-flex; align-items: center; gap: 8px; height: 46px; padding: 0 18px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 14px; font-weight: 700; cursor: pointer; white-space: nowrap; transition: background .15s ease; }
    .nb-locate:hover { background: #B85600; }
    .nb-locate i { font-size: 18px; }
    .nb-city { position: relative; display: flex; align-items: center; gap: 8px; height: 46px; padding: 0 6px 0 14px; color: #557466; }
    .nb-city i { font-size: 17px; color: #EB6E00; }
    .nb-city select { height: 100%; min-width: 0; max-width: 220px; border: 0; background: transparent; font-size: 14px; font-weight: 600; color: #111111; cursor: pointer; }
    .nb-city select:focus { outline: 0; }
    .nb-bar:focus-within { border-color: #EB6E00; }

    /* Filtres */
    .nb-tools { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 14px; margin-bottom: 16px; }
    .nb-chips { display: flex; gap: 6px; overflow-x: auto; scrollbar-width: none; padding: 2px; }
    .nb-chips::-webkit-scrollbar { display: none; }
    .nb-chip { flex: none; display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 15px 0 11px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; color: #333333; font-size: 14px; font-weight: 600; cursor: pointer; transition: border-color .15s ease, background .15s ease, color .15s ease; }
    .nb-chip i { font-size: 18px; color: #EB6E00; }
    .nb-chip:hover { border-color: #EB6E00; }
    .nb-chip[aria-pressed="true"] { background: #EB6E00; border-color: #EB6E00; color: #fff; }
    .nb-chip[aria-pressed="true"] i { color: #fff; }
    .nb-chip:focus-visible, .nb-seg button:focus-visible, .nb-locate:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    .nb-right { display: flex; align-items: center; gap: 12px; margin-left: auto; }
    .nb-seg { display: inline-flex; padding: 4px; border-radius: 999px; background: #C3DACD; }
    .nb-seg button { height: 34px; padding: 0 12px; border: 0; border-radius: 999px; background: transparent; font-size: 13px; font-weight: 700; color: #333333; cursor: pointer; }
    .nb-seg button[aria-pressed="true"] { background: #EB6E00; color: #fff; }
    .nb-open { display: inline-flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 700; color: #111111; cursor: pointer; white-space: nowrap; }
    .nb-switch { width: 44px; height: 26px; border-radius: 999px; background: #8AA99B; position: relative; transition: background .2s; }
    .nb-switch::after { content: ''; position: absolute; top: 3px; left: 3px; width: 20px; height: 20px; border-radius: 50%; background: #fff; transition: transform .2s; }
    input:checked + .nb-switch { background: #006B3F; }
    input:checked + .nb-switch::after { transform: translateX(18px); }
    input:focus-visible + .nb-switch { outline: 3px solid #EB6E00; outline-offset: 2px; }

    /* Liste + carte */
    .nb-split { display: grid; grid-template-columns: minmax(0, 440px) minmax(0, 1fr); gap: 16px; align-items: start; }
    .nb-pane { min-width: 0; }
    #nb-map { height: calc(100vh - 200px); min-height: 520px; position: sticky; top: 92px; border-radius: 24px; overflow: hidden; background: #C3DACD; border: 1px solid #C3DACD; }

    /* Habillage de la carte : cadre arrondi avec ombre et liseré drapeau ; pastille « en direct » et
       bouton de localisation en haut à gauche ; légende des catégories en bas. Le cadre (et non la carte)
       est collant, pour que ces éléments suivent la carte. */
    .nb-mapwrap { position: sticky; top: 92px; border-radius: 28px; box-shadow: 0 26px 56px -36px rgba(14,59,42,.6); }
    .nb-mapwrap::before { content: ''; position: absolute; top: 0; left: 28px; right: 28px; z-index: 6; height: 5px; border-radius: 0 0 5px 5px; background: linear-gradient(90deg, #EB6E00 0 33.33%, #fff 33.33% 66.66%, #006B3F 66.66% 100%); box-shadow: 0 1px 3px rgba(14,59,42,.25); pointer-events: none; }
    .nb-mapwrap #nb-map { position: relative; top: 0; border: 0; border-radius: 28px; }
    .nb-mapui { position: absolute; z-index: 5; display: flex; align-items: center; gap: 8px; margin: 0; padding: 0; list-style: none; pointer-events: none; }
    .nb-mapui > * { pointer-events: auto; }
    .nb-mapui--top { top: 18px; left: 16px; }
    .nb-mapui__live { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 14px; border-radius: 999px; background: rgba(255,255,255,.94); box-shadow: 0 8px 20px -12px rgba(14,59,42,.5); font-size: 12px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #006B3F; }
    .nb-mapui__locate { display: inline-flex; align-items: center; gap: 8px; height: 38px; padding: 0 16px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font: inherit; font-size: 13.5px; font-weight: 700; cursor: pointer; box-shadow: 0 10px 22px -12px rgba(235,110,0,.9); transition: background .15s ease; }
    .nb-mapui__locate:hover { background: #B85600; }
    .nb-mapui__locate .ico { font-size: 17px; }
    .nb-mapui__locate:focus-visible { outline: 3px solid #0E3B2A; outline-offset: 2px; }
    .nb-mapwrap.has-gps .nb-mapui__locate { display: none; }
    .nb-mapui--legend { left: 16px; right: 70px; bottom: 30px; flex-wrap: wrap; }
    .nb-mapui--legend li { display: inline-flex; align-items: center; gap: 7px; height: 32px; padding: 0 12px 0 4px; border-radius: 999px; background: rgba(255,255,255,.94); box-shadow: 0 6px 16px -10px rgba(14,59,42,.5); font-size: 12px; font-weight: 700; color: #111111; }
    .nb-mapui--legend li > span { width: 24px; height: 24px; border-radius: 8px; background: var(--c); color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; }
    .nb-mapui--legend li > span .ico { color: #fff; }
    @media (max-width: 1023px) { .nb-mapwrap { position: relative; top: 0; } }
    @media (max-width: 767px) {
        .nb-mapui--legend { gap: 6px; bottom: 26px; right: 16px; }
        .nb-mapui--legend li { height: 28px; padding: 0 9px 0 3px; font-size: 11px; }
        .nb-mapui--legend li > span { width: 22px; height: 22px; font-size: 12px; }
        .nb-mapui__live { display: none; }
    }
    .nb-status { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 0 4px 10px; font-size: 14px; color: #333333; }
    .nb-status b { color: #111111; }

    /* État d'accueil */
    /* Carte d'accueil : bandeau vert avec repère « radar », action principale, puis villes en grille. Aplats. */
    .nb-welcome { overflow: hidden; border-radius: 24px; background: #fff; border: 1px solid #C3DACD; }
    .nb-welcome__top { position: relative; height: 112px; display: flex; align-items: center; justify-content: center; background: #006B3F; }
    .nb-welcome__top::before, .nb-welcome__top::after { content: ''; position: absolute; left: 0; right: 0; height: 1px; background: rgba(255,255,255,.12); }
    .nb-welcome__top::before { top: 38px; } .nb-welcome__top::after { bottom: 38px; }
    .nb-welcome__radar { position: relative; z-index: 1; width: 62px; height: 62px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; background: #fff; color: #006B3F; font-size: 30px; }
    .nb-welcome__radar > i:not(.ico) { position: absolute; inset: 0; border-radius: 999px; border: 2px solid rgba(255,255,255,.55); animation: nb-radar 2.4s ease-out infinite; }
    .nb-welcome__radar > i:not(.ico):nth-child(2) { animation-delay: 1.2s; }
    @keyframes nb-radar { from { transform: scale(1); opacity: 1; } to { transform: scale(2.3); opacity: 0; } }
    .nb-welcome__body { padding: 22px 24px 24px; }
    .nb-welcome h2, .nb-welcome h3 { margin: 0 0 6px; font-family: 'Montserrat', serif; font-size: 23px; font-weight: 700; color: #111111; }
    .nb-welcome p { margin: 0; font-size: 14.5px; line-height: 1.6; color: #333333; }
    .nb-welcome__go { display: flex; width: 100%; align-items: center; justify-content: center; gap: 9px; height: 50px; margin-top: 18px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font: inherit; font-size: 15px; font-weight: 700; cursor: pointer; transition: background .15s ease; }
    .nb-welcome__go:hover { background: #B85600; }
    .nb-welcome__go .ico { font-size: 19px; }
    .nb-welcome__go:focus-visible, .nb-quick button:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    .nb-welcome__or { display: flex; align-items: center; gap: 12px; margin: 20px 0 12px !important; font-size: 12px !important; font-weight: 700; letter-spacing: .08em; text-transform: uppercase; color: #557466 !important; }
    .nb-welcome__or::before, .nb-welcome__or::after { content: ''; flex: 1; height: 1px; background: #C3DACD; }
    .nb-quick { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
    .nb-quick button { display: flex; align-items: center; gap: 9px; min-width: 0; height: 46px; padding: 0 12px; border-radius: 14px; background: #fff; border: 1px solid #C3DACD; font: inherit; font-size: 14px; font-weight: 600; color: #111111; cursor: pointer; text-align: left; transition: border-color .15s ease, background .15s ease, color .15s ease; }
    .nb-quick button > span { flex: 1; min-width: 0; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .nb-quick button .ico { flex: none; color: #006B3F; font-size: 17px; }
    .nb-quick button .nb-quick__go { color: #8AA99B; font-size: 15px; transition: transform .15s ease, color .15s ease; }
    .nb-quick button:hover { border-color: #EB6E00; background: #FDEFE3; color: #B85600; }
    .nb-quick button:hover .ico { color: #EB6E00; }
    .nb-quick button:hover .nb-quick__go { transform: translateX(3px); }
    @media (max-width: 560px) {
        .nb-welcome__body { padding: 20px 18px 20px; }
        .nb-quick button { gap: 7px; padding: 0 10px; font-size: 13.5px; }
        .nb-quick button .nb-quick__go { display: none; }
    }
    .nb-msg { display: flex; gap: 12px; align-items: flex-start; padding: 16px 18px; border-radius: 18px; background: #fff; border: 1px solid #C3DACD; font-size: 14px; line-height: 1.55; color: #333333; }
    .nb-msg i { flex: none; font-size: 22px; color: #EB6E00; }
    .nb-msg + .nb-welcome { margin-top: 10px; }

    /* « Vous êtes à … » : quartier et ville détectés, villes voisines, rayon élargi. */
    /* Carte claire : repère vert à gauche, lieu en grand, compteur à droite ; villes voisines sur une ligne défilante. */
    .nb-where { margin-bottom: 12px; border-radius: 20px; background: #fff; border: 1px solid #C3DACD; overflow: hidden; }
    .nb-where__row { display: flex; align-items: center; gap: 14px; padding: 16px 16px 14px; }
    .nb-where__ico { flex: none; width: 46px; height: 46px; border-radius: 14px; background: #006B3F; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 22px; }
    .nb-where__txt { flex: 1; min-width: 0; }
    .nb-where__kicker { margin: 0; font-size: 11px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #006B3F; }
    .nb-where__place { margin: 2px 0 0; font-size: 19px; font-weight: 700; line-height: 1.2; color: #111111; overflow-wrap: anywhere; }
    .nb-where__meta { margin: 3px 0 0; font-size: 12.5px; color: #557466; }
    .nb-where__count { flex: none; display: flex; flex-direction: column; align-items: center; justify-content: center; min-width: 64px; padding: 8px 10px; border-radius: 14px; background: #E6F0EA; color: #111111; line-height: 1.1; }
    .nb-where__count b { font-size: 22px; font-weight: 800; color: #006B3F; }
    .nb-where__count span { margin-top: 2px; font-size: 10.5px; font-weight: 700; text-align: center; color: #557466; }
    .nb-where__near { padding: 12px 16px 14px; background: #F7FAF8; border-top: 1px solid #E6EFEA; }
    .nb-where__near-label { margin: 0 0 8px; font-size: 11px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #557466; }
    /* Villes voisines : liste, une ville par ligne — nom à gauche, distance et direction à droite. */
    .nb-where__cities { display: flex; flex-direction: column; border: 1px solid #C3DACD; border-radius: 14px; background: #fff; overflow: hidden; }
    .nb-where__cities button { display: flex; align-items: center; gap: 10px; width: 100%; min-height: 46px; padding: 8px 12px 8px 14px; border: 0; background: #fff; font: inherit; text-align: left; cursor: pointer; transition: background .15s ease; }
    .nb-where__cities button + button { border-top: 1px solid #EEF3F0; }
    .nb-where__cities b { flex: 1; min-width: 0; font-size: 14px; font-weight: 700; color: #111111; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .nb-where__cities small { flex: none; display: inline-flex; align-items: center; gap: 5px; font-size: 12.5px; font-weight: 600; color: #557466; white-space: nowrap; }
    .nb-where__cities small em { font-style: normal; padding: 2px 8px; border-radius: 999px; background: #E6F0EA; color: #111111; font-weight: 700; }
    .nb-where__cities .nb-dir { display: inline-block; width: 14px; text-align: center; font-size: 12px; color: #006B3F; }
    .nb-where__cities .nb-go { flex: none; font-size: 15px; color: #8AA99B; transition: transform .15s ease, color .15s ease; }
    .nb-where__cities button:hover { background: #FDEFE3; }
    .nb-where__cities button:hover b { color: #B85600; }
    .nb-where__cities button:hover .nb-go { color: #EB6E00; transform: translateX(3px); }
    .nb-where__cities button:focus-visible { outline: 3px solid #EB6E00; outline-offset: -3px; }
    @media (max-width: 480px) {
        .nb-where__row { gap: 12px; padding: 14px 14px 12px; }
        .nb-where__ico { width: 40px; height: 40px; font-size: 19px; }
        .nb-where__place { font-size: 17px; }
        .nb-where__count { min-width: 0; padding: 6px 9px; }
        .nb-where__count b { font-size: 19px; }
        .nb-where__count span { font-size: 10px; max-width: 64px; }
        .nb-where__near { padding: 10px 14px 12px; }
    }
    .nb-note { display: flex; gap: 8px; align-items: flex-start; margin-bottom: 10px; padding: 10px 14px; border-radius: 14px; background: #FDEFE3; color: #8A4100; font-size: 13px; line-height: 1.45; }
    .nb-note i { flex: none; font-size: 17px; color: #EB6E00; }
    .nb-item__city { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; font-size: 12.5px; color: #557466; }
    .nb-item__here { padding: 1px 8px; border-radius: 999px; background: #E6F0EA; color: #006B3F; font-size: 11.5px; font-weight: 700; }
    .nb-times .is-dist { background: #0E3B2A; color: #fff; }
    .nb-times .is-dist i { color: #fff; }

    /* Lieux */
    #nb-list { margin: 0; padding: 0; list-style: none; display: flex; flex-direction: column; gap: 10px; }
    .nb-item { display: grid; grid-template-columns: 96px minmax(0, 1fr); gap: 14px; padding: 10px; border-radius: 20px; background: #fff; border: 1px solid #C3DACD; cursor: pointer; transition: border-color .15s ease, box-shadow .2s ease; }
    .nb-item:hover { border-color: #8AA99B; box-shadow: 0 14px 30px -24px rgba(14,59,42,.45); }
    .nb-item.is-active { border-color: #EB6E00; box-shadow: 0 0 0 3px rgba(235,110,0,.18); }
    .nb-item__img { position: relative; width: 96px; height: 96px; border-radius: 14px; overflow: hidden; background: #E6F0EA; color: #EB6E00; display: flex; align-items: center; justify-content: center; font-size: 30px; }
    .nb-item__img img { width: 100%; height: 100%; object-fit: cover; }
    .nb-item__n { position: absolute; top: 6px; left: 6px; min-width: 22px; height: 22px; padding: 0 6px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 11px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; }
    .nb-item__body { min-width: 0; display: flex; flex-direction: column; gap: 4px; padding-right: 4px; }
    .nb-item__type { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 8px; font-size: 12px; color: #557466; }
    .nb-item__type .is-ok { display: inline-flex; align-items: center; gap: 4px; color: #006B3F; font-weight: 700; }
    .nb-item__type .is-ok i { font-size: 13px; }
    .nb-item__rate { display: inline-flex; align-items: center; gap: 3px; font-weight: 700; color: #111111; }
    .nb-item__rate i { color: #EB6E00; font-size: 13px; }
    .nb-item__title { margin: 0; font-size: 15.5px; font-weight: 700; line-height: 1.3; color: #111111; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .nb-open-pill { align-self: flex-start; display: inline-flex; align-items: center; gap: 6px; padding: 3px 9px; border-radius: 999px; font-size: 12px; font-weight: 700; }
    .nb-open-pill.is-open { background: #E6F0EA; color: #006B3F; }
    .nb-open-pill.is-open::before { content: ''; width: 7px; height: 7px; border-radius: 999px; background: #006B3F; }
    .nb-open-pill.is-closed { background: #fbe9e5; color: #a3341f; }
    .nb-times { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 2px; }
    .nb-times span { display: inline-flex; align-items: center; gap: 5px; height: 26px; padding: 0 9px; border-radius: 999px; background: #E6F0EA; font-size: 12px; font-weight: 600; color: #333333; }
    .nb-times i { font-size: 14px; color: #EB6E00; }
    .nb-actions { display: flex; gap: 6px; margin-top: 6px; }
    .nb-actions a { display: inline-flex; align-items: center; gap: 6px; height: 34px; padding: 0 13px; border-radius: 999px; font-size: 12.5px; font-weight: 700; text-decoration: none; }
    .nb-actions .is-main { background: #EB6E00; color: #fff; }
    .nb-actions .is-main:hover { background: #B85600; }
    .nb-actions .is-line { background: #fff; color: #B85600; border: 1.5px solid #EB6E00; }
    .nb-actions .is-line:hover { background: #E6F0EA; border-color: #B85600; }
    .nb-actions .is-line i { color: #EB6E00; }
    .nb-actions a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    .nb-skel { height: 118px; border-radius: 20px; background: #C3DACD; animation: nb-skel 1.1s ease-in-out infinite alternate; }
    @keyframes nb-skel { to { background: #E6F0EA; } }

    /* Marqueurs par catégorie : pastille arrondie de couleur (tons de la charte) avec l'icône de la famille,
       pointe vers le lieu, numéro de la liste en badge et temps d'accès en étiquette. Le bas de la pointe = le lieu. */
    .nb-mk { --c: #0E3B2A; position: relative; display: flex; flex-direction: column; align-items: center; cursor: pointer; font-family: Montserrat, sans-serif; transform-origin: 50% 100%; transition: transform .18s ease, filter .18s ease; filter: drop-shadow(0 6px 10px rgba(14,59,42,.28)); }
    .nb-mk--eat { --c: #EB6E00; } .nb-mk--sleep { --c: #006B3F; } .nb-mk--visit { --c: #0E3B2A; } .nb-mk--leisure { --c: #B85600; } .nb-mk--move { --c: #24503D; }
    .nb-mk__head { position: relative; width: 44px; height: 44px; border-radius: 15px; background: var(--c); border: 3px solid #fff; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 22px; }
    .nb-mk__head .ico, .nb-mk__head i { color: #fff; }
    .nb-mk__tip { width: 14px; height: 9px; margin-top: -1px; background: #fff; clip-path: polygon(0 0, 100% 0, 50% 100%); }
    .nb-mk__tip::after { content: ''; display: block; width: 8px; height: 5px; margin: 0 auto; background: var(--c); clip-path: polygon(0 0, 100% 0, 50% 100%); }
    .nb-mk__n { position: absolute; top: -9px; right: -9px; min-width: 20px; height: 20px; padding: 0 5px; border-radius: 999px; background: #fff; color: var(--c); border: 2px solid var(--c); font-size: 10.5px; font-weight: 800; display: flex; align-items: center; justify-content: center; }
    .nb-mk__lbl { position: absolute; left: calc(50% + 26px); top: 9px; display: flex; align-items: center; gap: 5px; max-width: 220px; padding: 4px 9px; border-radius: 999px; background: #fff; color: #111111; font-size: 11.5px; font-weight: 700; white-space: nowrap; box-shadow: 0 2px 6px rgba(14,59,42,.15); }
    .nb-mk__lbl::before { content: ''; width: 7px; height: 7px; border-radius: 999px; background: #8AA99B; }
    .nb-mk.is-open .nb-mk__lbl::before { background: #006B3F; }
    .nb-mk__t { display: none; max-width: 150px; overflow: hidden; text-overflow: ellipsis; }
    .nb-mk.is-closed .nb-mk__head { filter: grayscale(.55); opacity: .82; }
    .nb-mk:hover, .nb-mk.is-active { transform: scale(1.14); z-index: 2; }
    .nb-mk.is-active .nb-mk__head { box-shadow: 0 0 0 4px rgba(235,110,0,.45); }
    .nb-mk.is-active .nb-mk__lbl { background: #0E3B2A; color: #fff; }
    .nb-mk.is-active .nb-mk__t, .nb-mk:hover .nb-mk__t { display: inline; }
    .nb-mk.is-active .nb-mk__t + span::before, .nb-mk:hover .nb-mk__t + span::before { content: '· '; }
    @keyframes nb-drop { from { transform: translateY(-14px) scale(.6); opacity: 0; } to { transform: none; opacity: 1; } }
    .nb-mk.is-new { animation: nb-drop .35s cubic-bezier(.2,.9,.3,1.3) both; }
    /* Vue éloignée : marqueurs un peu plus petits, étiquettes seulement au survol ou pour le lieu choisi. */
    #nb-map.is-far .nb-mk:not(:hover):not(.is-active) { transform: scale(.82); }
    #nb-map.is-far .nb-mk:not(:hover):not(.is-active) .nb-mk__lbl { display: none; }

    /* Vous : petit explorateur (casquette orange, chemise verte) dans un médaillon, halo qui pulse. */
    .nb-me { position: relative; display: flex; flex-direction: column; align-items: center; transform-origin: 50% 100%; }
    .nb-me__halo { position: absolute; left: 50%; bottom: -5px; width: 22px; height: 10px; margin-left: -11px; border-radius: 50%; background: rgba(0,107,63,.35); }
    .nb-me__halo::before, .nb-me__halo::after { content: ''; position: absolute; inset: 0; border-radius: 50%; border: 2px solid rgba(0,107,63,.6); animation: nb-me-pulse 2.2s ease-out infinite; }
    .nb-me__halo::after { animation-delay: 1.1s; }
    @keyframes nb-me-pulse { from { transform: scale(1); opacity: .9; } to { transform: scale(4.2); opacity: 0; } }
    .nb-me__face { position: relative; width: 52px; height: 52px; border-radius: 50%; background: #E6F0EA; border: 3px solid #fff; box-shadow: 0 0 0 3px #006B3F, 0 8px 16px rgba(14,59,42,.35); overflow: hidden; animation: nb-me-bob 2.6s ease-in-out infinite; }
    .nb-me__face svg { display: block; width: 100%; height: 100%; }
    @keyframes nb-me-bob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-3px); } }
    .nb-me.is-city .nb-me__face { display: flex; align-items: center; justify-content: center; width: 44px; height: 44px; background: #006B3F; color: #fff; font-size: 22px; animation: none; }
    .nb-me.is-city .nb-me__face .ico, .nb-me.is-city .nb-me__face i { color: #fff; }
    .nb-me__tip { width: 12px; height: 8px; margin-top: -1px; background: #006B3F; clip-path: polygon(0 0, 100% 0, 50% 100%); }
    .nb-me__tag { position: absolute; bottom: calc(100% + 6px); left: 50%; transform: translateX(-50%); padding: 2px 9px; border-radius: 999px; background: #006B3F; color: #fff; font: 800 10.5px/1.5 Montserrat, sans-serif; letter-spacing: .04em; white-space: nowrap; box-shadow: 0 2px 6px rgba(14,59,42,.25); }
    @media (prefers-reduced-motion: reduce) { .nb-me__face, .nb-me__halo::before, .nb-me__halo::after, .nb-mk.is-new { animation: none; } }

    /* Bascule liste / carte (mobile) */
    .nb-toggle { display: none; }
    @media (max-width: 1023px) {
        .nb-split { grid-template-columns: 1fr; }
        #nb-map { position: relative; top: 0; height: 62vh; min-height: 360px; }
        .nb-split:not(.show-map) .nb-mapwrap { display: none; }
        .nb-split.show-map .nb-pane { display: none; }
        .nb-toggle { position: fixed; left: 50%; bottom: 92px; z-index: 40; transform: translateX(-50%); display: inline-flex; align-items: center; gap: 8px; height: 48px; padding: 0 20px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 14.5px; font-weight: 700; cursor: pointer; }
        .nb-toggle i { font-size: 18px; color: #fff; }
        .nb-toggle:hover { background: #B85600; }
    }
    @media (min-width: 768px) and (max-width: 1023px) { .nb-toggle { bottom: 24px; } }
    @media (max-width: 767px) {
        .nb { padding: 16px 16px 120px; }
        .nb-bar { width: 100%; }
        .nb-city { flex: 1; min-width: 0; }
        .nb-city select { max-width: none; width: 100%; }
        .nb-locate span { display: none; }
        .nb-locate { padding: 0 14px; }
        .nb-right { margin-left: 0; width: 100%; flex-wrap: wrap; justify-content: space-between; gap: 10px; }
        .nb-seg { flex: 1 1 100%; justify-content: space-between; }
        .nb-seg button { flex: 1; padding: 0 4px; white-space: nowrap; }
        .nb-item { grid-template-columns: 84px minmax(0, 1fr); }
        .nb-item__img { width: 84px; height: 84px; }
    }

    /* Dans l'accueil : section à hauteur fixe, liste qui défile à côté de la carte, bascule intégrée (pas de bouton flottant). */
    .nb.is-embedded { padding-top: 40px; padding-bottom: 48px; }
    .nb.is-embedded .nb-title { font-size: clamp(28px, 1.8vw + 16px, 40px); }
    .nb.is-embedded .nb-split { align-items: stretch; }
    .nb.is-embedded .nb-pane { max-height: 560px; overflow-y: auto; padding-right: 4px; scrollbar-width: thin; }
    .nb.is-embedded #nb-map { position: relative; top: 0; height: 560px; min-height: 0; }
    .nb.is-embedded .nb-mapwrap { position: relative; top: 0; }
    .nb.is-embedded .nb-more { display: inline-flex; align-items: center; gap: 6px; margin-top: 14px; font-size: 14px; font-weight: 700; color: #B85600; text-decoration: none; }
    .nb.is-embedded .nb-more:hover { text-decoration: underline; text-underline-offset: 3px; }
    @media (max-width: 1023px) {
        .nb.is-embedded .nb-pane { max-height: none; overflow: visible; }
        .nb.is-embedded #nb-map { height: 420px; }
        .nb.is-embedded .nb-toggle { position: static; transform: none; margin: 0 0 12px; }
        /* Accueil sur mobile : les 5 premiers lieux, la suite sur la page dédiée (lien sous la liste). */
        .nb.is-embedded #nb-list > li:nth-child(n+6) { display: none; }
    }
    @media (max-width: 767px) { .nb.is-embedded { padding: 28px 16px 36px; } }
    @media (prefers-reduced-motion: reduce) { .nb-live__dot, .nb-skel, .nb-welcome__radar > i { animation: none; } }

    /* ══ Modèle « bandeau + carte » (déc. 2026), reproduit d'après la maquette fournie : bandeau photo
       d'Abidjan avec coin aux couleurs du drapeau, titre avec « maintenant » manuscrit, carte « Ma localisation »,
       filtres en cartes blanches, panneau vert « Où êtes-vous ? », carte encadrée de blanc avec ses commandes,
       frise orange en bas. Seul l'habillage change : identifiants, attributs data-* et script sont conservés. ══ */
    .nb { max-width: 1720px; padding: 0 40px 44px; }
    .nb-mk--eat { --c: #EB6E00; } .nb-mk--sleep { --c: #7B2FB0; } .nb-mk--visit { --c: #1E9A48; } .nb-mk--leisure { --c: #8C3A14; } .nb-mk--move { --c: #2462C9; }

    /* Bandeau */
    .nb-top { position: relative; padding: 26px 0 8px; margin-bottom: 14px; }
    .nb-top__bg { position: absolute; z-index: 0; top: 0; bottom: 0; left: 50%; width: 100vw; transform: translateX(-50%); overflow: hidden; pointer-events: none; background: #FBF7F1; }
    .nb-top__photo { position: absolute; top: 0; bottom: 0; right: 0; width: 60%; background-size: cover; background-position: 55% 38%; -webkit-mask-image: linear-gradient(90deg, transparent 0, rgba(0,0,0,.55) 22%, #000 46%); mask-image: linear-gradient(90deg, transparent 0, rgba(0,0,0,.55) 22%, #000 46%); }
    .nb-top__bg::after { content: ''; position: absolute; inset: 0; background: linear-gradient(180deg, rgba(251,247,241,0) 52%, #FBF7F1 100%); }
    .nb-top__flag { position: absolute; z-index: 1; right: 0; bottom: 0; width: 30%; height: 100%; }
    .nb-top__flag::before, .nb-top__flag::after { content: ''; position: absolute; inset: 0; }
    .nb-top__flag::before { background: #EB6E00; clip-path: polygon(100% 4%, 100% 100%, 0 100%); }
    .nb-top__flag::after { background: #0B7A3E; clip-path: polygon(100% 15%, 100% 100%, 40% 100%); }
    .nb-top__statue { position: absolute; z-index: 1; left: 0; bottom: 0; height: 112%; width: auto; }
    .nb-head { position: relative; z-index: 2; align-items: center; margin-bottom: 22px; }
    .nb-head__txt { min-width: 0; max-width: 920px; }
    .nb-live { gap: 8px; margin: 0 0 10px; padding: 6px 16px 6px 10px; background: #006B3F; color: #fff; font-size: 15px; font-weight: 800; letter-spacing: .04em; }
    .nb-live svg { width: 18px; height: 18px; }
    .nb-title { font-size: clamp(32px, 2.3vw + 18px, 60px); font-weight: 800; line-height: 1.1; letter-spacing: -.02em; color: #111111; }
    .nb.is-embedded .nb-title { font-size: clamp(30px, 2vw + 16px, 52px); }
    .nb-title__script { position: relative; display: inline-block; padding: 0 .12em .12em 0; font-family: 'Kaushan Script', 'Brush Script MT', cursive; font-size: 1.14em; font-weight: 400; letter-spacing: 0; line-height: 1; color: #EB6E00; transform: rotate(-4deg); transform-origin: 0 100%; }
    .nb-title__script svg { position: absolute; left: 2%; bottom: -.06em; width: 100%; height: .2em; color: #EB6E00; }
    .nb-sub { margin-top: 10px; font-size: clamp(15px, .35vw + 12.5px, 19px); font-weight: 500; color: #111111; }

    /* Carte « Ma localisation » (bouton de localisation + liste des villes) */
    .nb-bar { gap: 16px; min-width: 350px; margin-left: auto; padding: 12px 22px 12px 12px; border: 0; border-radius: 28px; background: #fff; box-shadow: 0 18px 38px -20px rgba(12,40,26,.5); }
    .nb-bar:focus-within { box-shadow: 0 0 0 3px rgba(235,110,0,.45), 0 18px 38px -20px rgba(12,40,26,.5); }
    .nb-locate { flex: none; width: 54px; height: 54px; padding: 0; justify-content: center; border-radius: 50%; background: #EB6E00; box-shadow: 0 8px 18px -8px rgba(235,110,0,.85); }
    .nb-locate:hover { background: #B85600; }
    .nb-locate svg { width: 28px; height: 28px; }
    .nb-city { flex: 1; min-width: 0; flex-direction: column; align-items: stretch; gap: 1px; height: auto; padding: 0 30px 0 0; color: #111111; }
    .nb-city__k { font-size: 15px; font-weight: 600; color: #111111; }
    .nb-city select { -webkit-appearance: none; appearance: none; width: 100%; max-width: none; height: auto; padding: 0; font-size: 21px; font-weight: 800; color: #0B3B26; text-overflow: ellipsis; }
    .nb-city__chev { position: absolute; right: 0; top: 50%; width: 22px; height: 22px; margin-top: -11px; color: #0B3B26; pointer-events: none; }
    .nb-city__chev svg { display: block; width: 100%; height: 100%; }

    /* Filtres : cartes blanches, la catégorie choisie en orange */
    .nb-tools { position: relative; z-index: 2; align-items: flex-start; margin-bottom: 0; }
    .nb-chips { gap: 14px; padding: 4px 4px 16px; }
    .nb-chip { height: 62px; gap: 12px; padding: 0 24px 0 20px; border: 0; border-radius: 18px; background: #fff; box-shadow: 0 10px 26px -14px rgba(12,40,26,.42); font-size: 18px; font-weight: 700; color: #111111; transition: box-shadow .15s ease, transform .15s ease; }
    .nb-chip i { font-size: 22px; color: #EB6E00; }
    .nb-chip:hover { transform: translateY(-1px); box-shadow: 0 14px 30px -14px rgba(235,110,0,.6); }
    .nb-chip[aria-pressed="true"] { background: linear-gradient(180deg, #EB6E00, #EB6E00); color: #fff; box-shadow: 0 14px 28px -12px rgba(235,110,0,.8); }
    .nb-right { align-self: center; margin-bottom: 12px; }
    .nb-open { height: 50px; padding: 0 18px; border-radius: 999px; background: #fff; box-shadow: 0 10px 26px -14px rgba(12,40,26,.42); }
    @media (min-width: 1024px) { .nb-seg--m { display: none; } }

    /* Liste + carte */
    .nb-split { grid-template-columns: minmax(360px, 36%) minmax(0, 1fr); gap: 24px; }

    /* Panneau d'accueil « Où êtes-vous ? » */
    .nb-welcome { border: 0; border-radius: 26px; background: #fff; box-shadow: 0 22px 48px -28px rgba(12,40,26,.5); }
    .nb-welcome__top { display: block; height: auto; min-height: 300px; padding: 30px 35% 58px 34px; background: #006B3F; border-radius: 26px 26px 0 0; overflow: hidden; }
    .nb-welcome__top::before, .nb-welcome__top::after { display: none; }
    .nb-welcome__photo { position: absolute; top: 0; right: 0; bottom: 0; width: 37%; }
    .nb-welcome__photo img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: 30% 50%; }
    .nb-welcome__wave { position: absolute; top: 0; left: -1px; width: 32%; height: 100%; fill: #006B3F; }
    .nb-welcome__pin { position: absolute; z-index: 1; top: 26px; left: 30px; width: 62px; height: 70px; color: #fff; filter: drop-shadow(0 6px 10px rgba(0,0,0,.28)); }
    .nb-welcome__pin svg { display: block; width: 100%; height: 100%; }
    .nb-welcome__trail { position: absolute; z-index: 1; top: 24px; left: 34px; width: 330px; height: 80px; }
    .nb-welcome__txt { position: relative; z-index: 2; padding-top: 84px; }
    .nb-welcome .nb-welcome__top h2, .nb-welcome .nb-welcome__top h3 { margin: 0 0 10px; font-size: 32px; font-weight: 800; color: #fff; }
    .nb-welcome .nb-welcome__top p { font-size: 16.5px; line-height: 1.5; color: rgba(255,255,255,.93); }
    .nb-welcome__go { gap: 14px; height: 58px; margin-top: 22px; padding: 0 24px; background: linear-gradient(180deg, #EB6E00, #EB6E00); font-size: 20px; font-weight: 800; box-shadow: 0 14px 26px -12px rgba(0,0,0,.5); }
    .nb-welcome__go:hover { background: #B85600; }
    .nb-welcome__go svg { width: 24px; height: 24px; }
    .nb-welcome__foot { position: absolute; z-index: 1; left: 0; right: 0; bottom: -1px; width: 100%; height: 40px; fill: #fff; }
    .nb-welcome__body { padding: 20px 26px 26px; }
    .nb-welcome .nb-welcome__or { margin: 0 0 18px !important; font-size: 15px !important; font-weight: 800; letter-spacing: .06em; color: #111111 !important; }
    .nb-welcome__or::before, .nb-welcome__or::after { background: #D9D3C9; }
    .nb-quick { gap: 14px; }
    .nb-quick button { height: 60px; gap: 12px; padding: 0 10px 0 7px; border: 1.5px solid #ECE7DF; border-radius: 12px; box-shadow: 0 8px 18px -14px rgba(12,40,26,.5); font-size: 17px; font-weight: 700; color: #111111; }
    .nb-quick button:hover { border-color: #006B3F; background: #fff; color: #111111; box-shadow: inset 0 0 0 1px #006B3F, 0 10px 20px -14px rgba(12,40,26,.5); }
    .nb-quick .nb-quick__img { position: relative; flex: none; display: flex; align-items: center; justify-content: center; width: 66px; height: 42px; border-radius: 8px; overflow: hidden; background: #E6F0EA; color: #006B3F; }
    .nb-quick__img svg { width: 20px; height: 20px; }
    .nb-quick__img img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: 78% 50%; }
    .nb-quick__img.is-broken img { display: none; }
    .nb-quick .nb-quick__go { flex: none; width: 20px; height: 20px; color: #111111; }
    .nb-quick__go svg { display: block; width: 100%; height: 100%; }
    .nb-quick button:hover .nb-quick__go { transform: translateX(3px); color: #006B3F; }

    /* Carte encadrée de blanc */
    .nb-mapwrap { border: 6px solid #fff; border-radius: 32px; background: #fff; box-shadow: 0 26px 56px -30px rgba(12,40,26,.55); }
    .nb-mapwrap::before { display: none; }
    .nb-mapwrap #nb-map { height: clamp(520px, calc(100vh - 170px), 640px); min-height: 0; border-radius: 26px; }
    .nb-mapwrap:fullscreen { border: 0; border-radius: 0; }
    .nb-mapwrap:fullscreen #nb-map { height: 100vh; border-radius: 0; }
    .nb-mapui--top { top: 18px; left: 18px; }
    .nb-view { display: inline-flex; padding: 5px; border-radius: 999px; background: #fff; box-shadow: 0 10px 24px -14px rgba(12,40,26,.6); }
    .nb-view button { display: inline-flex; align-items: center; gap: 9px; height: 46px; padding: 0 22px; border: 0; border-radius: 999px; background: transparent; font: inherit; font-size: 17px; font-weight: 700; color: #111111; cursor: pointer; }
    .nb-view button svg { width: 22px; height: 22px; }
    .nb-view button[aria-pressed="true"] { background: linear-gradient(180deg, #EB6E00, #EB6E00); color: #fff; }
    .nb-mapui--tr { top: 18px; right: 18px; gap: 14px; }
    .nb-mapwrap .nb-seg { padding: 5px; background: #fff; box-shadow: 0 10px 24px -14px rgba(12,40,26,.6); }
    .nb-mapwrap .nb-seg button { height: 44px; padding: 0 13px; font-size: 16px; font-weight: 700; color: #111111; }
    .nb-seg button[aria-pressed="true"] { background: linear-gradient(180deg, #EB6E00, #EB6E00); color: #fff; }
    .nb-mapbtn { display: inline-flex; align-items: center; justify-content: center; width: 54px; height: 54px; padding: 0; border: 0; border-radius: 14px; background: #fff; color: #111111; box-shadow: 0 10px 24px -14px rgba(12,40,26,.6); cursor: pointer; }
    .nb-mapbtn svg { width: 26px; height: 26px; }
    .nb-mapbtn:hover { color: #EB6E00; }
    .nb-view button:focus-visible, .nb-mapbtn:focus-visible, .nb-mapui__locate:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    .nb-mapui--zoom { top: 50%; right: 18px; flex-direction: column; gap: 0; border-radius: 14px; background: #fff; box-shadow: 0 10px 24px -14px rgba(12,40,26,.6); transform: translateY(-50%); }
    .nb-mapui--zoom .nb-mapbtn { width: 50px; height: 50px; box-shadow: none; border-radius: 14px; }
    .nb-mapui--zoom .nb-mapbtn + .nb-mapbtn { border-top: 1px solid #ECE7DF; border-radius: 0 0 14px 14px; }
    .nb-mapui__locate { position: absolute; z-index: 5; right: 18px; bottom: 22px; width: 68px; height: 68px; padding: 0; justify-content: center; border-radius: 50%; background: #fff; color: #111111; box-shadow: 0 14px 28px -12px rgba(12,40,26,.6); }
    .nb-mapui__locate:hover { background: #FDEFE3; color: #EB6E00; }
    .nb-mapui__locate svg { width: 34px; height: 34px; }
    .nb-mapwrap.has-gps .nb-mapui__locate { display: inline-flex; }
    .nb-mapui--legend { left: 22px; right: auto; bottom: 24px; max-width: calc(100% - 130px); gap: 4px 0; padding: 8px 10px; border-radius: 30px; background: #fff; box-shadow: 0 14px 30px -16px rgba(12,40,26,.6); pointer-events: auto; }
    .nb-mapui--legend li { height: 40px; gap: 10px; padding: 0 16px 0 6px; border-radius: 0; background: transparent; box-shadow: none; font-size: 16px; color: #111111; }
    .nb-mapui--legend li + li { border-left: 1.5px solid #E2DDD5; padding-left: 16px; }
    .nb-mapui--legend li > span { width: 36px; height: 36px; border-radius: 50%; color: #fff; }
    .nb-mapui--legend li > span svg { width: 20px; height: 20px; }

    /* Marqueurs ronds, couleur de la catégorie */
    .nb-mk__head { width: 48px; height: 48px; border-radius: 50%; }
    .nb-mk__head svg { width: 24px; height: 24px; }

    /* Frise orange en bas de page */
    .nb-band { height: 36px; background: #FCEBD8 url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='40' height='36' viewBox='0 0 40 36'%3E%3Cpath d='M0 7l5-5 5 5 5-5 5 5 5-5 5 5 5-5 5 5M0 29l5 5 5-5 5 5 5-5 5 5 5-5 5 5 5-5' fill='none' stroke='%23EE7A12' stroke-width='2.6'/%3E%3Cpath d='M5 18l5-6 5 6-5 6zM25 18l5-6 5 6-5 6z' fill='%23EE7A12'/%3E%3Ccircle cx='0' cy='18' r='2' fill='%23EE7A12'/%3E%3Ccircle cx='20' cy='18' r='2' fill='%23EE7A12'/%3E%3Ccircle cx='40' cy='18' r='2' fill='%23EE7A12'/%3E%3C/svg%3E") repeat-x 0 0 / 40px 36px; }

    /* Gabarits */
    @media (max-width: 1439px) {
        .nb { padding: 0 28px 40px; }
        .nb-chip { height: 56px; padding: 0 18px 0 15px; font-size: 16px; }
        .nb-chips { gap: 10px; }
        .nb-welcome__top { padding-right: 33%; }
        .nb-welcome .nb-welcome__top h2, .nb-welcome .nb-welcome__top h3 { font-size: 28px; }
        .nb-welcome__go { font-size: 17.5px; height: 54px; padding: 0 16px; }
        .nb-quick button { height: 54px; padding: 0 8px 0 6px; font-size: 14.5px; gap: 9px; }
        .nb-quick .nb-quick__img { width: 46px; height: 34px; }
        .nb-quick button .nb-quick__go { display: none; }
        .nb-view button { height: 40px; padding: 0 16px; font-size: 15px; }
        .nb-mapwrap .nb-seg button { height: 38px; padding: 0 9px; font-size: 14px; }
        .nb-mapbtn { width: 48px; height: 48px; }
        .nb-mapui--legend li { height: 34px; gap: 7px; padding: 0 10px 0 4px; font-size: 14px; }
        .nb-mapui--legend li + li { padding-left: 10px; }
        .nb-mapui--legend li > span { width: 30px; height: 30px; }
        .nb-mapui--legend li > span svg { width: 17px; height: 17px; }
    }
    @media (max-width: 1279px) {
        .nb-title { font-size: clamp(30px, 2.4vw + 14px, 46px); }
        .nb-split { grid-template-columns: minmax(330px, 40%) minmax(0, 1fr); gap: 18px; }
        .nb-welcome__trail { width: 260px; }
        .nb-welcome__top { padding-right: 27%; }
        .nb-welcome__photo { width: 30%; }
        .nb-welcome__go { gap: 10px; padding: 0 14px; font-size: 16px; white-space: nowrap; }
        .nb-quick button { gap: 8px; padding: 0 8px 0 6px; font-size: 14px; }
        .nb-quick .nb-quick__img { width: 40px; height: 32px; }
        .nb-quick button .nb-quick__go { display: none; }
        .nb-mapui--tr { top: 74px; }
    }
    @media (max-width: 1023px) {
        .nb { padding: 0 20px 110px; }
        .nb-head { flex-direction: column; align-items: stretch; }
        .nb-bar { min-width: 0; margin-left: 0; }
        .nb-split { grid-template-columns: minmax(0, 1fr); }
        .nb-seg--m { background: #fff; box-shadow: 0 10px 24px -14px rgba(12,40,26,.5); }
        .nb-seg--m button { color: #111111; }
        .nb-view, .nb-mapui--tr .nb-seg { display: none; }
        .nb-mapwrap #nb-map { height: 62vh; min-height: 360px; }
        .nb.is-embedded .nb-mapwrap #nb-map { height: 420px; }
        .nb-top__flag { width: 26%; height: 46%; }
    }
    @media (max-width: 767px) {
        .nb-top { padding-top: 132px; }
        .nb-top__photo { width: 100%; bottom: auto; height: 190px; -webkit-mask-image: linear-gradient(180deg, #000 45%, transparent); mask-image: linear-gradient(180deg, #000 45%, transparent); }
        .nb-top__bg::after { display: none; }
        .nb-top__flag { display: none; }
        .nb-sub { font-size: 15px; }
        .nb-bar { padding: 10px 16px 10px 10px; gap: 12px; }
        .nb-locate { width: 46px; height: 46px; }
        .nb-locate svg { width: 24px; height: 24px; }
        .nb-city select { font-size: 18px; }
        .nb-chips { flex-wrap: nowrap; padding-bottom: 12px; }
        .nb-chip { height: 50px; font-size: 15px; padding: 0 15px 0 12px; border-radius: 15px; }
        .nb-chip i { font-size: 19px; }
        .nb-right { margin-bottom: 0; }
        .nb-open { height: 44px; }
        .nb-mapui--legend { left: 12px; bottom: 14px; max-width: calc(100% - 100px); padding: 6px 8px; border-radius: 20px; }
        .nb-mapui__locate { width: 56px; height: 56px; right: 12px; bottom: 14px; }
        .nb-mapui__locate svg { width: 28px; height: 28px; }
        .nb-mapui--tr { top: 12px; right: 12px; }
        .nb-mapui--zoom { right: 12px; }
    }
    @media (max-width: 560px) {
        .nb { padding: 0 14px 110px; }
        .nb-welcome__top { min-height: 0; padding: 26px 22px 50px; }
        .nb-welcome__photo, .nb-welcome__trail { display: none; }
        .nb-welcome__pin { top: 22px; left: 22px; width: 46px; height: 52px; }
        .nb-welcome__txt { padding-top: 62px; }
        .nb-welcome .nb-welcome__top h2, .nb-welcome .nb-welcome__top h3 { font-size: 25px; }
        .nb-welcome__go { font-size: 16.5px; }
        .nb-welcome__body { padding: 16px 14px 18px; }
        .nb-welcome .nb-welcome__or { font-size: 12.5px !important; }
        .nb-quick { gap: 10px; }
        .nb-quick button { height: 50px; padding: 0 6px 0 5px; gap: 7px; font-size: 13.5px; }
        .nb-quick .nb-quick__img { width: 36px; height: 32px; border-radius: 7px; }
    }
</style>

<{{ $nbEmbedded ? 'section' : 'main' }} class="nb {{ $nbEmbedded ? 'is-embedded' : '' }}" id="autour-de-moi" @if($nbEmbedded) aria-labelledby="nb-heading" @endif>
    {{-- Bandeau : photo d'Abidjan à droite (fondue dans le blanc), coin aux couleurs du drapeau, titre, localisation et filtres. --}}
    <div class="nb-top">
        <div class="nb-top__bg" aria-hidden="true">
            <span class="nb-top__photo" style="background-image: url('{{ asset('images/nearby/hero-abidjan.jpg') }}')"></span>
            <span class="nb-top__flag"></span>
            @if($nbStatue)<img class="nb-top__statue" src="{{ asset('images/nearby/statue.png') }}" alt="">@endif
        </div>
        <header class="nb-head">
            <div class="nb-head__txt">
                <p class="nb-live">{!! $nbIco['pin'] !!}{{ __('En direct') }}</p>
                <{{ $nbEmbedded ? 'h2' : 'h1' }} class="nb-title" id="nb-heading">{{ __('Autour de moi,') }} <span class="nb-title__script">{{ __('maintenant') }}</span></{{ $nbEmbedded ? 'h2' : 'h1' }}>
                <p class="nb-sub" id="nb-sub">{{ __('Découvrez ce qui est ouvert près de vous, au plus proche de la Côte d\'Ivoire.') }}</p>
            </div>
            <div class="nb-bar">
                <button type="button" id="nb-locate" class="nb-locate" title="{{ __('Me localiser') }}">{!! $nbIco['pin'] !!}<span class="sr-only">{{ __('Me localiser') }}</span></button>
                <label class="nb-city">
                    <span class="nb-city__k">{{ __('Ma localisation') }}</span>
                    <select id="nb-city" aria-label="{{ __('Ou choisissez une ville') }}">
                        <option value="">{{ __('Choisir une ville') }}</option>
                        @foreach($cities as $c)
                            <option value="{{ $c['lat'] }},{{ $c['lng'] }}" data-id="{{ $c['id'] }}">{{ $c['name'] }}</option>
                        @endforeach
                    </select>
                    <span class="nb-city__chev" aria-hidden="true">{!! $nbIco['chev-down'] !!}</span>
                </label>
            </div>
        </header>

        <div class="nb-tools">
            <div class="nb-chips" role="group" aria-label="{{ __('Filtrer') }}">
                @foreach($filters as $key => [$icon, $label])
                    <button type="button" class="nb-chip" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}"><i class="ico nb-chip__ico" aria-hidden="true">{!! $nbIco[$key] !!}</i>{{ __($label) }}</button>
                @endforeach
            </div>
            <div class="nb-right">
                {{-- Rayon : sur ordinateur il est dans la carte ; ici pour le mobile et la tablette. --}}
                <div class="nb-seg nb-seg--m" role="group" aria-label="{{ __('Rayon') }}" data-radius>
                    @foreach([2, 5, 10, 25, 50] as $r)
                        <button type="button" data-r="{{ $r }}" aria-pressed="{{ $r === 10 ? 'true' : 'false' }}">{{ $r }} km</button>
                    @endforeach
                </div>
                <label class="nb-open">
                    <input type="checkbox" id="nb-open" class="sr-only" checked>
                    <span class="nb-switch" aria-hidden="true"></span>{{ __('Ouvert maintenant') }}
                </label>
            </div>
        </div>
    </div>

    @if($nbEmbedded)
        <button type="button" class="nb-toggle" id="nb-toggle" aria-controls="nb-split"><x-icon name="map" /><span>{{ __('Carte') }}</span></button>
    @endif

    <div class="nb-split" id="nb-split">
        <div class="nb-pane">
            <div id="nb-status">
                <div class="nb-welcome">
                    <div class="nb-welcome__top">
                        <div class="nb-welcome__photo" aria-hidden="true">
                            <img src="{{ asset('images/nearby/welcome-lagune.jpg') }}" alt="" loading="lazy">
                            <svg class="nb-welcome__wave" viewBox="0 0 100 400" preserveAspectRatio="none" focusable="false"><path d="M0 0H62C28 70 30 140 52 210S78 330 40 400H0Z"/></svg>
                        </div>
                        <svg class="nb-welcome__trail" viewBox="0 0 330 80" aria-hidden="true" focusable="false">
                            <path d="M56 42C110 66 150 20 205 30S270 26 322 52" fill="none" stroke="#fff" stroke-width="2.6" stroke-dasharray="7 7" stroke-linecap="round" opacity=".85"/>
                            <path d="M150 26a6 6 0 0 0-6 6c0 4.2 5 9.3 5.6 9.8.2.2.6.2.8 0 .6-.5 5.6-5.6 5.6-9.8a6 6 0 0 0-6-6zm0 3.6a2.4 2.4 0 1 1 0 4.8 2.4 2.4 0 0 1 0-4.8z" fill="none" stroke="#fff" stroke-width="2" opacity=".9"/>
                        </svg>
                        <span class="nb-welcome__pin" aria-hidden="true">{!! $nbIco['pin'] !!}</span>
                        <div class="nb-welcome__txt">
                            <{{ $nbEmbedded ? 'h3' : 'h2' }}>{{ __('Où êtes-vous ?') }}</{{ $nbEmbedded ? 'h3' : 'h2' }}>
                            <p>{{ __('Partagez votre position pour explorer les meilleurs lieux autour de vous.') }}</p>
                            <button type="button" class="nb-welcome__go" data-nb-locate>{!! $nbIco['send'] !!}{{ __('Utiliser ma position') }}</button>
                        </div>
                        <svg class="nb-welcome__foot" viewBox="0 0 600 40" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M0 40H600V0C520 34 440 40 330 40Z"/></svg>
                    </div>
                    <div class="nb-welcome__body">
                        <p class="nb-welcome__or"><span>{{ __('ou choisissez une ville') }}</span></p>
                        <div class="nb-quick">
                            @foreach($quickCities as $c)
                                <button type="button" data-quick="{{ $c['lat'] }},{{ $c['lng'] }}">
                                    <span class="nb-quick__img">{!! $nbIco['pin'] !!}@if(! empty($cityThumbs[$c['id']]))<img src="{{ $cityThumbs[$c['id']] }}" alt="" loading="lazy">@endif</span>
                                    <span class="nb-quick__name">{{ $c['name'] }}</span>
                                    <span class="nb-quick__go" aria-hidden="true">{!! $nbIco['chev'] !!}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
            <ul id="nb-list" aria-live="polite"></ul>
        </div>
        <div class="nb-mapwrap" id="nb-mapwrap">
            <div id="nb-map"></div>
            {{-- Habillage de la carte : Carte / Liste, rayon, plein écran, zoom, localisation et légende des catégories. --}}
            <div class="nb-mapui nb-mapui--top">
                <div class="nb-view" role="group" aria-label="{{ __('Affichage') }}">
                    <button type="button" data-nb-view="map" aria-pressed="true">{!! $nbIco['map'] !!}{{ __('Carte') }}</button>
                    <button type="button" data-nb-view="list" aria-pressed="false">{!! $nbIco['list'] !!}{{ __('Liste') }}</button>
                </div>
            </div>
            <div class="nb-mapui nb-mapui--tr">
                <div class="nb-seg" role="group" aria-label="{{ __('Rayon') }}" data-radius>
                    @foreach([2, 5, 10, 25, 50] as $r)
                        <button type="button" data-r="{{ $r }}" aria-pressed="{{ $r === 10 ? 'true' : 'false' }}">{{ $r }} km</button>
                    @endforeach
                </div>
                <button type="button" class="nb-mapbtn" data-nb-full title="{{ __('Plein écran') }}" aria-label="{{ __('Plein écran') }}">{!! $nbIco['full'] !!}</button>
            </div>
            <div class="nb-mapui nb-mapui--zoom">
                <button type="button" class="nb-mapbtn" data-nb-zoom="1" aria-label="{{ __('Zoom avant') }}">{!! $nbIco['plus'] !!}</button>
                <button type="button" class="nb-mapbtn" data-nb-zoom="-1" aria-label="{{ __('Zoom arrière') }}">{!! $nbIco['minus'] !!}</button>
            </div>
            <button type="button" class="nb-mapui__locate" data-nb-map-locate title="{{ __('Me localiser') }}" aria-label="{{ __('Me localiser') }}">{!! $nbIco['target'] !!}</button>
            <ul class="nb-mapui nb-mapui--legend" aria-label="{{ __('Légende') }}">
                @foreach(array_slice($filters, 1, null, true) as $key => [$icon, $label])
                    <li class="nb-mk--{{ $key }}"><span>{!! $nbIco[$key] !!}</span>{{ __($label) }}</li>
                @endforeach
            </ul>
        </div>
    </div>

    @if($nbEmbedded)
        <a href="{{ route('nearby.index') }}" class="nb-more">{{ __('Ouvrir Autour de moi en plein écran') }} <x-icon name="arrow-right" /></a>
    @endif
</{{ $nbEmbedded ? 'section' : 'main' }}>

@unless($nbEmbedded)
    <div class="nb-band" aria-hidden="true"></div>
    <button type="button" class="nb-toggle" id="nb-toggle" aria-controls="nb-split"><x-icon name="map" /><span>{{ __('Carte') }}</span></button>
@endunless

{{-- Icônes réutilisées par le script (rendu côté serveur, copiées dans la liste). --}}
<template id="nb-ic">
    <span data-ic="walk"><x-icon name="walking" /></span>
    <span data-ic="drive"><x-icon name="car" /></span>
    <span data-ic="dist"><x-icon name="routing" /></span>
    <span data-ic="ok"><x-icon name="verified-check" /></span>
    <span data-ic="star"><x-icon name="star" /></span>
    <span data-ic="img"><x-icon name="gallery" /></span>
    <span data-ic="info"><x-icon name="info-circle" /></span>
    <span data-ic="go"><x-icon name="streets-navigation" /></span>
    <span data-ic="gps"><x-icon name="gps" /></span>
    <span data-ic="city"><x-icon name="city" /></span>
    <span data-ic="arrow"><x-icon name="alt-arrow-right" /></span>
    {{-- Icônes des marqueurs : les mêmes que les filtres, pour reconnaître la catégorie d'un coup d'œil. --}}
    @foreach($filters as $key => [$icon, $label])
        <span data-ic="f-{{ $key }}"><i class="ico" aria-hidden="true">{!! $nbIco[$key] !!}</i></span>
    @endforeach
</template>

<script>
(function () {
    const API = @json(route('nearby.places'));
    const KEY = @json(config('services.google_maps.browser_key'));
    const MAP_ID = @json(config('services.google_maps.map_id'));
    const LANG = @json(app()->getLocale());
    const EMBEDDED = @json($nbEmbedded);
    const T = {
        loading: {{ \Illuminate\Support\Js::from(__('Recherche des lieux autour de vous…')) }},
        none: {{ \Illuminate\Support\Js::from(__('Rien de proche dans ce rayon. Élargissez le rayon ou désactivez « Ouvert maintenant ».')) }},
        error: {{ \Illuminate\Support\Js::from(__('Impossible de charger les lieux. Réessayez.')) }},
        denied: {{ \Illuminate\Support\Js::from(__('Localisation refusée : choisissez une ville dans la liste.')) }},
        unavailable: {{ \Illuminate\Support\Js::from(__('Position introuvable pour le moment (GPS désactivé ou signal faible). Choisissez une ville ci-dessous.')) }},
        timeout: {{ \Illuminate\Support\Js::from(__('La localisation prend trop de temps. Réessayez ou choisissez une ville ci-dessous.')) }},
        unsupported: {{ \Illuminate\Support\Js::from(__('Votre navigateur ne permet pas la localisation : choisissez une ville ci-dessous.')) }},
        youAre: {{ \Illuminate\Support\Js::from(__('Vous êtes à')) }},
        around: {{ \Illuminate\Support\Js::from(__('Autour du centre de')) }},
        gpsPos: {{ \Illuminate\Support\Js::from(__('Position GPS')) }},
        precision: {{ \Illuminate\Support\Js::from(__('précision')) }},
        inCity: {{ \Illuminate\Support\Js::from(__('dans votre ville')) }},
        inThisCity: {{ \Illuminate\Support\Js::from(__('dans cette ville')) }},
        here: {{ \Illuminate\Support\Js::from(__('Dans votre ville')) }},
        unknownCity: {{ \Illuminate\Support\Js::from(__('Hors des villes du site : lieux les plus proches de vous')) }},
        nearCities: {{ \Illuminate\Support\Js::from(__('Villes voisines')) }},
        dirs: {{ \Illuminate\Support\Js::from([__('Nord'), __('Nord-Est'), __('Est'), __('Sud-Est'), __('Sud'), __('Sud-Ouest'), __('Ouest'), __('Nord-Ouest')]) }},
        widened: {{ \Illuminate\Support\Js::from(__('Peu de lieux dans ce rayon : recherche élargie à')) }},
        sorted: {{ \Illuminate\Support\Js::from(__('du plus proche au plus éloigné')) }},
        open: {{ \Illuminate\Support\Js::from(__('Ouvert')) }},
        closed: {{ \Illuminate\Support\Js::from(__('Fermé')) }},
        until: {{ \Illuminate\Support\Js::from(__('jusqu\'à')) }},
        opensAt: {{ \Illuminate\Support\Js::from(__('ouvre à')) }},
        walk: {{ \Illuminate\Support\Js::from(__('à pied')) }},
        drive: {{ \Illuminate\Support\Js::from(__('en voiture')) }},
        go: {{ \Illuminate\Support\Js::from(__('Y aller')) }},
        see: {{ \Illuminate\Support\Js::from(__('Voir et réserver')) }},
        found: {{ \Illuminate\Support\Js::from(__('lieux trouvés')) }},
        verified: {{ \Illuminate\Support\Js::from(__('Vérifié')) }},
        you: {{ \Illuminate\Support\Js::from(__('Vous êtes ici')) }},
        youShort: {{ \Illuminate\Support\Js::from(__('Vous')) }},
        at: {{ \Illuminate\Support\Js::from(__('Il est')) }},
        map: {{ \Illuminate\Support\Js::from(__('Carte')) }},
        list: {{ \Illuminate\Support\Js::from(__('Liste')) }},
    };
    const $ = (s) => document.querySelector(s);
    // gps : la position vient du GPS (quartier et ville détectés) ; sinon centre d'une ville choisie.
    // auto : rayon élargi par le serveur s'il y a trop peu de lieux, tant que l'utilisateur n'a pas choisi un rayon.
    const state = { lat: null, lng: null, filter: 'all', open: true, radius: 10, places: [], gps: false, accuracy: null, auto: true, where: null };
    const WELCOME = document.getElementById('nb-status').innerHTML;
    let map = null, markers = [], me = null, Adv = null, ctrl = null;

    // Icônes Solar rendues côté serveur.
    const IC = {};
    document.getElementById('nb-ic').content.querySelectorAll('[data-ic]').forEach(s => IC[s.dataset.ic] = s.innerHTML);

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmtMin = (m) => m < 60 ? m + ' min' : Math.floor(m / 60) + ' h ' + String(m % 60).padStart(2, '0');

    // Une seule promesse partagée : la carte et la localisation automatique démarrent en même temps,
    // et un second chargement du script Google casse le premier (« Loader.provide not called »).
    let mapsPromise = null, mapPromise = null;
    function loadMaps() {
        if (!KEY) return Promise.resolve(false);
        if (window.google?.maps?.importLibrary) return Promise.resolve(true);
        return mapsPromise ??= new Promise(res => {
            window.__tiNearbyReady = () => res(true);
            const s = document.createElement('script');
            s.src = 'https://maps.googleapis.com/maps/api/js?' + new URLSearchParams({ key: KEY, loading: 'async', callback: '__tiNearbyReady', language: LANG, region: 'CI', v: 'weekly' });
            s.async = true; s.onerror = () => res(false); document.head.appendChild(s);
        });
    }

    function ensureMap() {
        return mapPromise ??= (async () => {
            if (!(await loadMaps())) return false;
            const [{ Map }, { AdvancedMarkerElement }] = await Promise.all([google.maps.importLibrary('maps'), google.maps.importLibrary('marker')]);
            Adv = AdvancedMarkerElement;
            map = new Map($('#nb-map'), { center: { lat: 5.345, lng: -4.024 }, zoom: 12, mapId: MAP_ID, gestureHandling: EMBEDDED ? 'cooperative' : 'greedy', clickableIcons: false, disableDefaultUI: true }); // zoom, plein écran : boutons de la page
            map.addListener('zoom_changed', () => $('#nb-map').classList.toggle('is-far', map.getZoom() < 13));
            return true;
        })().catch(() => false); // carte indisponible : la liste s'affiche quand même
    }

    function status(p) {
        if (p.open === 'open') return '<span class="nb-open-pill is-open">' + T.open + (p.until ? ' · ' + T.until + ' ' + esc(p.until) : '') + '</span>';
        if (p.open === 'closed') return '<span class="nb-open-pill is-closed">' + T.closed + (p.until ? ' · ' + T.opensAt + ' ' + esc(p.until) : '') + '</span>';
        return '';
    }
    const msg = (text) => '<div class="nb-msg">' + IC.info + '<span>' + text + '</span></div>';
    const fmtKm = (km) => km < 1 ? Math.round(km * 1000) + ' m' : km.toFixed(1).replace('.', ',') + ' km';

    // Bandeau « Vous êtes à Cocody, Abidjan » (GPS) ou « Autour du centre de Grand-Bassam » (ville choisie).
    // Direction approximative d'une ville (8 secteurs), pour situer les villes voisines : « Est », « Sud-Ouest »…
    function direction(la1, ln1, la2, ln2) {
        const r = Math.PI / 180, y = Math.sin((ln2 - ln1) * r) * Math.cos(la2 * r);
        const x = Math.cos(la1 * r) * Math.sin(la2 * r) - Math.sin(la1 * r) * Math.cos(la2 * r) * Math.cos((ln2 - ln1) * r);
        const deg = (Math.atan2(y, x) / r + 360) % 360;
        return { deg: Math.round(deg), label: T.dirs[Math.round(deg / 45) % 8] };
    }

    function whereBanner() {
        const w = state.where;
        if (!w) return '';
        const place = state.gps ? (w.label || w.city?.name || '') : (w.city?.name || w.label || '');
        const kicker = state.gps ? (place ? T.youAre : T.unknownCity) : T.around;
        const meta = state.gps ? T.gpsPos + (state.accuracy ? ' · ' + T.precision + ' ± ' + fmtKm(state.accuracy / 1000) : '') : '';
        const count = w.city && state.inCity ? `<div class="nb-where__count"><b>${state.inCity}</b><span>${state.gps ? T.inCity : T.inThisCity}</span></div>` : '';
        const near = (w.nearby_cities || []).map(c => {
            const d = direction(state.lat, state.lng, c.lat, c.lng);
            return `<button type="button" data-near="${c.lat},${c.lng}" data-id="${c.id}" title="${esc(c.name)}">
                <b>${esc(c.name)}</b>
                <small><em>${fmtKm(c.km)}</em><span class="nb-dir" style="transform:rotate(${d.deg}deg)" aria-hidden="true">↑</span>${d.label}</small>
                <span class="nb-go" aria-hidden="true">${IC.arrow}</span>
            </button>`;
        }).join('');
        return `<div class="nb-where">
            <div class="nb-where__row">
                <span class="nb-where__ico">${state.gps ? IC.gps : IC.city}</span>
                <div class="nb-where__txt"><p class="nb-where__kicker">${kicker}</p>${place ? `<p class="nb-where__place" title="${esc(place)}">${esc(place)}</p>` : ''}${meta ? `<p class="nb-where__meta">${esc(meta)}</p>` : ''}</div>
                ${count}
            </div>
            ${near ? `<div class="nb-where__near"><p class="nb-where__near-label">${T.nearCities}</p><div class="nb-where__cities">${near}</div></div>` : ''}
        </div>`;
    }

    function render() {
        const list = $('#nb-list');
        const places = state.places;
        const note = state.widened ? '<div class="nb-note">' + IC.info + '<span>' + T.widened + ' ' + state.radius + ' km.</span></div>' : '';
        $('#nb-status').innerHTML = whereBanner() + note + (places.length
            ? '<div class="nb-status"><span><b>' + places.length + '</b> ' + T.found + ' · ' + T.sorted + '</span><span>' + T.at + ' ' + esc(state.now || '') + '</span></div>'
            : msg(T.none));
        list.innerHTML = places.map((p, i) => `
            <li class="nb-item" data-i="${i}">
                <div class="nb-item__img">${p.image ? `<img src="${esc(p.image)}" alt="" loading="lazy">` : IC.img}<span class="nb-item__n">${i + 1}</span></div>
                <div class="nb-item__body">
                    <p class="nb-item__type">${esc(p.type_label)}${p.verified ? '<span class="is-ok">' + IC.ok + T.verified + '</span>' : ''}${p.rating ? '<span class="nb-item__rate">' + IC.star + p.rating + '</span>' : ''}</p>
                    <p class="nb-item__title">${esc(p.title)}</p>
                    ${p.city ? `<p class="nb-item__city">${esc(p.city)}${p.in_city && state.gps ? '<span class="nb-item__here">' + T.here + '</span>' : ''}</p>` : ''}
                    ${status(p)}
                    <div class="nb-times">
                        <span class="is-dist">${IC.dist}${fmtKm(p.km)}</span>
                        <span>${IC.walk}${fmtMin(p.walk_min)} ${T.walk}</span>
                        <span>${IC.drive}${fmtMin(p.drive_min)}</span>
                    </div>
                    <div class="nb-actions">
                        <a href="${esc(p.url)}" class="is-main">${T.see}</a>
                        <a href="${esc(p.directions)}" target="_blank" rel="noopener" class="is-line">${IC.go}${T.go}</a>
                    </div>
                </div>
            </li>`).join('');
        list.querySelectorAll('.nb-item').forEach(li => {
            li.addEventListener('mouseenter', () => focus(+li.dataset.i, false));
            li.addEventListener('click', e => { if (!e.target.closest('a')) focusOnMap(+li.dataset.i); });
        });
        drawMarkers();
    }

    // Famille (filtre) de chaque type de fiche : donne l'icône et la couleur du marqueur.
    const FAMILY = { restaurant: 'eat', accommodation: 'sleep', site: 'visit', experience: 'visit', event: 'visit', leisure: 'leisure', transport: 'move', agency: 'move' };

    // Petit explorateur (casquette orange, chemise verte, sac à dos) : la position de l'utilisateur.
    const AVATAR = '<svg viewBox="0 0 52 52" aria-hidden="true">'
        + '<path d="M17 41l3 11M35 41l-3 11" stroke="#EB6E00" stroke-width="3.2" stroke-linecap="round"/>'
        + '<path d="M7 53c1.2-11 8.4-17 19-17s17.8 6 19 17z" fill="#006B3F"/>'
        + '<path d="M21.5 36.5L26 42l4.5-5.5" fill="none" stroke="#fff" stroke-width="1.8" stroke-linejoin="round"/>'
        + '<rect x="22" y="29" width="8" height="8" rx="3" fill="#7A4524"/>'
        + '<circle cx="26" cy="22.5" r="10" fill="#8D5524"/>'
        + '<path d="M15.6 21a10.4 10.4 0 0 1 20.8 0z" fill="#EB6E00"/>'
        + '<path d="M26 20.6h11.5c1.6 0 2.6 1.6 1.4 2.4H26z" fill="#B85600"/>'
        + '<circle cx="22.6" cy="25" r="1.3" fill="#24140B"/><circle cx="29.2" cy="25" r="1.3" fill="#24140B"/>'
        + '<path d="M23.2 28.6q2.8 2 5.6 0" fill="none" stroke="#24140B" stroke-width="1.3" stroke-linecap="round"/>'
        + '</svg>';

    let accuracyCircle = null;
    function drawMe() {
        if (!map || !Adv || state.lat === null) return;
        const pos = { lat: state.lat, lng: state.lng };
        if (!me) {
            const el = document.createElement('div');
            el.className = 'nb-me';
            me = new Adv({ map, position: pos, content: el, zIndex: 9999 });
        } else {
            me.position = pos; me.map = map;
        }
        // GPS : l'explorateur ; ville choisie à la main : repère de ville (l'utilisateur n'y est pas forcément).
        const mode = state.gps ? 'gps' : 'city';
        if (me.content.dataset.mode !== mode) {
            me.content.dataset.mode = mode;
            me.content.classList.toggle('is-city', mode === 'city');
            me.content.innerHTML = (mode === 'gps' ? '<span class="nb-me__halo"></span>' : '') + '<span class="nb-me__tag"></span><span class="nb-me__face">' + (mode === 'gps' ? AVATAR : IC.city) + '</span><span class="nb-me__tip"></span>';
        }
        // GPS : « Vous », sinon centre de la ville choisie.
        me.content.querySelector('.nb-me__tag').textContent = state.gps ? T.youShort : (state.where?.city?.name || T.you);
        me.title = state.gps ? T.you : '';
        // Zone de précision GPS (cercle léger), seulement si elle est utile (> 30 m).
        if (state.gps && state.accuracy > 30 && google.maps.Circle) {
            accuracyCircle ??= new google.maps.Circle({ map, clickable: false, strokeColor: '#006B3F', strokeOpacity: .35, strokeWeight: 1, fillColor: '#006B3F', fillOpacity: .08 });
            accuracyCircle.setCenter(pos); accuracyCircle.setRadius(state.accuracy); accuracyCircle.setMap(map);
        } else {
            accuracyCircle?.setMap(null);
        }
    }

    function drawMarkers() {
        if (!map || !Adv) return;
        markers.forEach(m => m.map = null); markers = [];
        const bounds = new google.maps.LatLngBounds();
        if (state.lat !== null) { drawMe(); bounds.extend({ lat: state.lat, lng: state.lng }); }
        state.places.slice(0, 40).forEach((p, i) => {
            const fam = FAMILY[p.type] || 'visit';
            const el = document.createElement('div');
            el.className = 'nb-mk nb-mk--' + fam + ' is-new' + (p.open === 'open' ? ' is-open' : p.open === 'closed' ? ' is-closed' : '');
            el.style.animationDelay = Math.min(i, 15) * 25 + 'ms';
            el.addEventListener('animationend', () => el.classList.remove('is-new'), { once: true }); // sinon l'animation bloque l'agrandissement au survol
            el.innerHTML = '<span class="nb-mk__head">' + (IC['f-' + fam] || '') + '<span class="nb-mk__n">' + (i + 1) + '</span></span>'
                + '<span class="nb-mk__tip"></span>'
                + '<span class="nb-mk__lbl"><span class="nb-mk__t">' + esc(p.title) + '</span><span>' + fmtMin(p.walk_min <= 25 ? p.walk_min : p.drive_min) + '</span></span>';
            const m = new Adv({ map, position: { lat: p.lat, lng: p.lng }, content: el, title: p.title, zIndex: 100 - i });
            m.addListener('click', () => focus(i, true));
            markers.push(m);
            if (i < 12) bounds.extend({ lat: p.lat, lng: p.lng });
        });
        if (!bounds.isEmpty()) { map.fitBounds(bounds, 70); if (map.getZoom() > 16) map.setZoom(16); }
    }

    function focus(i, scroll) {
        document.querySelectorAll('.nb-item').forEach(li => li.classList.toggle('is-active', +li.dataset.i === i));
        markers.forEach((m, j) => { m.content.classList.toggle('is-active', j === i); m.zIndex = j === i ? 1000 : 100 - j; });
        if (scroll) {
            if (split.classList.contains('show-map') && window.matchMedia('(max-width: 1023px)').matches) setView(false);
            const li = document.querySelector(`.nb-item[data-i="${i}"]`);
            // Dans l'accueil, la liste défile dans son propre cadre : la page ne saute pas.
            if (li && EMBEDDED && !window.matchMedia('(max-width: 1023px)').matches) { const pane = li.closest('.nb-pane'); pane.scrollTo({ top: li.offsetTop - pane.offsetTop - 12, behavior: 'smooth' }); }
            else li?.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }
    function focusOnMap(i) {
        focus(i, false);
        const p = state.places[i];
        if (map && p) map.panTo({ lat: p.lat, lng: p.lng });
    }

    async function load() {
        if (state.lat === null) return;
        ctrl?.abort(); ctrl = new AbortController();
        $('#nb-status').innerHTML = '<div class="nb-status"><span>' + T.loading + '</span></div>';
        $('#nb-list').innerHTML = '<li class="nb-skel"></li><li class="nb-skel"></li><li class="nb-skel"></li>';
        try {
            const q = new URLSearchParams({ lat: state.lat, lng: state.lng, radius: state.radius, filter: state.filter, open_now: state.open ? 1 : 0, gps: state.gps ? 1 : 0, auto: state.auto ? 1 : 0 });
            const r = await fetch(API + '?' + q, { headers: { Accept: 'application/json' }, signal: ctrl.signal });
            const data = await r.json();
            state.places = data.places || []; state.now = data.now; state.where = data.where || null;
            state.widened = !!data.widened; state.inCity = data.in_city || 0;
            if (data.radius_used) { state.radius = +data.radius_used; syncRadius(); }
            syncCity();
            await ensureMap();
            render();
        } catch (e) {
            if (e.name !== 'AbortError') { $('#nb-status').innerHTML = msg(T.error); $('#nb-list').innerHTML = ''; }
        }
    }

    function syncRadius() {
        document.querySelectorAll('[data-radius] [data-r]').forEach(x => x.setAttribute('aria-pressed', +x.dataset.r === state.radius ? 'true' : 'false'));
    }
    // La liste des villes affiche la ville détectée (ou choisie).
    function syncCity() {
        const id = state.where?.city?.id, sel = $('#nb-city');
        const opt = id ? sel.querySelector(`option[data-id="${id}"]`) : null;
        sel.value = opt ? opt.value : '';
    }

    // Nouvelle position : rayon de départ et élargissement automatique réactivés.
    function setPosition(lat, lng, gps = false, accuracy = null) {
        Object.assign(state, { lat, lng, gps, accuracy, auto: true, radius: 10 });
        document.getElementById('nb-mapwrap')?.classList.toggle('has-gps', gps); // masque « Me localiser » sur la carte
        if (!gps) stopWatch();
        syncRadius(); load();
    }

    // Suivi léger après la première position : on recharge seulement après un vrai déplacement (> 300 m).
    let watchId = null, lastLoad = 0;
    const movedKm = (a, b, c, d) => { const R = 6371, x = (c - a) * Math.PI / 180, y = (d - b) * Math.PI / 180; const h = Math.sin(x / 2) ** 2 + Math.cos(a * Math.PI / 180) * Math.cos(c * Math.PI / 180) * Math.sin(y / 2) ** 2; return 2 * R * Math.asin(Math.sqrt(h)); };
    function startWatch() {
        if (watchId !== null || !navigator.geolocation?.watchPosition) return;
        watchId = navigator.geolocation.watchPosition(p => {
            if (!state.gps) return;
            const { latitude: la, longitude: ln, accuracy } = p.coords;
            if (movedKm(state.lat, state.lng, la, ln) > 0.3 && Date.now() - lastLoad > 30000) {
                lastLoad = Date.now(); Object.assign(state, { lat: la, lng: ln, accuracy }); load();
            } else {
                // Petit déplacement : l'avatar suit la position en direct, sans recharger les lieux.
                Object.assign(state, { lat: la, lng: ln, accuracy }); drawMe();
            }
        }, () => {}, { enableHighAccuracy: true, maximumAge: 30000 });
    }
    function stopWatch() { if (watchId !== null) { navigator.geolocation.clearWatch(watchId); watchId = null; } }

    // Échec de la localisation : message précis, et l'accueil (villes rapides) reste affiché pour la recherche manuelle.
    function locateFailed(text) {
        $('#nb-status').innerHTML = msg(text) + WELCOME;
        $('#nb-list').innerHTML = '';
        $('#nb-city').focus({ preventScroll: EMBEDDED });
    }

    function locate() {
        if (!navigator.geolocation || !window.isSecureContext) { locateFailed(T.unsupported); return; }
        $('#nb-status').innerHTML = '<div class="nb-status"><span>' + T.loading + '</span></div>';
        navigator.geolocation.getCurrentPosition(
            p => { lastLoad = Date.now(); setPosition(p.coords.latitude, p.coords.longitude, true, p.coords.accuracy); startWatch(); },
            err => locateFailed(err.code === 1 ? T.denied : err.code === 3 ? T.timeout : T.unavailable),
            { enableHighAccuracy: true, timeout: 12000, maximumAge: 60000 }
        );
    }

    // Bascule liste / carte (mobile et tablette).
    const split = document.getElementById('nb-split'), toggle = document.getElementById('nb-toggle');
    function setView(showMap) {
        split.classList.toggle('show-map', showMap);
        toggle.querySelector('span').textContent = showMap ? T.list : T.map;
        if (showMap) { if (!EMBEDDED) window.scrollTo({ top: split.offsetTop - 80, behavior: 'smooth' }); setTimeout(drawMarkers, 60); }
    }
    toggle.addEventListener('click', () => setView(!split.classList.contains('show-map')));

    $('#nb-locate').addEventListener('click', locate);
    document.querySelector('[data-nb-map-locate]')?.addEventListener('click', locate);

    // Commandes dessinées sur la carte : zoom, plein écran, Carte / Liste (ordinateur : amène la vue choisie à l'écran).
    document.querySelectorAll('[data-nb-zoom]').forEach(b => b.addEventListener('click', () => { if (map) map.setZoom(map.getZoom() + Number(b.dataset.nbZoom)); }));
    const mapwrap = document.getElementById('nb-mapwrap');
    document.querySelector('[data-nb-full]')?.addEventListener('click', () => {
        if (document.fullscreenElement) document.exitFullscreen?.();
        else mapwrap.requestFullscreen?.();
    });
    document.querySelectorAll('[data-nb-view]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('[data-nb-view]').forEach(x => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
        const target = b.dataset.nbView === 'list' ? split.querySelector('.nb-pane') : mapwrap;
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));
    // Vignette de ville introuvable : le repère reste visible à sa place.
    const brokenThumb = (img) => img.closest('.nb-quick__img')?.classList.add('is-broken');
    document.querySelectorAll('.nb-quick__img img').forEach(img => { if (img.complete && !img.naturalWidth) brokenThumb(img); });
    $('#nb-status').addEventListener('error', e => { if (e.target.tagName === 'IMG') brokenThumb(e.target); }, true);
    $('#nb-city').addEventListener('change', e => { if (!e.target.value) return; const [la, ln] = e.target.value.split(',').map(Number); setPosition(la, ln); });
    // Délégation : l'accueil et le bandeau sont réaffichés par le script (échec de localisation, villes voisines).
    $('#nb-status').addEventListener('click', e => {
        const b = e.target.closest('[data-nb-locate], [data-quick], [data-near]');
        if (!b) return;
        if (b.hasAttribute('data-nb-locate')) return locate();
        const [la, ln] = (b.dataset.quick || b.dataset.near).split(',').map(Number);
        setPosition(la, ln);
    });
    document.querySelectorAll('[data-radius] [data-r]').forEach(b => b.addEventListener('click', () => {
        // Rayon choisi par l'utilisateur : on le respecte (plus d'élargissement automatique).
        state.radius = +b.dataset.r; state.auto = false; syncRadius(); load();
    }));
    $('#nb-open').addEventListener('change', e => { state.open = e.target.checked; load(); });
    document.querySelectorAll('[data-filter]').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('[data-filter]').forEach(x => x.setAttribute('aria-pressed', x === b ? 'true' : 'false'));
        state.filter = b.dataset.filter; load();
    }));

    // Démarrage : sur la page dédiée tout de suite ; dans l'accueil, seulement à l'approche de la section
    // (la carte Google et la demande de position ne pèsent pas sur le haut de la page).
    function start() {
        ensureMap();
        // Localisation déjà autorisée : lancement direct, sans clic.
        navigator.permissions?.query({ name: 'geolocation' }).then(p => { if (p.state === 'granted') locate(); }).catch(() => {});
    }
    if (EMBEDDED && 'IntersectionObserver' in window) {
        const io = new IntersectionObserver(es => { if (es.some(e => e.isIntersecting)) { io.disconnect(); start(); } }, { rootMargin: '400px' });
        io.observe(document.getElementById('autour-de-moi'));
    } else {
        start();
    }
})();
</script>
