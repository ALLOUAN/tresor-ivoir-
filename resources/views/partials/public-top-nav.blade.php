@php
    $topContact = $siteBrand['contact'] ?? [];
    $topPhoneDisplay = !empty($topContact['phone_1']) ? $topContact['phone_1'] : '+225 27 22 48 36 90';
    $topPhoneHref = 'tel:'.preg_replace('/[^\d+]/', '', $topPhoneDisplay);
    $publicInfoPages = \Illuminate\Support\Facades\Schema::hasTable('information_pages')
        ? \App\Models\InformationPage::query()->orderBy('sort_order')->orderBy('id')->get()
        : collect();
    $publicInfoGuide = $publicInfoPages->firstWhere('slug', 'user-guide');
    $publicInfoFaq = $publicInfoPages->firstWhere('slug', 'faq');
    $publicNavItems = [
        ['label' => __('Accueil'),               'icon' => 'fas fa-house',            'href' => route('home'),               'active' => request()->routeIs('home')],
        ['label' => __('Tourisme'),              'icon' => 'fas fa-umbrella-beach',   'href' => route('tourist.cities'),     'active' => request()->routeIs('tourist.*')],
        [
            'label' => __('Résidences & Hôtels'), 'shortLabel' => __('Hôtels & Résidences'), 'icon' => 'fas fa-bed',
            'href' => route('accommodations.index'), 'dropdown' => true,
            'active' => request()->routeIs('accommodations.*') || (request()->routeIs('providers.index') && request()->get('categorie')),
        ],
        ['label' => __('Cultures & Traditions'), 'shortLabel' => __('Cultures'), 'icon' => 'fas fa-masks-theater',    'href' => route('cultural.peoples'),   'active' => request()->routeIs('cultural.*')],
        // Retiré de la barre du haut (reste dans le menu mobile).
        ['headerHidden' => true, 'label' => __('Annuaire'),              'icon' => 'fas fa-address-book',     'href' => route('providers.index'),    'active' => request()->routeIs('providers.*') && ! request()->get('categorie')],
        ['label' => __('Magazine'),              'icon' => 'fas fa-newspaper',        'href' => route('articles.index'),     'active' => request()->routeIs('articles.*') || request()->routeIs('discoveries.*')],
        ['label' => __('Événements'),            'icon' => 'fas fa-calendar-days',    'href' => route('events.index'),       'active' => request()->routeIs('events.*')],
    ];
    $publicNavItems[] = ['wideOnly' => true, 'label' => __('Autour de moi'), 'icon' => 'fas fa-location-crosshairs', 'href' => route('nearby.index'), 'active' => request()->routeIs('nearby.*')];
    // Offres groupées : lien affiché seulement quand au moins une offre est publiée.
    if (\Illuminate\Support\Facades\Schema::hasTable('bundles') && \App\Models\Bundle::active()->exists()) {
        $publicNavItems[] = ['wideOnly' => true, 'label' => __('Offres groupées'), 'icon' => 'fas fa-layer-group', 'href' => route('bundles.index'), 'active' => request()->routeIs('bundles.*')];
    }
    if (config('ai.enabled', true)) {
        $publicNavItems[] = ['wideOnly' => true, 'label' => __('Mon séjour'), 'icon' => 'fas fa-route', 'href' => route('trip.create'), 'active' => request()->routeIs('trip.*') || request()->routeIs('ai.*')];
    }
    // Secteurs d'activité racine (configurés depuis /admin/prestataires/categories) — alimente
    // dynamiquement le menu déroulant "Hôtels & Résidences" ; toute catégorie ajoutée/désactivée
    // depuis le back-office se répercute automatiquement ici, sans toucher au code.
    // Icône et accroche par secteur dans les menus (présentation seulement ; secteur inconnu : icône générique).
    $sectorMeta = [
        'restaurants' => ['chef-hat', __('Maquis, tables et saveurs')],
        'sites-touristiques' => ['map-point', __('Lieux à visiter et à comprendre')],
        'agences-voyages' => ['plane', __('Circuits et séjours organisés')],
        'loisirs-culture' => ['confetti', __('Activités, spectacles, détente')],
        'transports' => ['bus', __('Transferts, chauffeurs, location')],
        'art-creations' => ['palette', __('Œuvres d\'artistes ivoiriens')],
    ];
    $providerSectors = \App\Models\ProviderCategory::where('is_active', true)
        ->whereNull('parent_id')
        ->orderBy('sort_order')->orderBy('name_fr')
        ->get();
    // Chaque secteur ayant sa propre fiche riche (mirroir du système Hôtels) est redirigé vers sa
    // page dédiée plutôt que l'annuaire générique filtré ; les secteurs pas encore migrés vers ce
    // patron retombent sur l'annuaire (?categorie=...).
    $sectorUrl = function (\App\Models\ProviderCategory $sector): string {
        return match ($sector->slug) {
            'loisirs-culture' => route('leisure.index'),
            'art-creations' => route('art.index'),
            'restaurants' => route('restaurant.index'),
            'sites-touristiques' => route('tourist-experience.index'),
            'agences-voyages' => route('travel-agency.index'),
            'transports' => route('transport-company.index'),
            default => route('providers.index', ['categorie' => $sector->slug]),
        };
    };
    $publicGalleryActive = request()->routeIs('gallery.public');
    $publicMediaActive = $publicGalleryActive || request()->routeIs('gallery.public.*', 'videos.*', 'comics.*', 'films.*');
    $headerImage = $headerImage ?? (\Illuminate\Support\Facades\Schema::hasTable('header_images')
        ? \App\Models\HeaderImage::query()->find(1)
        : null);
    $activeFlashInfos = \Illuminate\Support\Facades\Schema::hasTable('flash_infos')
        ? \App\Models\FlashInfo::currentlyVisible()->orderBy('display_order')->orderByDesc('id')->get()
        : collect();
@endphp

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Roboto+Condensed:wght@400;700&display=swap">
<style>
    .font-plus { font-family: 'Montserrat', 'Montserrat', system-ui, sans-serif; }

    /* ── Top bar ─────────────────────────────────────────── */
    .public-topbar {
        position: relative;
        isolation: isolate;
        /* Orange Ivoire foncé (texte blanc lisible, contraste AA) : avec l'en-tête blanc et le Flash info vert
           en dessous, le haut du site reprend l'ordre du drapeau — orange, blanc, vert. */
        background-color: #B85600;
        /* Mêmes frises que le Flash info (losanges en haut, chevrons en bas), en blanc translucide. */
        background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' width='56' height='14' viewBox='0 0 56 14'><path d='M14 2 l5 5 l-5 5 l-5 -5 z' fill='none' stroke='%23E6F0EA' stroke-opacity='.26' stroke-width='1.2'/><path d='M14 5 l2 2 l-2 2 l-2 -2 z' fill='%23FFFFFF' fill-opacity='.35'/><circle cx='42' cy='7' r='1.3' fill='%23E6F0EA' fill-opacity='.3'/></svg>"), url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' width='56' height='12' viewBox='0 0 56 12'><path d='M30 9 l5 -5 l5 5 l5 -5 l5 5' fill='none' stroke='%23FFFFFF' stroke-opacity='.18' stroke-width='1.3'/><circle cx='8' cy='6' r='1.2' fill='%23E6F0EA' fill-opacity='.28'/></svg>");
        background-size: 56px 14px, 56px 12px;
        background-position: 0 3px, 28px calc(100% - 5px);
        background-repeat: repeat-x, repeat-x;
        border-bottom: 1px solid rgba(255,255,255,0.14);
    }
    .public-topbar > * { position: relative; z-index: 1; }
    .public-slogan-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.3rem 0;
    }
    .public-pulse-dot {
        width: 7px; height: 7px; border-radius: 9999px;
        background: #ffffff;
    }
    @keyframes publicPulse {
        0%, 100% { opacity: 1; transform: scale(1); }
        50% { opacity: 0.65; transform: scale(0.92); }
    }
    /* Couleurs fixées en CSS pur (et non via classes Tailwind text-green-*) :
       le pont de thème clair (theme-light-bridge) réécrit ces classes en vert
       très foncé pour les usages sur fond clair, ce qui les rendait quasi
       invisibles sur ce bandeau à fond vert foncé. */
    .public-slogan-text { color: #FFFFFF; }
    /* Liens de la barre orange : pastilles en aplat (fond plus foncé que la barre, fin contour clair) ;
       au survol, la pastille passe en crème et le texte en orange de la charte. */
    .public-topbar-action {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        height: 32px;
        padding: 0 0.85rem;
        border-radius: 999px;
        border: 1px solid rgba(255,255,255,0.32);
        background: rgba(255,255,255,0.1);
        font-size: 12px;
        font-weight: 600;
        color: #FFFFFF;
        transition: color .15s ease, background-color .15s ease, border-color .15s ease;
    }
    .public-topbar-action:hover,
    .public-topbar-action:focus-visible {
        color: #B85600;
        background: #FFFFFF;
        border-color: #FFFFFF;
        outline: none;
    }
    .public-topbar-action i { font-size: 11px; color: #FFFFFF; transition: color .15s ease; }
    .public-topbar-action:hover i,
    .public-topbar-action:focus-visible i { color: #EB6E00; }

    /* ── Flash info ticker ───────────────────────────────── */
    /* Bandeau d'annonces sobre : fond encre plat, pastille orange, texte lisible.
       Les calques décoratifs (.flash-ticker-sheen / -accent) restent dans le markup mais sont neutres. */
    /* Frises tissées (losanges en haut, chevrons en bas, d'après les pagnes akan et baoulés) en couleurs du site ; la ligne de texte reste dégagée. */
    /* Vert nuit de la charte, trame de losanges orange très discrète : le bandeau se détache de l'en-tête blanc. */
    .flash-ticker-bg { background-color: #0E3B2A; background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' width='56' height='14' viewBox='0 0 56 14'><path d='M14 2 l5 5 l-5 5 l-5 -5 z' fill='none' stroke='%23EB6E00' stroke-opacity='.22' stroke-width='1.2'/><circle cx='42' cy='7' r='1.3' fill='%23FFFFFF' fill-opacity='.12'/></svg>"); background-size: 56px 14px; background-position: 0 50%; background-repeat: repeat-x; }
    .flash-ticker-sheen,
    .flash-ticker-accent { display: none; }
    /* Lisière kita (3 px) sous le bandeau */
    .flash-ticker-accent-bottom { height: 3px !important; background-color: #EB6E00; background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' width='48' height='3'><rect width='16' height='3' fill='%23EB6E00'/><rect x='16' width='6' height='3' fill='%23EB6E00'/><rect x='22' width='14' height='3' fill='%23006B3F'/><rect x='36' width='4' height='3' fill='%23C3DACD'/><rect x='40' width='8' height='3' fill='%23EB6E00'/></svg>"); background-size: 48px 3px; }
    .flash-ticker > .relative { min-height: 0 !important; padding-top: .55rem !important; padding-bottom: .55rem !important; }

    .flash-ticker-badge {
        position: relative;
        display: inline-flex; align-items: center; gap: 10px;
        padding: 4px 12px 4px 4px;
        border-radius: 999px;
        background: #EB6E00;
    }
    .flash-ticker-badge-orb {
        position: relative;
        width: 28px; height: 28px;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 999px;
        background: rgba(255,255,255,.18);
        flex-shrink: 0;
    }
    /* Point « en direct » qui pulse dans la pastille. */
    .flash-ticker-badge-orb::after { content: ''; width: 8px; height: 8px; border-radius: 999px; background: #fff; animation: flash-live 1.6s ease-out infinite; }
    .flash-ticker-badge-icon { display: none; }
    @keyframes flash-live { 0% { box-shadow: 0 0 0 0 rgba(255,255,255,.7); } 100% { box-shadow: 0 0 0 8px rgba(255,255,255,0); } }
    .flash-ticker-badge-ring { display: none; }
    .flash-ticker-badge-icon {
        position: relative;
        font-size: 12px;
        color: #ffffff;
    }
    .flash-ticker-badge-copy {
        position: relative;
        display: flex; align-items: baseline; gap: 6px;
        font-size: 12px; font-weight: 700; letter-spacing: .12em;
        white-space: nowrap;
    }
    .flash-ticker-badge-live { color: #fff; text-transform: uppercase; }
    .flash-ticker-badge-title { color: rgba(255,255,255,.85); text-transform: uppercase; font-weight: 600; }

    .flash-ticker-track {
        -webkit-mask-image: none;
                mask-image: none;
    }

    @keyframes flash-ticker-marquee {
        from { transform: translateX(0); }
        to   { transform: translateX(-50%); }
    }
    .flash-ticker-scroll {
        animation-name: flash-ticker-marquee;
        animation-timing-function: linear;
        animation-iteration-count: infinite;
    }
    .flash-ticker-track:hover .flash-ticker-scroll,
    .flash-ticker-track:focus-within .flash-ticker-scroll { animation-play-state: paused; }

    .flash-ticker-item {
        display: inline-flex; align-items: center;
        padding: 4px 14px;
        border-radius: 6px;
        font-size: 14px; font-weight: 500;
        color: #FFFFFF;
        text-decoration: none;
        transition: color .15s ease, background-color .15s ease;
    }
    a.flash-ticker-item:hover {
        color: #FFFFFF;
        background: rgba(255,255,255,.1);
        text-decoration: underline;
        text-underline-offset: 3px;
    }
    .flash-ticker-marker {
        width: 6px; height: 6px; border-radius: 999px;
        margin-right: 10px; flex-shrink: 0;
        background: #C3DACD;
    }
    .flash-ticker-item--info    .flash-ticker-marker { background: #7cc4ee; }
    .flash-ticker-item--success .flash-ticker-marker { background: #4CC38A; }
    .flash-ticker-item--warning .flash-ticker-marker { background: #EB6E00; }
    .flash-ticker-item--urgent  .flash-ticker-marker { background: #f2797b; }
    /* Séparateur : petit losange ocre, en écho à la trame */
    .flash-ticker-sep {
        width: 6px; height: 6px;
        margin: 0 14px;
        flex-shrink: 0;
        display: inline-block;
        border-radius: 1px;
        transform: rotate(45deg);
        background: #EB6E00;
        opacity: .85;
    }

    .flash-ticker-close {
        width: 30px; height: 30px;
        display: inline-flex; align-items: center; justify-content: center;
        border-radius: 999px;
        color: rgba(255,255,255,.55);
        transition: background-color .15s ease, color .15s ease;
        font-size: 14px;
    }
    .flash-ticker-close:hover {
        background: rgba(255,255,255,.08);
        color: #ffffff;
    }

    @media (prefers-reduced-motion: reduce) {
        .flash-ticker-scroll, .flash-ticker-badge-orb::after { animation: none; }
    }

    @media (max-width: 639px) {
        .flash-ticker-badge { padding: 3px; }
        .flash-ticker-badge-copy { display: none; }
        .flash-ticker-badge-orb { width: 26px; height: 26px; }
        .flash-ticker-item { font-size: 13px; padding: 4px 10px; }
    }

    /* ── Header ──────────────────────────────────────────── */
    /* En-tête : frise en filigrane des armoiries ivoiriennes (tête d'éléphant, soleil levant, palmier) aux couleurs
       du drapeau, et liseré tricolore en haut. Une image d'en-tête définie en administration passe par-dessus. */
    .public-header {
        background-color: rgba(255,255,255,.97);
        background-image: var(--header-bg-image, none), url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' width='240' height='84' viewBox='0 0 240 84'><g fill='none' stroke='%23EB6E00' stroke-opacity='.22' stroke-width='1.7' stroke-linecap='round' stroke-linejoin='round'><path d='M40 30 q0 -14 14 -14 q14 0 14 14'/><path d='M40 30 q-22 -10 -22 10 q0 16 18 14'/><path d='M68 30 q22 -10 22 10 q0 16 -18 14'/><path d='M48 40 q0 16 4 24 q2 6 -4 8'/><path d='M60 40 q0 18 -4 28'/><path d='M46 46 q-8 6 -6 14'/><path d='M62 46 q8 6 6 14'/></g><g fill='%23EB6E00' fill-opacity='.26'><circle cx='48' cy='31' r='1.4'/><circle cx='60' cy='31' r='1.4'/></g><g fill='none' stroke='%23EB6E00' stroke-opacity='.26' stroke-width='1.7' stroke-linecap='round'><path d='M106 60 a16 16 0 0 1 32 0'/><path d='M98 60 h48'/><path d='M122 38 v-8 M108 44 l-6 -6 M136 44 l6 -6 M100 54 l-8 -2 M144 54 l8 -2'/></g><g fill='none' stroke='%23006B3F' stroke-opacity='.2' stroke-width='1.7' stroke-linecap='round'><path d='M196 74 q-3 -26 2 -46'/><path d='M198 28 q-16 -6 -26 4'/><path d='M198 28 q16 -6 26 4'/><path d='M198 28 q-10 -14 -22 -12'/><path d='M198 28 q10 -14 22 -12'/><path d='M198 28 v-10'/></g></svg>");
        background-size: cover, 240px 84px;
        background-position: center, 0 50%;
        background-repeat: no-repeat, repeat-x;
        border-bottom: 1px solid #C3DACD;
        transition: box-shadow .2s ease;
    }
    /* Menu et marque posés sur des capsules blanches unies : textes nets, la frise reste visible autour. */
    .public-nav-rail { justify-self: center; width: max-content; max-width: 100%; padding: 5px 8px; border-radius: 999px; background: #fff; border: 1px solid #C3DACD; }
    .public-brand-rail { padding: 4px 16px 4px 4px; border-radius: 22px; background: #fff; border: 1px solid #C3DACD; }
    @media (max-width: 639px) { .public-brand-rail { padding: 3px 10px 3px 3px; border-radius: 18px; } }

    /* Avatar du compte : aplat orange de la marque (pas de dégradé), à toutes les tailles. */
    #main-header .hdr-avatar { background: #EB6E00; }

    /* ── En-tête mobile (< 640 px) : logo rond + nom du site à gauche, trois boutons ronds identiques de 44 px
          à droite (recherche, compte, menu) — zones tactiles ≥ 44 px (Apple HIG), sans cadre ni dégradé. ── */
    @media (max-width: 639px) {
        #main-header > div:not(#public-mobile-menu) { height: 64px; gap: 10px; }
        /* « S’abonner » est déjà dans la barre d’onglets du bas : retiré de l’en-tête pour laisser le nom du site lisible. */
        #main-header .hdr-subscribe { display: none; }
        #main-header > div:not(#public-mobile-menu) > div:last-child { justify-self: end; grid-column: -2 / -1; }
        #main-header .public-brand-rail { padding: 0; border: 0; border-radius: 0; background: transparent; gap: 10px; min-width: 0; }
        #main-header .public-brand-rail .logo-ring { border-radius: 999px; padding: 2px; background: #C3DACD; }
        #main-header .public-brand-rail .logo-ring-inner { width: 40px; height: 40px; border-radius: 999px; }
        #main-header .public-brand-rail > div.hidden { display: block; min-width: 0; }
        #main-header .public-brand-rail > div.hidden p:first-child { font-size: 16px; line-height: 1.1; white-space: nowrap; }
        #main-header .public-brand-rail > div.hidden p + p { display: none; }
        #main-header .hdr-btn, #main-header .hdr-user { width: 44px; height: 44px; padding: 0; justify-content: center; border-radius: 999px; border: 1px solid #C3DACD !important; background: #ffffff !important; color: #111111; }
        #main-header .hdr-btn i { font-size: 15px; }
        #main-header .hdr-user { gap: 0; }
        #main-header .hdr-user #nav-dd-chevron { display: none; }
        #main-header .hdr-user .hdr-avatar { width: 36px; height: 36px; font-size: 12.5px; letter-spacing: .02em; }
        #main-header .hdr-btn:active, #main-header .hdr-user:active { background: #E6F0EA !important; }
    }
    @media (max-width: 359px) { #main-header .public-brand-rail > div.hidden { display: none; } }
    /* Boutons ronds de l'en-tête (recherche, compte, menu) : fond blanc uni au-dessus de la frise ; les boutons colorés gardent le leur. */
    #main-header > div [class*="bg-white/"], #main-header > div button[class*="rounded"]:not([class*="bg-"]), #main-header .btn-ghost-header, #nav-user-dropdown-btn { background-color: #fff !important; }
    .public-header::before { content: ''; position: absolute; left: 0; right: 0; top: 0; height: 3px; pointer-events: none;
        background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' width='30' height='3'><rect width='12' height='3' fill='%23EB6E00'/><rect x='12' width='6' height='3' fill='%23C3DACD'/><rect x='18' width='12' height='3' fill='%23006B3F'/></svg>"); background-size: 30px 3px; background-repeat: repeat-x; }
    .public-header.header-scrolled {
        box-shadow: 0 6px 18px rgba(14,59,42,0.07);
    }
    .public-nav-pill {
        position: relative;
        padding: 0.5rem 0.55rem;
        border-radius: 8px;
        font-size: 0.8125rem;
        font-weight: 500;
        letter-spacing: 0.01em;
        color: #333333;
        transition: color .15s ease, background-color .15s ease;
    }
    @media (min-width: 1536px) {
        .public-nav-pill { padding: 0.45rem 0.55rem; }
    }
    /* Menu desktop : mini-pastille d'icône devant chaque rubrique (modèle commun des icônes, couleur du thème). */
    .public-nav-pill > i:first-child {
        display: inline-flex; align-items: center; justify-content: center; flex: none;
        width: 24px; height: 24px; margin-right: 5px; border-radius: 8px;
        font-size: 11px !important; opacity: 1 !important;
        background: var(--ti-ic-tint, #E6F0EA);
        border: 1px solid color-mix(in srgb, var(--ti-ic, #EB6E00) 22%, transparent);
        color: var(--ti-ic, #EB6E00);
        transition: background .15s ease, color .15s ease;
    }
    .public-nav-pill:hover > i:first-child, .public-nav-pill.is-active > i:first-child { background: var(--ti-ic, #EB6E00); color: #ffffff; }
    /* Visiteur non connecté (Connexion + S'abonner) : sous 1600 px, la place manque, les pastilles d'icône sont masquées. */
    @media (max-width: 1599px) {
        #main-header:has(.hdr-subscribe) .public-nav-pill > i:first-child { display: none; }
    }
    /* Bouton de compte : libellé « Mon espace » sur une ligne, affiché seulement sur très grand écran (sinon avatar seul). */
    #main-header .hdr-user > span:not(.hdr-avatar) { white-space: nowrap; }
    @media (max-width: 2099px) { #main-header .hdr-user > span:not(.hdr-avatar) { display: none !important; } #main-header .hdr-user { padding-right: 8px; } }

    /* ── Ordinateur (≥ 1024 px) : menu complet à toutes les largeurs, compacté par paliers au lieu d'être
          remplacé par le bouton burger. ── */
    @media (min-width: 1024px) {
        #main-header .public-nav-rail { display: flex !important; }
        #public-menu-toggle, #public-mobile-menu { display: none !important; }
        /* Colonne du menu bornée (minmax 0) : le menu ne pousse jamais la recherche / Connexion / S'abonner hors de l'écran.
           Conteneur élargi pour les grands écrans. */
        #main-header > div:not(#public-mobile-menu) { grid-template-columns: auto minmax(0, 1fr) auto; max-width: 120rem; }
    }
    /* Visiteur déconnecté (Connexion + S'abonner prennent ~300 px) : pastilles d'icône jusqu'à 1800 px seulement,
       et nom du site masqué sous 1600 px. */
    @media (min-width: 1600px) and (max-width: 1799px) {
        #main-header:has(.hdr-subscribe) .public-nav-pill > i:first-child { display: none !important; }
    }
    @media (min-width: 1024px) and (max-width: 1599px) {
        #main-header:has(.hdr-subscribe) .public-brand-rail { padding: 4px; border-radius: 999px; }
        #main-header:has(.hdr-subscribe) .public-brand-rail > div:not(.logo-ring) { display: none !important; }
    }
    /* Même règle pour toutes les rubriques (principales et secondaires) : sous 1600 px, libellés seuls, sans pastille d'icône. */
    @media (min-width: 1024px) and (max-width: 1599px) {
        #main-header .public-nav-pill > i:first-child { display: none !important; }
        #main-header .public-nav-pill { padding: .45rem .5rem; }
    }
    @media (min-width: 1024px) and (max-width: 1365px) {
        #main-header > div:not(#public-mobile-menu) { gap: 12px; padding-left: 16px; padding-right: 16px; }
        #main-header .public-brand-rail .logo-ring-inner { width: 3.25rem; height: 3.25rem; }
        #main-header .public-nav-rail { padding: 4px 6px; }
        #main-header .public-nav-pill { padding: .4rem .45rem; font-size: 12.5px; }
        #main-header .hdr-subscribe > span { white-space: nowrap; }
    }
    /* Logo toujours visible ; seul le nom du site s'efface quand la place manque. */
    @media (min-width: 1024px) and (max-width: 1439px) {
        #main-header .public-brand-rail { padding: 4px; border-radius: 999px; }
        #main-header .public-brand-rail > .logo-ring { display: block !important; }
        #main-header .public-brand-rail > div:not(.logo-ring) { display: none !important; }
    }
    @media (min-width: 1024px) and (max-width: 1199px) {
        #main-header .public-nav-pill { padding: .38rem .38rem; font-size: 12px; letter-spacing: 0; }
        #main-header .public-nav-pill [id$="-nav-chevron"] { display: none; }
        #main-header .btn-ghost-header { padding-left: 10px; padding-right: 10px; }
        #main-header .hdr-subscribe { padding-left: 12px; padding-right: 12px; }
    }
    .public-nav-pill:hover {
        color: #111111;
        background: #E6F0EA;
    }
    /* Page courante : texte vert forêt + filet or sous le libellé. */
    .public-nav-pill-glow::after {
        content: '';
        position: absolute;
        left: 0.65rem;
        right: 0.65rem;
        bottom: 1px;
        height: 2px;
        border-radius: 2px;
        background: #EB6E00;
        transform: scaleX(0);
        transition: transform .2s ease;
    }
    .public-nav-pill-glow.is-active::after { transform: scaleX(1); }
    .public-nav-pill.is-active {
        color: #006B3F;
        font-weight: 600;
        background: transparent;
    }
    /* Panneau du mega-menu "Hôtels & Résidences" : fond toujours sombre,
       non affecté par le pont de theme clair (qui réécrit text-gray-200 en
       texte sombre, ce qui le rendait invisible sur ce fond resté sombre). */
    #hotels-nav-panel .text-gray-200 { color: #E6F0EA !important; }
    #hotels-nav-panel a:hover { color: #ffffff !important; background-color: rgba(255,255,255,0.05) !important; }
    #hotels-nav-panel .border-white\/10 { border-color: rgba(255,255,255,0.1) !important; }
    /* Logo officiel horizontal (charte « Le Joyau ») : ≥ 140 px de large à l'écran (taille minimale), sans cadre ni effet. */
    /* Zone de protection (charte p. 3) : fond blanc et marge autour du logo, aucun décor ni menu ne l'approche. */
    #main-header .ti-header-logo { padding: 6px 12px !important; margin-right: 10px; border: 0 !important; border-radius: 12px !important; background: #fff !important; position: relative; z-index: 2; }
    #main-header .ti-header-logo__img { display: block; height: 54px; width: auto; max-width: none; }
    @media (min-width: 1024px) and (max-width: 1599px) { #main-header .ti-header-logo__img { height: 44px; } #main-header .ti-header-logo { padding: 5px 8px !important; margin-right: 4px; } #main-header .public-nav-pill { padding: .4rem .4rem; font-size: 12.5px; } }
    @media (max-width: 1365px) { #main-header .ti-header-logo__img { height: 42px; } }
    /* 1024–1199 px : « Autour de moi » et « Mon séjour » quittent la barre (toujours accessibles depuis l'accueil et le menu mobile). */
    @media (min-width: 1024px) and (max-width: 1199px) { #main-header .public-nav-rail a[href*="autour-de-moi"], #main-header .public-nav-rail a[href*="mon-sejour"] { display: none !important; } }
    /* Montserrat est plus large que l'ancienne police : entre 1024 et 1439 px, menu resserré pour que toutes les rubriques restent visibles. */
    @media (min-width: 1024px) and (max-width: 1439px) { #main-header .public-nav-pill { padding: .34rem .3rem !important; font-size: 11.5px !important; letter-spacing: -.01em !important; } #main-header .ti-header-logo__img { height: 38px; } #main-header .ti-header-logo { padding: 4px 6px !important; margin-right: 0; } #main-header > div:not(#public-mobile-menu) { gap: 10px !important; } #main-header .btn-ghost-header, #main-header .hdr-subscribe { padding-left: 12px !important; padding-right: 12px !important; font-size: 13px !important; } }
    /* Libellés du menu horizontal (affiché dès 1400 px) : semi-gras, aussi grands que la largeur le permet
       sans couper la première ni la dernière rubrique. Placé après les réglages serrés ci-dessus pour les remplacer. */
    @media (min-width: 1400px) { #main-header .public-nav-pill { font-weight: 600 !important; } }
    @media (min-width: 1400px) and (max-width: 1439px) { #main-header .public-nav-pill { font-size: 12px !important; } }
    @media (min-width: 1440px) and (max-width: 1599px) { #main-header .public-nav-pill { font-size: 13.5px !important; padding: .4rem .35rem !important; } }
    @media (min-width: 1600px) and (max-width: 1799px) { #main-header .public-nav-pill { font-size: 14.5px !important; padding: .45rem .45rem !important; } }
    @media (min-width: 1800px) { #main-header .public-nav-pill { font-size: 16px !important; } }
    @media (max-width: 639px) { #main-header .ti-header-logo__img { height: 42px; } }
    @media (max-width: 359px) { #main-header .ti-header-logo__img { height: 38px; } }
    .logo-ring {
        position: relative;
        border-radius: 12px;
        padding: 1px;
        background: #C3DACD;
    }
    .logo-ring-inner {
        border-radius: 11px;
        overflow: hidden;
        background: #ffffff;
    }
    /* Nom du site : vert forêt plat (le dégradé vert clair d'origine manquait de contraste). */
    #main-header .group p.bg-clip-text {
        background: none !important;
        color: #006B3F !important;
        -webkit-text-fill-color: #006B3F;
    }
    .lang-switch-ultra {
        display: inline-flex;
        padding: 2px;
        border-radius: 8px;
        background: #E6F0EA;
        border: 1px solid #C3DACD;
    }
    .lang-switch-ultra a {
        border-radius: 6px;
        padding: 0.3rem 0.6rem;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: 0.06em;
        transition: background-color .15s ease, color .15s ease;
    }
    .btn-ghost-header {
        border-radius: 8px;
        border: 1px solid #C3DACD;
        background: #ffffff;
        transition: border-color .15s ease, background-color .15s ease, color .15s ease;
    }
    .btn-ghost-header:hover {
        border-color: #8AA99B;
        background: #FFFFFF;
    }
    /* Bouton d'action du header : orange d'action plein. */
    .btn-gold-header {
        border-radius: 8px;
        background: #EB6E00;
        color: #ffffff !important;
        transition: background-color .15s ease;
    }
    .btn-gold-header:hover { background: #B85600; }
    .btn-gold-header i, .btn-gold-header span { color: #ffffff !important; }
    #public-mobile-menu.mobile-menu-ultra {
        background: #ffffff;
        border-top: 1px solid #C3DACD;
        box-shadow: 0 16px 32px rgba(14,59,42,0.10);
    }
    #public-mobile-menu.mobile-menu-ultra a {
        border-radius: 10px;
        border: 1px solid transparent;
    }
    /* Mobile : le menu (dans l'en-tête collant) ne descend jamais sous la barre d'onglets du bas ;
       il défile à l'intérieur quand un accordéon (Résidences, Médiathèque) l'allonge. */
    @media (max-width: 767px) {
        #public-mobile-menu.mobile-menu-ultra {
            max-height: calc(100vh - 64px - 78px - env(safe-area-inset-bottom));
            max-height: calc(100dvh - 64px - 78px - env(safe-area-inset-bottom));
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 12px;
        }
        /* Menu ouvert : le bouton de l'assistant ne recouvre plus les rubriques. */
        body:has(#public-mobile-menu:not(.hidden)) .ti-chat-fab { display: none; }
    }
    #public-mobile-menu.mobile-menu-ultra a:hover { background: #E6F0EA; }
    #public-mobile-menu.mobile-menu-ultra a.is-active {
        background: #E6F0EA;
        border-color: #C3DACD;
        color: #006B3F;
        font-weight: 600;
    }

    /* ── Dropdown "Mon espace" ───────────────────────────── */
    :root {
        --dd-bg: rgba(8,10,14,0.96);
        --dd-border: rgba(255,255,255,0.07);
        --dd-shadow: 0 32px 64px -8px rgba(14,59,42,0.9), 0 0 0 1px rgba(255,255,255,0.03), inset 0 1px 0 rgba(255,255,255,0.06);
        --dd-divider: rgba(255,255,255,0.06);
        --dd-head-gradient: rgba(235,110,0,0.07);
    }
    html:not(.dark) {
        --dd-bg: rgba(255,255,255,0.99);
        --dd-border: rgba(14,59,42,0.09);
        --dd-shadow: 0 24px 48px -8px rgba(14,59,42,0.12), 0 0 0 1px rgba(14,59,42,0.05), inset 0 1px 0 rgba(255,255,255,0.9);
        --dd-divider: rgba(14,59,42,0.07);
        --dd-head-gradient: rgba(235,110,0,0.05);
    }
    .nav-dd-lnk {
        display: flex; align-items: center; gap: 0.75rem;
        padding: 0.45rem 0.625rem; border-radius: 0.625rem;
        font-size: 0.8125rem; font-weight: 500; color: #333333;
        text-decoration: none; white-space: nowrap;
        background: none; border: none; cursor: pointer;
        transition: background .15s ease, color .15s ease;
        width: 100%; text-align: left;
    }
    .nav-dd-lnk:hover { background: rgba(14,59,42,0.04); color: #111111; }
    .nav-dd-lnk:hover .nav-dd-icon { background: rgba(235,110,0,0.14); color: #B85600; }
    .nav-dd-icon {
        width: 1.875rem; height: 1.875rem; border-radius: 0.5rem; flex-shrink: 0;
        display: flex; align-items: center; justify-content: center;
        background: rgba(14,59,42,0.05); color: #333333; font-size: 0.7rem;
        transition: background .15s ease, color .15s ease;
    }
    .nav-dd-danger { color: #dc2626; }
    .nav-dd-danger .nav-dd-icon { color: #dc2626; background: rgba(239,68,68,0.08); }
    .nav-dd-danger:hover { background: rgba(239,68,68,0.06); color: #b91c1c; }

    /* Menu « Mon espace » : même famille que le menu utilisateur du back-office. */
    .pdd { --pdd-forest: #006B3F; --pdd-orange: #EB6E00; --pdd-amber: #EB6E00; --pdd-ink: #111111; --pdd-soft: #333333; --pdd-line: #C3DACD;
        position: absolute; right: 0; top: calc(100% + 12px); z-index: 50; width: 330px; max-width: calc(100vw - 24px); padding: 8px; border: 1px solid var(--pdd-line); border-radius: 24px; background: rgba(255,255,255,.97); backdrop-filter: blur(14px); box-shadow: 0 30px 60px -28px rgba(14,59,42,.45), 0 2px 6px rgba(14,59,42,.05); transform-origin: top right; animation: pdd-in .22s cubic-bezier(.2,.9,.3,1.2); color: var(--pdd-ink); }
    .pdd.hidden { display: none; }
    @keyframes pdd-in { from { opacity: 0; transform: translateY(-6px) scale(.96); } to { opacity: 1; transform: none; } }
    .pdd-head { position: relative; overflow: hidden; display: flex; align-items: center; gap: 14px; padding: 18px 16px 26px; border-radius: 18px; background: #006B3F; color: #fff; }
    .pdd-head .ivm-g { opacity: .2 !important; }
    .pdd-head .ivm-g > * { stroke: #FFFFFF !important; }
    .pdd-head .ivm-band { height: 8px; }
    .pdd-head > .pdd-av, .pdd-head > .pdd-head__txt { position: relative; z-index: 2; }
    .pdd-av { position: relative; width: 58px; height: 58px; flex: none; padding: 2px; border-radius: 999px; background: var(--pdd-forest); }
    .pdd-av > span { width: 100%; height: 100%; border-radius: inherit; border: 2px solid #fff; background: #EB6E00; color: #fff; display: flex; align-items: center; justify-content: center; font-size: 19px; font-weight: 800; letter-spacing: .04em; }
    .pdd-av::after { content: ''; position: absolute; right: 0; bottom: 0; width: 13px; height: 13px; border-radius: 999px; background: #006B3F; border: 2px solid #006B3F; }
    .pdd-head__txt { min-width: 0; }
    .pdd-head__txt b { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 16px; font-weight: 800; color: #fff; }
    .pdd-head__txt small { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin-top: 2px; font-size: 12.5px; color: rgba(255,255,255,.75); }
    .pdd-badge { display: inline-flex; align-items: center; gap: 6px; margin-top: 9px; padding: 4px 10px; border-radius: 999px; background: var(--pdd-amber); color: var(--pdd-ink); font-size: 11px; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; }
    .pdd-badge i { font-size: 10px; }
    .pdd-list { display: grid; gap: 2px; padding: 8px 0 4px; }
    .pdd-item { --t: 0,107,63; display: flex; align-items: center; gap: 12px; padding: 8px 10px; border-radius: 14px; color: var(--pdd-ink); text-decoration: none; transition: background .18s ease; }
    .pdd-feature { margin-top: 8px; }
    .pdd-ic { width: 38px; height: 38px; flex: none; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; background: rgba(var(--t), .1); color: rgb(var(--t)); font-size: 15px; transition: background .18s ease, color .18s ease, transform .18s ease; }
    .pdd-txt { flex: 1; min-width: 0; display: flex; flex-direction: column; line-height: 1.2; }
    .pdd-txt b { font-size: 14px; font-weight: 700; }
    .pdd-txt small { margin-top: 2px; font-size: 12px; color: var(--pdd-soft); }
    .pdd-go { font-size: 11px; color: rgb(var(--t)); opacity: 0; transform: translateX(-6px); transition: opacity .18s ease, transform .18s ease; }
    .pdd-item:hover, .pdd-item:focus-visible, .pdd-tile:hover, .pdd-tile:focus-visible { background: rgba(var(--t), .07); outline: none; }
    .pdd-item:hover .pdd-ic, .pdd-item:focus-visible .pdd-ic, .pdd-tile:hover .pdd-ic, .pdd-tile:focus-visible .pdd-ic { background: rgb(var(--t)); color: #fff; transform: rotate(-6deg); }
    .pdd-item:hover .pdd-go, .pdd-item:focus-visible .pdd-go { opacity: 1; transform: none; }
    .pdd-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 4px; padding: 4px 0; }
    .pdd-tile { --t: 0,107,63; display: flex; align-items: center; gap: 10px; padding: 7px 8px; border-radius: 14px; color: var(--pdd-ink); font-size: 13px; font-weight: 700; text-decoration: none; transition: background .18s ease; }
    .pdd-tile .pdd-ic { width: 32px; height: 32px; border-radius: 10px; font-size: 13px; }
    .pdd-out { display: flex; align-items: center; justify-content: center; gap: 9px; width: 100%; height: 44px; margin-top: 6px; border: 1px solid #f5c9cf !important; border-radius: 14px; background: #FFFFFF !important; color: #be123c; font-size: 14px; font-weight: 800; cursor: pointer; transition: background .18s ease, color .18s ease, border-color .18s ease; }
    .pdd-out:hover, .pdd-out:focus-visible { background: #e11d48 !important; border-color: #e11d48 !important; color: #fff; outline: none; }
    @media (max-width: 640px) { .pdd { position: fixed; top: 72px; left: 12px; right: 12px; width: auto; max-width: none; } }
    @media (prefers-reduced-motion: reduce) { .pdd { animation: none; } .pdd-ic, .pdd-go { transition: none; } }

    /* ══ Modèle « bandeaux » (déc. 2026), reproduit d'après la maquette fournie : barre orange à nœuds dorés,
          en-tête crème (emblème + nom, menu à séparateurs), Flash info vert à mégaphone et filet or.
          Présentation seulement : mêmes liens, mêmes menus, mêmes scripts. ══ */
    .tiv-cond { font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; }

    /* Barre orange */
    #home-top-bar.public-topbar { background: linear-gradient(180deg, #E0690C 0%, #D25A04 100%); border-bottom: 0; }
    #home-top-bar.public-topbar::before, #home-top-bar.public-topbar::after {
        content: ''; position: absolute; top: 50%; width: 60px; height: 34px; margin-top: -17px; z-index: 1; pointer-events: none;
        background: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 60 34'><g fill='none' stroke='%23F7B565' stroke-width='2.4' stroke-linejoin='round'><path d='M17 3 l14 14 l-14 14 l-14 -14 z'/><path d='M43 3 l14 14 l-14 14 l-14 -14 z'/><path d='M30 6 l11 11 l-11 11 l-11 -11 z'/><path d='M17 10 l7 7 l-7 7 l-7 -7 z'/><path d='M43 10 l7 7 l-7 7 l-7 -7 z'/></g></svg>") center / contain no-repeat;
    }
    #home-top-bar.public-topbar::before { left: max(16px, calc(50% - 684px)); }
    #home-top-bar.public-topbar::after { right: max(16px, calc(50% - 684px)); }
    #home-top-bar > .max-w-7xl { max-width: 1400px; padding-left: 92px; padding-right: 92px; }
    #home-top-bar > .max-w-7xl > div:last-child { min-height: 56px; padding-top: 0; padding-bottom: 0; }
    #home-top-bar .public-pulse-dot { display: none; }
    #home-top-bar .public-slogan-text { font-size: 19px; font-weight: 500; letter-spacing: .03em; }
    #home-top-bar div:has(> .public-topbar-action) { gap: 0 !important; }
    #home-top-bar .public-topbar-action { position: relative; height: 28px; padding: 0 28px; border: 0; border-left: 1.5px solid rgba(255,255,255,.75); border-radius: 0; background: transparent; font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; font-size: 20px; font-weight: 400; }
    #home-top-bar .public-topbar-action:last-child { padding-right: 0; }
    #home-top-bar .public-topbar-action.public-topbar-quote { height: 32px; margin: 0 14px 0 18px; padding: 0 18px; gap: 8px; border: 0; border-radius: 999px; background: #FFFFFF; color: #B85600; font-weight: 700; box-shadow: 0 6px 14px -8px rgba(0,0,0,.45); }
    #home-top-bar .public-topbar-action.public-topbar-quote i { color: #EB6E00; font-size: 14px; }
    #home-top-bar .public-topbar-action.public-topbar-quote { overflow: hidden; isolation: isolate; animation: tq-pulse 2.6s ease-in-out infinite; }
    #home-top-bar .public-topbar-action.public-topbar-quote::after { content: ""; position: absolute; top: 0; bottom: 0; left: -60%; width: 45%; background: linear-gradient(100deg, transparent, rgba(235,110,0,.28), transparent); transform: skewX(-20deg); animation: tq-shine 3.2s ease-in-out infinite; pointer-events: none; z-index: -1; }
    #home-top-bar .public-topbar-action.public-topbar-quote i { animation: tq-wave 3.2s ease-in-out infinite; transform-origin: 70% 70%; }
    #home-top-bar .public-topbar-action.public-topbar-quote:hover { animation-play-state: paused; }
    @keyframes tq-pulse { 0%, 100% { box-shadow: 0 0 0 0 rgba(255,255,255,.7), 0 6px 14px -8px rgba(0,0,0,.45); } 50% { box-shadow: 0 0 0 7px rgba(255,255,255,0), 0 6px 14px -8px rgba(0,0,0,.45); } }
    @keyframes tq-shine { 0%, 55% { left: -60%; } 85%, 100% { left: 130%; } }
    @keyframes tq-wave { 0%, 70%, 100% { transform: rotate(0); } 76% { transform: rotate(-14deg); } 82% { transform: rotate(10deg); } 88% { transform: rotate(-6deg); } }
    @media (prefers-reduced-motion: reduce) { #home-top-bar .public-topbar-action.public-topbar-quote, #home-top-bar .public-topbar-action.public-topbar-quote::after, #home-top-bar .public-topbar-action.public-topbar-quote i { animation: none; } }
    #home-top-bar .public-topbar-action.public-topbar-quote:hover, #home-top-bar .public-topbar-action.public-topbar-quote:focus-visible { background: #FFF3E8; color: #8F4300; text-decoration: none; }
    #home-top-bar .public-topbar-action:hover, #home-top-bar .public-topbar-action:focus-visible { background: transparent; color: #FFFFFF; text-decoration: underline; text-underline-offset: 5px; }
    #home-top-bar .public-topbar-action.public-topbar-phone { height: 38px; margin: 0 26px 0 28px; padding: 0 20px; gap: 12px; border: 2px solid #FFFFFF; border-radius: 999px; font-size: 21px; font-weight: 700; }
    #home-top-bar .public-topbar-action.public-topbar-phone::before { content: ''; position: absolute; left: -30px; top: 50%; width: 1.5px; height: 28px; margin-top: -14px; background: rgba(255,255,255,.75); }
    #home-top-bar .public-topbar-action.public-topbar-phone i { font-size: 18px;
        --solar-icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='black' d='M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z'/%3E%3C/svg%3E") !important; }
    #home-top-bar .public-topbar-action.public-topbar-phone:hover { background: #FFFFFF; color: #B85600; text-decoration: none; }
    #home-top-bar .public-topbar-action.public-topbar-phone:hover i { color: #B85600; }
    /* Barre orange calée sur la largeur du site : tailles compactes à toutes les largeurs. */
    @media (min-width: 0px) {
        #home-top-bar > .max-w-7xl { padding-left: 92px; padding-right: 92px; }
        #home-top-bar .public-slogan-text { font-size: 15px; }
        #home-top-bar .public-topbar-action { padding: 0 16px; font-size: 16px; height: 24px; }
        #home-top-bar .public-topbar-action.public-topbar-phone { height: 34px; margin: 0 16px; font-size: 17px; }
        #home-top-bar .public-topbar-action.public-topbar-phone::before { left: -18px; }
        #home-top-bar.public-topbar::before { left: max(16px, calc(50% - 684px)); } #home-top-bar.public-topbar::after { right: max(16px, calc(50% - 684px)); }
    }
    @media (max-width: 1199px) { #home-top-bar .public-slogan-text { font-size: 12.5px; letter-spacing: .02em; } #home-top-bar .public-topbar-action { padding: 0 12px; font-size: 15px; } }
    @media (max-width: 1100px) { #home-top-bar > .max-w-7xl { padding-left: 24px; padding-right: 24px; } #home-top-bar.public-topbar::before, #home-top-bar.public-topbar::after { display: none; } }
    /* Bouton « Demander un devis » : la barre reste sur une ligne. */
    @media (max-width: 1439px) { #home-top-bar#home-top-bar .public-topbar-action { padding: 0 12px; } #home-top-bar#home-top-bar .public-topbar-action.public-topbar-quote { margin: 0 8px 0 10px; padding: 0 14px; } }
    @media (max-width: 1365px) { #home-top-bar#home-top-bar .public-slogan-text { font-size: 12.5px; letter-spacing: .03em; } #home-top-bar#home-top-bar .public-topbar-action { padding: 0 9px; font-size: 15px; } #home-top-bar#home-top-bar .public-topbar-action.public-topbar-phone { font-size: 15px; padding: 0 14px; margin: 0 10px; } #home-top-bar#home-top-bar .public-topbar-action.public-topbar-quote { font-size: 14px; padding: 0 12px; } }
    @media (max-width: 1199px) { #home-top-bar#home-top-bar .public-topbar-action { padding: 0 7px; } #home-top-bar#home-top-bar .public-topbar-action.public-topbar-phone { margin: 0 6px; padding: 0 12px; } #home-top-bar#home-top-bar .public-topbar-action.public-topbar-quote { margin: 0 4px 0 6px; padding: 0 11px; } }

    /* Logo : emblème officiel « Le Joyau » (images/brand/emblem.png) + nom + signature */
    #main-header .ti-header-logo { padding: 0 !important; margin-right: 0; background: transparent !important; border-radius: 0 !important; }
    .tiv-logo { display: inline-flex; align-items: center; gap: 16px; }
    .tiv-logo__mark { width: 90px; height: auto; aspect-ratio: 132 / 124; object-fit: contain; flex: none; filter: drop-shadow(0 3px 4px rgba(5,80,44,.18)); }
    .tiv-logo__txt { display: flex; flex-direction: column; gap: 8px; }
    .tiv-logo__name { font-family: Georgia, 'Times New Roman', serif; font-size: 37px; font-weight: 700; line-height: .95; letter-spacing: -.01em; white-space: nowrap; }
    .tiv-logo__a { color: #006B3F; }
    .tiv-logo__b { color: #EB6E00; }
    .tiv-logo__tag { display: flex; align-items: center; gap: 10px; font-family: 'Montserrat', sans-serif; font-size: 13.5px; font-weight: 600; letter-spacing: .15em; text-transform: uppercase; color: #006B3F; white-space: nowrap; }
    .tiv-logo__tag i { width: 6px; height: 6px; border-radius: 999px; background: #EB6E00; }
    @media (max-width: 1799px) { .tiv-logo__mark { width: 72px; } .tiv-logo__name { font-size: 30px; } .tiv-logo__tag { font-size: 13px; letter-spacing: .14em; } }
    @media (max-width: 1599px) { .tiv-logo { gap: 10px; } .tiv-logo__mark { width: 66px; } .tiv-logo__name { font-size: 28px; } .tiv-logo__tag { font-size: 10.5px; gap: 6px; letter-spacing: .12em; } }
    @media (max-width: 1365px) { .tiv-logo__mark { width: 54px; } .tiv-logo__name { font-size: 22px; } .tiv-logo__tag { display: none; } }
    @media (max-width: 639px) { .tiv-logo { gap: 8px; } .tiv-logo__mark { width: 46px; } .tiv-logo__name { font-size: 20px; } }
    @media (max-width: 359px) { .tiv-logo__name { font-size: 17px; } }

    /* En-tête crème : logo | menu à séparateurs | recherche, Connexion, S'abonner */
    #main-header.public-header { background-color: #FFFFFF; background-image: var(--header-bg-image, none); background-size: cover; background-position: center; border-bottom: 0; }
    #main-header.public-header::before { display: none; }
    @media (min-width: 1024px) {
        #main-header > div:not(#public-mobile-menu) { height: 140px; max-width: 1280px; padding-left: 32px; padding-right: 32px; gap: 0 !important; }
        #main-header .public-nav-rail { padding: 0 14px; margin: 0 20px; border: 0; border-radius: 0; background: transparent; border-left: 1.5px solid #CFC8BD; border-right: 1.5px solid #CFC8BD; height: 64px; gap: 0 !important; }
        #main-header .public-nav-rail > :is(a, div):not(:first-child)::before { content: ''; position: absolute; left: 0; top: 50%; width: 1.5px; height: 28px; margin-top: -14px; background: #8E8A84; }
        #main-header .public-nav-rail > div.relative > a::before { display: none; }
        #main-header .public-nav-pill { border-radius: 0; color: #111111; font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; font-size: 20px !important; font-weight: 400 !important; letter-spacing: 0 !important; padding: .35rem .8rem !important; }
        #main-header .public-nav-pill:hover { background: transparent; color: #B85600; }
        #main-header .public-nav-pill.is-active { color: #006B3F; font-weight: 700 !important; }
        #main-header .public-nav-pill-glow::after { left: .8rem; right: .8rem; bottom: -8px; height: 4px; border-radius: 3px; background: #EB6E00; }
        #main-header .public-nav-pill [id$="-nav-chevron"] { display: none !important; }
        #main-header .public-nav-pill > i:first-child { display: none !important; }
        #main-header a.hdr-btn[href*="search"], #main-header a.hdr-btn[href*="recherche"] { width: 52px; height: 52px; margin-right: 6px; border: 0 !important; background: transparent !important; color: #006B3F !important; }
        #main-header a.hdr-btn[href*="search"] i, #main-header a.hdr-btn[href*="recherche"] i { font-size: 34px; }
        #main-header .btn-ghost-header { height: 56px; padding-left: 18px !important; padding-right: 18px !important; border: 2px solid #006B3F; border-radius: 16px; background: #FFFFFF !important; color: #111111 !important; font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; font-size: 22px !important; font-weight: 700; }
        #main-header .btn-ghost-header:hover { background: #E6F0EA !important; }
        #main-header .btn-gold-header { height: 56px; padding-left: 22px !important; padding-right: 22px !important; border-radius: 16px; background: #EB6E00; font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; font-size: 22px !important; font-weight: 700; box-shadow: 0 6px 14px -8px rgba(185,86,0,.7); }
        #main-header > div:not(#public-mobile-menu) > div:last-child { gap: 10px !important; }
    }
    @media (min-width: 1024px) and (max-width: 1799px) {
        #main-header > div:not(#public-mobile-menu) { height: 116px; }
        #main-header .public-nav-rail { padding: 0 10px; margin: 0 14px; }
        #main-header .public-nav-pill { font-size: 17px !important; padding: .35rem .55rem !important; }
        #main-header .public-nav-pill-glow::after { left: .55rem; right: .55rem; }
        #main-header .btn-ghost-header, #main-header .btn-gold-header { height: 48px; font-size: 18px !important; }
        #main-header a.hdr-btn[href*="search"] i { font-size: 28px; }
    }
    @media (min-width: 1024px) and (max-width: 1599px) {
        #main-header > div:not(#public-mobile-menu) { height: 96px; }
        #main-header .public-nav-rail { padding: 0 6px; margin: 0 10px; }
        #main-header .public-nav-pill { font-size: 16px !important; padding: .3rem .5rem !important; }
        #main-header .public-nav-pill-glow::after { left: .5rem; right: .5rem; bottom: -6px; height: 3px; }
        #main-header .btn-ghost-header, #main-header .btn-gold-header { height: 44px; font-size: 16px !important; padding-left: 14px !important; padding-right: 14px !important; }
        #main-header a.hdr-btn[href*="search"] i { font-size: 24px; }
    }
    @media (min-width: 1024px) and (max-width: 1365px) {
        #main-header .public-nav-pill { font-size: 14.5px !important; padding: .3rem .4rem !important; }
        #main-header .public-nav-rail > :is(a, div):not(:first-child)::before { height: 18px; margin-top: -9px; }
    }

    /* Gabarits : logo + menu + boutons tiennent toujours sur la largeur (le menu n'est jamais coupé). */
    @media (min-width: 1024px) {
        #main-header .public-nav-rail { width: auto; justify-self: stretch; justify-content: center; overflow: visible; }
        #main-header > div:not(#public-mobile-menu) > div:last-child { gap: 8px !important; }
    }
    @media (min-width: 1800px) {
        #main-header .public-nav-pill { font-size: 19px !important; padding: .35rem .62rem !important; }
        #main-header .public-nav-pill-glow::after { left: .62rem; right: .62rem; }
        #main-header .public-nav-rail { margin: 0 16px; padding: 0 8px; }
        #main-header .btn-ghost-header, #main-header .btn-gold-header { height: 52px; font-size: 20px !important; }
        #main-header a.hdr-btn[href*="search"] i { font-size: 30px; }
    }
    @media (min-width: 1600px) and (max-width: 1799px) {
        .tiv-logo__mark { width: 62px; } .tiv-logo__name { font-size: 26px; } .tiv-logo__tag { font-size: 10.5px; letter-spacing: .12em; gap: 6px; }
        #main-header .public-nav-pill { font-size: 16px !important; padding: .3rem .45rem !important; }
        #main-header .public-nav-pill-glow::after { left: .45rem; right: .45rem; }
        #main-header .public-nav-rail { margin: 0 10px; padding: 0 4px; }
        #main-header .btn-ghost-header, #main-header .btn-gold-header { height: 46px; font-size: 17px !important; padding-left: 14px !important; padding-right: 14px !important; }
    }
    @media (min-width: 1366px) and (max-width: 1599px) {
        .tiv-logo__mark { width: 52px; } .tiv-logo__name { font-size: 22px; } .tiv-logo__tag { display: flex; font-size: 9px; letter-spacing: .1em; gap: 5px; } .tiv-logo__tag i { width: 4px; height: 4px; }
        #main-header .public-nav-pill { font-size: 14.5px !important; padding: .3rem .38rem !important; }
        #main-header .public-nav-pill-glow::after { left: .38rem; right: .38rem; }
        #main-header .public-nav-rail { margin: 0 8px; padding: 0 2px; }
        #main-header .btn-ghost-header, #main-header .btn-gold-header { height: 42px; font-size: 15px !important; padding-left: 12px !important; padding-right: 12px !important; }
        #main-header a.hdr-btn[href*="search"] { width: 40px; height: 40px; } #main-header a.hdr-btn[href*="search"] i { font-size: 22px; }
    }
    @media (min-width: 1024px) and (max-width: 1365px) {
        .tiv-logo__mark { width: 44px; } .tiv-logo__name { font-size: 18px; } .tiv-logo__tag { display: none; }
        #main-header .public-nav-pill { font-size: 13.5px !important; padding: .3rem .3rem !important; }
        #main-header .public-nav-pill-glow::after { left: .3rem; right: .3rem; }
        #main-header .public-nav-rail { margin: 0 6px; padding: 0 2px; }
        #main-header .btn-ghost-header, #main-header .btn-gold-header { height: 40px; font-size: 14px !important; padding-left: 10px !important; padding-right: 10px !important; }
        #main-header a.hdr-btn[href*="search"] { width: 36px; height: 36px; } #main-header a.hdr-btn[href*="search"] i { font-size: 20px; }
    }
    @media (max-width: 639px) {
        .tiv-logo__mark { width: 38px; } .tiv-logo__name { font-size: 16.5px; } .tiv-logo__tag { display: none; }
        .flash-ticker-badge-copy { display: none !important; }
    }
    @media (max-width: 359px) { .tiv-logo__name { font-size: 14px; } }
    /* En-tête calé sur la largeur du site (1 280 px) : au-delà de 1 366 px, mêmes tailles qu'à 1 440 px. */
    @media (min-width: 1366px) {
        .tiv-logo { gap: 10px; } .tiv-logo__mark { width: 52px; } .tiv-logo__name { font-size: 22px; } .tiv-logo__tag { display: flex; font-size: 9px; letter-spacing: .1em; gap: 5px; } .tiv-logo__tag i { width: 4px; height: 4px; }
        #main-header .public-nav-pill { font-size: 13.5px !important; padding: .3rem .32rem !important; }
        #main-header .public-nav-pill-glow::after { left: .32rem; right: .32rem; }
        #main-header .public-nav-rail { margin: 0 8px; padding: 0 2px; }
        #main-header .btn-ghost-header, #main-header .btn-gold-header { height: 42px; font-size: 15px !important; padding-left: 12px !important; padding-right: 12px !important; }
        #main-header a.hdr-btn[href*="search"] { width: 40px; height: 40px; } #main-header a.hdr-btn[href*="search"] i { font-size: 22px; }
    }

    /* Flash info */
    .flash-ticker-bg { background-color: #006B3F; background-image: url("data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' width='140' height='90' viewBox='0 0 140 90'><g fill='none' stroke='%2337A56B' stroke-opacity='.35' stroke-width='3'><path d='M100 8 l37 37 l-37 37 l-37 -37 z'/><path d='M100 22 l23 23 l-23 23 l-23 -23 z'/><path d='M100 35 l10 10 l-10 10 l-10 -10 z'/></g></svg>"), linear-gradient(90deg, #0B4B2D 0%, #0E5A36 50%, #0B4B2D 100%); background-size: auto 100%, cover; background-position: right center, center; background-repeat: no-repeat; }
    .flash-ticker-accent-bottom { height: 6px !important; background: linear-gradient(180deg, #F6D36B 0%, #D9A42A 55%, #B9871B 100%) !important; }
    .flash-ticker > .relative { max-width: none !important; padding-top: 8px !important; padding-bottom: 12px !important; padding-left: 80px !important; padding-right: 80px !important; gap: 0 !important; }
    .flash-ticker-badge { gap: 0; padding: 0; background: transparent; }
    .flash-ticker-badge-orb { z-index: 2; width: 76px; height: 76px; background: radial-gradient(circle at 40% 35%, #F58A2A, #EB6E00 70%); box-shadow: 0 0 0 3px rgba(255,255,255,.08); }
    .flash-ticker-badge-orb::after { display: none; }
    .flash-ticker-badge-horn { font-size: 40px; color: #FFFFFF;
        --solar-icon: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cg fill='black'%3E%3Cpath d='M2.5 9.5h3l7-4.5v13l-7-4.5h-3a1 1 0 0 1-1-1v-2a1 1 0 0 1 1-1z' stroke='black' stroke-width='1.2' stroke-linejoin='round'/%3E%3Cpath d='M6 14.5h2.4l1.2 4.3a1 1 0 0 1-1 1.2h-.7a1 1 0 0 1-.95-.7z'/%3E%3C/g%3E%3Cg fill='none' stroke='black' stroke-width='1.6' stroke-linecap='round'%3E%3Cpath d='M16 9.5a3.5 3.5 0 0 1 0 4'/%3E%3Cpath d='M18.5 4.5l1.6-1.6M19.5 11.5h2.3M18.5 18.5l1.6 1.6'/%3E%3C/g%3E%3C/svg%3E") !important; }
    .flash-ticker-badge-copy { z-index: 1; height: 50px; display: inline-flex; align-items: center; margin-left: -10px; padding: 0 26px 0 26px; border-radius: 0 999px 999px 0; background: #EB6E00; font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; font-size: 28px; font-weight: 700; letter-spacing: .01em; }
    .flash-ticker-badge-live, .flash-ticker-badge-title { color: #FFFFFF; font-weight: 700; }
    .flash-ticker-track { margin-left: 44px; padding-left: 44px; border-left: 2px solid #D9A42A; }
    .flash-ticker-item { font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; font-size: 28px; font-weight: 700; padding: 2px 26px; letter-spacing: -.005em; }
    .flash-ticker-marker, .flash-ticker-item--info .flash-ticker-marker, .flash-ticker-item--success .flash-ticker-marker, .flash-ticker-item--warning .flash-ticker-marker { width: 15px; height: 15px; margin-right: 22px; background: #F2C230; }
    /* Menu principal « pastilles » : libellés plus grands, sans traits séparateurs ;
       survol en pastille vert pâle, page active en pastille verte avec un point orange. */
    @media (min-width: 1024px) {
        #main-header .public-nav-rail { gap: 0 !important; padding: 0 4px; }
        #main-header .public-nav-rail > :is(a, div):not(:first-child)::before { display: none !important; }
        #main-header .public-nav-pill { position: relative; height: 42px; display: inline-flex; align-items: center; border-radius: 999px; color: #1E2A24; font-family: 'Roboto Condensed', 'Arial Narrow', sans-serif; font-size: 15.5px !important; font-weight: 500 !important; letter-spacing: .01em !important; padding: 0 .4rem !important; transition: background-color .18s ease, color .18s ease; }
        #main-header .public-nav-pill:hover { background: #F0F6F2; color: #006B3F; }
        #main-header .public-nav-pill.is-active { background: #E6F0EA; color: #006B3F; font-weight: 700 !important; }
        #main-header .public-nav-pill-glow::after { left: 50%; right: auto; width: 6px; height: 6px; margin-left: -3px; bottom: -9px; border-radius: 999px; background: #EB6E00; transform: scale(0); transition: transform .18s ease; }
        #main-header .public-nav-pill-glow:hover::after, #main-header .public-nav-pill-glow.is-active::after { transform: scale(1); }
    }
    @media (min-width: 1024px) and (max-width: 1365px) {
        #main-header .public-nav-pill { height: 38px; font-size: 14.5px !important; padding: 0 .42rem !important; }
    }
    @media (min-width: 1024px) and (max-width: 1199px) {
        #main-header .public-nav-pill { font-size: 13.5px !important; padding: 0 .3rem !important; }
    }
    /* Visiteur non connecté : les boutons Connexion et S'abonner prennent de la place. */
    @media (min-width: 1366px) {
        #main-header:has(.hdr-subscribe) .public-nav-pill { font-size: 13.5px !important; padding: 0 .27rem !important; }
    }
    @media (min-width: 1024px) and (max-width: 1365px) {
        #main-header:has(.hdr-subscribe) .public-nav-pill { font-size: 13px !important; padding: 0 .26rem !important; }
    }
    @media (min-width: 1024px) and (max-width: 1199px) {
        #main-header:has(.hdr-subscribe) .public-nav-pill { font-size: 12.5px !important; padding: 0 .24rem !important; }
    }
    .flash-ticker-sep { width: 20px; margin: 0; background: transparent; }
    .flash-ticker-close { color: rgba(255,255,255,.7); }
    @media (max-width: 1799px) {
        .flash-ticker > .relative { padding-left: 48px !important; padding-right: 48px !important; padding-top: 10px !important; padding-bottom: 14px !important; }
        .flash-ticker-badge-orb { width: 62px; height: 62px; } .flash-ticker-badge-horn { font-size: 32px; }
        .flash-ticker-badge-copy { height: 42px; font-size: 23px; }
        .flash-ticker-item { font-size: 23px; } .flash-ticker-marker { width: 12px; height: 12px; margin-right: 16px; }
        .flash-ticker-track { margin-left: 30px; padding-left: 30px; }
    }
    @media (max-width: 1365px) {
        .flash-ticker > .relative { padding-left: 24px !important; padding-right: 24px !important; }
        .flash-ticker-badge-orb { width: 52px; height: 52px; } .flash-ticker-badge-horn { font-size: 26px; }
        .flash-ticker-badge-copy { height: 36px; font-size: 19px; padding: 0 18px; }
        .flash-ticker-item { font-size: 19px; } .flash-ticker-track { margin-left: 20px; padding-left: 20px; }
    }
    @media (max-width: 639px) {
        .flash-ticker > .relative { padding: 8px 12px 10px !important; }
        .flash-ticker-badge-orb { width: 38px; height: 38px; } .flash-ticker-badge-horn { font-size: 19px; }
        .flash-ticker-track { margin-left: 10px; padding-left: 10px; }
        .flash-ticker-item { font-size: 15px; padding: 2px 12px; }
        .flash-ticker-marker { width: 9px; height: 9px; margin-right: 9px; }
    }
    /* Menu agrandi : l'en-tête seul s'élargit jusqu'à 1480 px et le texte du menu suit la largeur de l'écran. */
    @media (min-width: 1280px) {
        html body #main-header > div:not(#public-mobile-menu) { max-width: 1480px !important; padding-left: 24px !important; padding-right: 24px !important; }
        html body #main-header .public-nav-rail { margin: 0 10px !important; padding: 0 4px !important; }
        #main-header#main-header .public-nav-pill { font-size: clamp(13.5px, calc((min(100vw, 1480px) - 620px) / 50), 18px) !important; padding: .32rem .42rem !important; }
        #main-header#main-header .public-nav-pill-glow::after { left: .42rem; right: .42rem; }
    }
    @media (min-width: 1280px) {
        #main-header#main-header .public-nav-rail { margin: 0 4px !important; padding: 0 !important; }
        #main-header#main-header .public-nav-pill { font-size: clamp(14.5px, calc((min(100vw, 1480px) - 560px) / 49), 19px) !important; padding: .3rem .34rem !important; }
        #main-header#main-header .public-nav-pill-glow::after { left: .34rem; right: .34rem; }
        #main-header#main-header .tiv-logo__mark { width: 44px; } #main-header#main-header .tiv-logo__name { font-size: 20px; } #main-header#main-header .tiv-logo { gap: 8px; }
        #main-header#main-header .btn-ghost-header, #main-header#main-header .btn-gold-header { height: 40px; font-size: 14.5px !important; padding-left: 11px !important; padding-right: 11px !important; border-radius: 12px; }
        #main-header#main-header a.hdr-btn[href*="search"] { width: 34px; height: 34px; margin-right: 2px; } #main-header#main-header a.hdr-btn[href*="search"] i { font-size: 21px; }
        #main-header#main-header > div:not(#public-mobile-menu) > div:last-child { gap: 6px !important; }
    }
</style>

{{-- ══════════════════════════════════════════════════════════
     TOP BAR
══════════════════════════════════════════════════════════ --}}
<div id="home-top-bar" class="public-topbar font-plus text-gray-300 hidden md:block">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        @if(session('contact_success') || session('contact_error'))
            <div class="py-2.5 text-center text-[11px] font-semibold tracking-wide border-b border-white/[0.06] {{ session('contact_success') ? 'text-emerald-400/95' : 'text-red-400/95' }}">
                {{ session('contact_success') ?? session('contact_error') }}
            </div>
        @endif
        <div class="py-3.5 flex flex-wrap items-center justify-between gap-y-3 gap-x-5 min-h-[3.25rem]">
            <div class="public-slogan-pill">
                <span class="public-pulse-dot shrink-0" aria-hidden="true"></span>
                <span class="public-slogan-text text-[11px] sm:text-xs font-semibold tracking-[0.14em] uppercase">
                    {{ $siteBrand['site_slogan'] ?: __('Magazine Culturel & Touristique Premium') }}
                </span>
            </div>
            <div class="flex flex-wrap items-center justify-end gap-2.5 sm:gap-3">
                <a href="{{ $topPhoneHref }}" class="public-topbar-action public-topbar-phone">
                    <i class="fas fa-phone" aria-hidden="true"></i>
                    <span>{{ $topPhoneDisplay }}</span>
                </a>
                {{-- Offre aux professionnels (B2B) : sans objet pour un client connecté. --}}
                @unless(auth()->user()?->role === 'visitor')
                <button type="button" onclick="openContactModal('devis')" class="public-topbar-action public-topbar-quote cursor-pointer">
                    <i class="fas fa-handshake" aria-hidden="true"></i>
                    <span>{{ __('Demander un devis') }}</span>
                </button>
                <a href="{{ route('prestations.public') }}" class="public-topbar-action">
                    {{ __('Nos prestations') }}
                </a>
                @endunless
                <button type="button" onclick="openContactModal()" class="public-topbar-action cursor-pointer">
                    {{ __('Contact') }}
                </button>
                @if($publicInfoGuide)
                <a href="{{ route('information.show', $publicInfoGuide) }}" class="public-topbar-action">
                    {{ __('Guide') }}
                </a>
                @endif
                @if($publicInfoFaq)
                <a href="{{ route('information.show', $publicInfoFaq) }}" class="public-topbar-action">
                    {{ __('FAQ') }}
                </a>
                @endif
            </div>
        </div>
    </div>
</div>
@if(session('contact_success') || session('contact_error'))
    <div id="home-contact-flash-mobile" class="md:hidden bg-white border-b border-black/5 text-center text-[11px] py-2 px-4 font-medium {{ session('contact_success') ? 'text-emerald-600' : 'text-red-600' }}">
        {{ session('contact_success') ?? session('contact_error') }}
    </div>
@endif

{{-- ══════════════════════════════════════════════════════════
     HEADER
══════════════════════════════════════════════════════════ --}}
<header id="main-header" class="public-header font-plus sticky top-0 z-40"
    @if($headerImage && $headerImage->isVisible())
        style="--header-bg-image: url('{{ $headerImage->image_url }}');"
    @endif
>
    <div class="max-w-[96rem] mx-auto px-4 sm:px-6 lg:px-8 h-[4.25rem] md:h-[5.25rem] grid grid-cols-[auto_1fr_auto] items-center gap-4 md:gap-6">
        {{-- Logo officiel « Le Joyau », version horizontale sans signature (largeur < 200 px : charte, p. 3). --}}
        <a href="{{ route('home') }}" class="public-brand-rail ti-header-logo flex items-center shrink-0" aria-label="{{ $siteBrand['site_name'] }} — {{ __('Accueil') }}">
            <span class="tiv-logo">
                <img class="tiv-logo__mark" src="{{ asset('images/brand/emblem.png') }}?v=2026-10" alt="" width="510" height="590" decoding="async">
                <span class="tiv-logo__txt">
                    <span class="tiv-logo__name"><span class="tiv-logo__a">{{ __('TRÉSORS') }}</span> <span class="tiv-logo__b">{{ __('D’IVOIRE') }}</span></span>
                    <span class="tiv-logo__tag">{{ __('Tourisme') }}<i></i>{{ __('Culture') }}<i></i>{{ __('Patrimoine') }}</span>
                </span>
            </span>
        </a>

        <nav class="public-nav-rail hidden min-[1400px]:flex items-center justify-center gap-0.5 min-w-0 overflow-x-hidden overflow-y-visible">
            @foreach($publicNavItems as $item)
                @continue(! empty($item['headerHidden']))
                @if(!empty($item['dropdown']))
                <div class="relative" id="hotels-nav-dropdown">
                    <a href="{{ $item['href'] }}"
                       class="public-nav-pill public-nav-pill-glow whitespace-nowrap inline-flex items-center gap-1 {{ $item['active'] ? 'is-active' : '' }} {{ ! empty($item['wideOnly']) ? 'max-[1599px]:!hidden' : '' }}">
                        {{ $item['shortLabel'] ?? $item['label'] }}
                        <i class="fas fa-chevron-down text-[7px] opacity-60 shrink-0 transition-transform duration-200" id="hotels-nav-chevron"></i>
                    </a>
                    <div class="hidden fixed z-[9999]" id="hotels-nav-panel">
                        <div class="mdd is-wide" role="menu" aria-label="{{ $item['label'] }}">
                            <a href="{{ route('accommodations.index') }}" class="mdd-item {{ request()->routeIs('accommodations.*') ? 'is-on' : '' }}" role="menuitem">
                                <span class="mdd-txt"><b>{{ __('Hôtels') }}</b><small>{{ __('Hôtels, résidences et lodges') }}</small></span>
                            </a>
                            @foreach($providerSectors as $sector)
                                @continue($sector->slug === 'hotels')
                                @php [, $secText] = $sectorMeta[$sector->slug] ?? ['widget', __('Adresses vérifiées')]; @endphp
                                <a href="{{ $sectorUrl($sector) }}" class="mdd-item" role="menuitem">
                                    <span class="mdd-txt"><b>{{ $sector->localized('name') }}</b><small>{{ $secText }}</small></span>
                                </a>
                            @endforeach
                            <p class="mdd-foot"><span>{{ __('Toutes nos adresses sont vérifiées.') }}</span><a href="{{ route('providers.index') }}">{{ __('Voir l\'annuaire') }} →</a></p>
                        </div>
                    </div>
                </div>
                <script>
                (function () {
                    var wrap = document.getElementById('hotels-nav-dropdown');
                    if (!wrap || wrap.dataset.wired) return;
                    wrap.dataset.wired = '1';
                    var panel = document.getElementById('hotels-nav-panel');
                    var chevron = document.getElementById('hotels-nav-chevron');
                    // Sort le panneau de la hiérarchie du menu (position:fixed calculée en JS) pour
                    // échapper à tout ancêtre qui le tronquerait/masquerait (overflow, stacking context...).
                    document.body.appendChild(panel);
                    var closeTimer = null;
                    function position() {
                        var rect = wrap.getBoundingClientRect();
                        // Panneau large : il reste dans l'écran (mesuré une fois affiché).
                        panel.style.left = Math.max(8, Math.min(rect.left, window.innerWidth - panel.offsetWidth - 16)) + 'px';
                        panel.style.top = (rect.bottom + 8) + 'px';
                    }
                    function open() {
                        clearTimeout(closeTimer);
                        panel.classList.remove('hidden');
                        position();
                        chevron.classList.add('rotate-180');
                    }
                    function scheduleClose() {
                        clearTimeout(closeTimer);
                        closeTimer = setTimeout(function () {
                            panel.classList.add('hidden');
                            chevron.classList.remove('rotate-180');
                        }, 200);
                    }
                    wrap.addEventListener('mouseenter', open);
                    wrap.addEventListener('mouseleave', scheduleClose);
                    wrap.addEventListener('focusin', open);
                    wrap.addEventListener('focusout', scheduleClose);
                    panel.addEventListener('mouseenter', function () { clearTimeout(closeTimer); });
                    panel.addEventListener('mouseleave', scheduleClose);
                    window.addEventListener('scroll', function () {
                        if (!panel.classList.contains('hidden')) panel.classList.add('hidden');
                    }, true);
                    window.addEventListener('resize', function () {
                        if (!panel.classList.contains('hidden')) position();
                    });
                })();
                </script>
                @else
                {{-- Rubriques secondaires (is-wide) : toujours visibles sur ordinateur, réduites à leur icône sur les écrans étroits. --}}
                <a href="{{ $item['href'] }}" @if(! empty($item['wideOnly'])) title="{{ $item['label'] }}" @endif
                   class="public-nav-pill public-nav-pill-glow whitespace-nowrap inline-flex items-center gap-1 {{ $item['active'] ? 'is-active' : '' }} {{ ! empty($item['wideOnly']) ? 'is-wide' : '' }}">
                    <span class="pill-label">{{ $item['shortLabel'] ?? $item['label'] }}</span>
                </a>
                @endif
            @endforeach
            {{-- Médiathèque : Galerie photo + Vidéos (menu déroulant, même mécanique que « Hôtels & Résidences »). --}}
            <div class="relative" id="media-nav-dropdown">
                <a href="{{ route('gallery.public') }}" aria-haspopup="true"
                   class="public-nav-pill public-nav-pill-glow whitespace-nowrap inline-flex items-center gap-1 {{ $publicMediaActive ? 'is-active' : '' }}">
                    {{ __('Médiathèque') }}
                    <i class="fas fa-chevron-down text-[7px] opacity-60 shrink-0 transition-transform duration-200" id="media-nav-chevron"></i>
                </a>
                {{-- Styles propres au panneau (classes « mdd- ») : le thème clair réécrit les couleurs Tailwind
                     (text-gray-200, text-white…), ce qui rendait les libellés illisibles sur fond vert. --}}
                <style>
                    .mdd { width: 300px; padding: 8px; border-radius: 18px; background: #fff; border: 1px solid #C3DACD; box-shadow: 0 24px 50px -28px rgba(14,59,42,.45); font-family: 'Montserrat', sans-serif; }
                    .mdd-item { display: flex; align-items: center; gap: 12px; padding: 10px 12px; border-radius: 12px; text-decoration: none; transition: background .15s ease; }
                    .mdd-item:hover, .mdd-item:focus-visible { background: #E6F0EA; outline: none; }
                    .mdd-item.is-on { background: #E6F0EA; }
                    .mdd-ico { flex: none; width: 42px; height: 42px; border-radius: 12px; background: #E6F0EA; color: #EB6E00; display: inline-flex; align-items: center; justify-content: center; font-size: 20px; }
                    .mdd-item:hover .mdd-ico { background: var(--ti-ic, #EB6E00); border-color: var(--ti-ic, #EB6E00); color: #fff; }
                    .mdd-ico--sm { width: 32px; height: 32px; border-radius: 10px; font-size: 16px; }
                    .mdd-txt b { display: block; font-size: 14.5px; font-weight: 700; color: #111111; line-height: 1.3; }
                    .mdd-txt small { display: block; margin-top: 2px; font-size: 12.5px; color: #557466; line-height: 1.35; }
                    .mdd-item:hover .mdd-txt b { color: #B85600; }
                    .mdd.is-wide { width: 620px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 2px; }
                    .mdd-foot { grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: 10px; margin: 6px 4px 2px; padding: 10px 8px 4px; border-top: 1px solid #E6F0EA; font-size: 12.5px; color: #557466; }
                    .mdd-foot a { font-weight: 700; color: #B85600; text-decoration: none; }
                    .mdd-foot a:hover { text-decoration: underline; text-underline-offset: 3px; }
                    .mdd-new { display: inline-block; margin-left: 4px; padding: 1px 7px; border-radius: 999px; background: #EB6E00; color: #fff; font-style: normal; font-size: 10.5px; font-weight: 800; vertical-align: 2px; }
                </style>
                <div class="hidden fixed z-[9999]" id="media-nav-panel">
                    <div class="mdd" role="menu" aria-label="{{ __('Médiathèque') }}">
                        <a href="{{ route('gallery.public') }}" class="mdd-item {{ request()->routeIs('gallery.public*') ? 'is-on' : '' }}" role="menuitem">
                            <span class="mdd-txt"><b>{{ __('Galerie photo') }}</b><small>{{ __('Les plus belles images du pays') }}</small></span>
                        </a>
                        <a href="{{ route('videos.index') }}" class="mdd-item {{ request()->routeIs('videos.*') ? 'is-on' : '' }}" role="menuitem">
                            <span class="mdd-txt"><b>{{ __('Vidéos') }}</b><small>{{ __('À regarder, puis à réserver') }}</small></span>
                        </a>
                        <a href="{{ route('films.index') }}" class="mdd-item {{ request()->routeIs('films.*') ? 'is-on' : '' }}" role="menuitem">
                            <span class="mdd-txt"><b>{{ __('Cinéma d\'Ivoire') }} <em class="mdd-new">{{ __('Nouveau') }}</em></b><small>{{ __('Films documentaires et de fiction') }}</small></span>
                        </a>
                        <a href="{{ route('comics.index') }}" class="mdd-item {{ request()->routeIs('comics.*') ? 'is-on' : '' }}" role="menuitem">
                            <span class="mdd-txt"><b>{{ __('Les Astuces de Mian') }} <em class="mdd-new">{{ __('Nouveau') }}</em></b><small>{{ __('Bandes dessinées à lire gratuitement') }}</small></span>
                        </a>
                    </div>
                </div>
            </div>
            <script>
            (function () {
                var wrap = document.getElementById('media-nav-dropdown');
                if (!wrap || wrap.dataset.wired) return;
                wrap.dataset.wired = '1';
                var panel = document.getElementById('media-nav-panel'), chevron = document.getElementById('media-nav-chevron'), t = null;
                document.body.appendChild(panel);
                function position() { var r = wrap.getBoundingClientRect(); panel.style.left = Math.min(r.left, window.innerWidth - 316) + 'px'; panel.style.top = (r.bottom + 8) + 'px'; }
                function open() { clearTimeout(t); position(); panel.classList.remove('hidden'); chevron.classList.add('rotate-180'); }
                function later() { clearTimeout(t); t = setTimeout(function () { panel.classList.add('hidden'); chevron.classList.remove('rotate-180'); }, 200); }
                wrap.addEventListener('mouseenter', open); wrap.addEventListener('mouseleave', later);
                wrap.addEventListener('focusin', open); wrap.addEventListener('focusout', later);
                panel.addEventListener('mouseenter', function () { clearTimeout(t); }); panel.addEventListener('mouseleave', later);
                panel.addEventListener('focusin', function () { clearTimeout(t); }); panel.addEventListener('focusout', later);
                window.addEventListener('scroll', function () { panel.classList.add('hidden'); }, true);
                window.addEventListener('resize', function () { if (!panel.classList.contains('hidden')) position(); });
            })();
            </script>
        </nav>

        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            {{-- Sélecteur FR/EN masqué tant que l'interface n'est pas traduite (il ne changeait que sa propre couleur).
                 Pour le réafficher : LANGUAGE_SWITCH=true dans le .env une fois les traductions en place. --}}
            @if(env('LANGUAGE_SWITCH', false))
            <div class="lang-switch-ultra hidden sm:inline-flex">
                <a href="{{ route('lang.switch', 'fr') }}"
                   class="{{ session('locale', app()->getLocale()) === 'fr' ? 'bg-green-500 text-dark-900 shadow-sm' : 'text-gray-400 hover:text-white' }}">FR</a>
                <a href="{{ route('lang.switch', 'en') }}"
                   class="{{ session('locale', app()->getLocale()) === 'en' ? 'bg-green-500 text-dark-900 shadow-sm' : 'text-gray-400 hover:text-white' }}">EN</a>
            </div>
            @endif

            {{-- Recherche --}}
            <a href="{{ route('search') }}"
               class="hdr-btn w-9 h-9 flex items-center justify-center rounded-full border border-white/10 bg-white/[0.04] text-gray-400 hover:text-green-300 hover:border-green-500/30 hover:bg-green-500/5 transition"
               title="{{ __('Recherche') }}">
                <i class="fas fa-magnifying-glass text-sm"></i>
            </a>

            @auth
            @php $__initials = strtoupper(substr(auth()->user()->first_name ?? '', 0, 1) . substr(auth()->user()->last_name ?? '', 0, 1)); @endphp
            <div class="relative block" id="nav-user-dropdown-wrap">

                {{-- Trigger --}}
                <button type="button" id="nav-user-dropdown-btn"
                        class="hdr-user group inline-flex items-center gap-2 pl-1.5 pr-2 2xl:pr-3.5 py-1.5 rounded-full border border-white/10 bg-white/4 hover:border-orange-500/30 hover:bg-orange-500/6 transition-all duration-200">
                    <span class="hdr-avatar w-7 h-7 rounded-full flex items-center justify-center text-[11px] font-bold text-white">
                        {{ $__initials }}
                    </span>
                    <span class="hidden 2xl:inline text-sm font-medium text-gray-300 group-hover:text-orange-100 transition-colors">{{ __('Mon espace') }}</span>
                    <i class="fas fa-chevron-down text-[9px] text-gray-500 group-hover:text-orange-400 transition-all duration-200" id="nav-dd-chevron"></i>
                </button>

                {{-- Dropdown (même famille que le menu utilisateur du back-office) --}}
                @php
                    $__u = auth()->user();
                    $__role = $__u->role;
                    $__roleLabel = ['admin' => __('Admin'), 'editor' => __('Éditeur'), 'provider' => __('Prestataire')][$__role] ?? __('Voyageur');
                    // [route, icône, libellé, sous-titre, teinte RGB]
                    $__links = match ($__role) {
                        'admin' => [
                            [route('admin.dashboard'), 'fa-gauge-high', __('Tableau de bord'), __('Vue d\'ensemble'), '49,98,28'],
                            [route('admin.users.index'), 'fa-users', __('Utilisateurs'), __('Comptes et rôles'), '50,118,97'],
                            [route('admin.payments.index'), 'fa-chart-line', __('Finance'), __('Paiements et revenus'), '201,138,12'],
                            [route('account.edit'), 'fa-user', __('Mon compte'), __('Profil et mot de passe'), '239,124,43'],
                        ],
                        'editor' => [
                            [route('editor.dashboard'), 'fa-gauge-high', __('Tableau de bord'), __('Vue d\'ensemble'), '49,98,28'],
                            [route('editor.articles.index'), 'fa-pen-nib', __('Mes articles'), __('Rédiger et publier'), '50,118,97'],
                            [route('account.edit'), 'fa-user', __('Mon compte'), __('Profil et mot de passe'), '239,124,43'],
                        ],
                        'provider' => [
                            [route('provider.dashboard'), 'fa-gauge-high', __('Tableau de bord'), __('Vue d\'ensemble'), '49,98,28'],
                            [route('provider.profile.edit'), 'fa-store', __('Ma fiche'), __('Votre activité en ligne'), '50,118,97'],
                            [route('provider.billing.plans'), 'fa-gem', __('Mon forfait'), __('Abonnement et options'), '201,138,12'],
                            [route('account.edit'), 'fa-user', __('Mon compte'), __('Profil et mot de passe'), '239,124,43'],
                        ],
                        default => null,
                    };
                    $__tiles = $__links ? [] : [
                        [route('visitor.reservations.index'), 'fa-bed', __('Réservations'), '49,98,28'],
                        [route('visitor.receipts.index'), 'fa-receipt', __('Reçus'), '50,118,97'],
                        [route('visitor.wallet.index'), 'fa-wallet', __('Portefeuille'), '201,138,12'],
                        [route('visitor.purchases.index'), 'fa-image', __('Achats'), '239,124,43'],
                        [route('visitor.art-orders.index'), 'fa-palette', __('Commandes Art'), '185,80,10'],
                        [route('visitor.favorites.index'), 'fa-heart', __('Favoris'), '225,29,72'],
                        [route('visitor.notifications.index'), 'fa-bell', __('Notifications'), '50,118,97'],
                        [route('visitor.profile.edit'), 'fa-user-pen', __('Mon profil'), '49,98,28'],
                    ];
                @endphp
                <div id="nav-user-dropdown" class="hidden pdd" role="menu">
                    <div class="pdd-head">
                        @include('partials.ivorian-motifs', ['culture' => 'national'])
                        <span class="pdd-av"><span>{{ $__initials }}</span></span>
                        <div class="pdd-head__txt">
                            <b>{{ $__u->first_name }} {{ $__u->last_name }}</b>
                            <small>{{ $__u->email }}</small>
                            <span class="pdd-badge"><i class="fas {{ $__role === 'visitor' ? 'fa-suitcase-rolling' : 'fa-shield-halved' }}"></i>{{ $__roleLabel }}</span>
                        </div>
                    </div>

                    @if($__links)
                        <div class="pdd-list">
                            @foreach($__links as [$__href, $__icon, $__label, $__sub, $__tone])
                                <a href="{{ $__href }}" class="pdd-item" role="menuitem" style="--t: {{ $__tone }}">
                                    <span class="pdd-ic"><i class="fas {{ $__icon }}"></i></span>
                                    <span class="pdd-txt"><b>{{ $__label }}</b><small>{{ $__sub }}</small></span>
                                    <i class="fas fa-arrow-right pdd-go" aria-hidden="true"></i>
                                </a>
                            @endforeach
                        </div>
                    @else
                        <a href="{{ route('visitor.dashboard') }}" class="pdd-item pdd-feature" role="menuitem" style="--t: 49,98,28">
                            <span class="pdd-ic"><i class="fas fa-gauge-high"></i></span>
                            <span class="pdd-txt"><b>{{ __('Tableau de bord') }}</b><small>{{ __('Votre voyage en un coup d\'œil') }}</small></span>
                            <i class="fas fa-arrow-right pdd-go" aria-hidden="true"></i>
                        </a>
                        <div class="pdd-grid">
                            @foreach($__tiles as [$__href, $__icon, $__label, $__tone])
                                <a href="{{ $__href }}" class="pdd-tile" role="menuitem" style="--t: {{ $__tone }}">
                                    <span class="pdd-ic"><i class="fas {{ $__icon }}"></i></span>{{ $__label }}
                                </a>
                            @endforeach
                        </div>
                    @endif

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="pdd-out" role="menuitem"><i class="fas fa-power-off"></i>{{ __('Déconnexion') }}</button>
                    </form>
                </div>
            </div>
            @else
            <a href="{{ route('login') }}"
               class="hidden sm:inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-gray-200 btn-ghost-header">
                {{ __('Connexion') }}
            </a>
            <a href="{{ route('plans.public') }}"
               class="hdr-subscribe inline-flex items-center gap-1.5 px-3.5 sm:px-5 py-2 text-dark-900 text-xs sm:text-sm font-bold btn-gold-header">
                <span>{{ __('S’abonner') }}</span>
            </a>
            @endauth

            <button id="public-menu-toggle" type="button"
                class="hdr-btn min-[1400px]:hidden w-10 h-10 flex items-center justify-center rounded-xl border border-white/10 bg-white/[0.04] text-gray-200 hover:text-white hover:border-green-500/30 hover:bg-green-500/5 transition">
                <i class="fas fa-bars-staggered text-sm"></i>
            </button>
        </div>
    </div>

    {{-- Mobile menu --}}
    <div id="public-mobile-menu" class="mobile-menu-ultra min-[1400px]:hidden hidden">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 space-y-1.5 font-plus">
            @foreach($publicNavItems as $item)
                @continue(! empty($item['headerHidden']))  {{-- Annuaire : masqué dans le menu mobile comme dans l'en-tête --}}
                @if(!empty($item['dropdown']))
                <div>
                    <button type="button" onclick="this.nextElementSibling.classList.toggle('hidden'); this.querySelector('.fa-chevron-down').classList.toggle('rotate-180')"
                            class="mnav-row w-full flex items-center justify-between px-3 py-2 text-gray-700 font-medium text-sm tracking-wide {{ $item['active'] ? 'is-active' : '' }}">
                        <span class="flex items-center gap-3">{{ $item['label'] }}</span>
                        <i class="fas fa-chevron-down text-xs transition-transform duration-200"></i>
                    </button>
                    <div class="hidden">
                        <div class="flex flex-col divide-y divide-black/5 px-2 py-1">
                            <a href="{{ route('accommodations.index') }}" class="flex items-center gap-3 px-2 py-3 group">
                                <p class="font-semibold text-xs text-gray-800 flex-1">{{ __('Hôtels') }}</p>
                                <i class="fas fa-chevron-right text-[10px] text-gray-300 group-hover:text-gray-500 transition"></i>
                            </a>
                            @foreach($providerSectors as $sector)
                                @continue($sector->slug === 'hotels')
                                <a href="{{ $sectorUrl($sector) }}" class="flex items-center gap-3 px-2 py-3 group">
                                    <p class="font-semibold text-xs text-gray-800 flex-1">{{ $sector->localized('name') }}</p>
                                    <i class="fas fa-chevron-right text-[10px] text-gray-300 group-hover:text-gray-500 transition"></i>
                                </a>
                            @endforeach
                        </div>
                    </div>
                </div>
                @else
                <a href="{{ $item['href'] }}" class="mnav-row flex items-center gap-3 px-3 py-2 text-gray-700 font-medium text-sm tracking-wide {{ $item['active'] ? 'is-active' : '' }}">
                    {{ $item['label'] }}
                </a>
                @endif
            @endforeach
            {{-- Médiathèque (accordéon) --}}
            <div>
                <button type="button" onclick="this.nextElementSibling.classList.toggle('hidden'); this.querySelector('.fa-chevron-down').classList.toggle('rotate-180'); this.setAttribute('aria-expanded', this.getAttribute('aria-expanded') === 'true' ? 'false' : 'true')"
                        aria-expanded="{{ $publicMediaActive ? 'true' : 'false' }}"
                        class="mnav-row w-full flex items-center justify-between px-3 py-2 text-gray-700 font-medium text-sm tracking-wide {{ $publicMediaActive ? 'is-active' : '' }}">
                    <span class="flex items-center gap-3">{{ __('Médiathèque') }}</span>
                    <i class="fas fa-chevron-down text-xs transition-transform duration-200 {{ $publicMediaActive ? 'rotate-180' : '' }}"></i>
                </button>
                <div class="{{ $publicMediaActive ? '' : 'hidden' }}">
                    <div class="flex flex-col divide-y divide-black/5 px-2 py-1">
                        <a href="{{ route('gallery.public') }}" class="flex items-center gap-3 px-2 py-3 group">
                            <p class="font-semibold text-xs text-gray-800 flex-1">{{ __('Galerie photo') }}</p>
                            <i class="fas fa-chevron-right text-[10px] text-gray-300 group-hover:text-gray-500 transition"></i>
                        </a>
                        <a href="{{ route('videos.index') }}" class="flex items-center gap-3 px-2 py-3 group">
                            <p class="font-semibold text-xs text-gray-800 flex-1">{{ __('Vidéos') }}</p>
                            <i class="fas fa-chevron-right text-[10px] text-gray-300 group-hover:text-gray-500 transition"></i>
                        </a>
                        <a href="{{ route('films.index') }}" class="flex items-center gap-3 px-2 py-3 group">
                            <p class="font-semibold text-xs text-gray-800 flex-1">{{ __('Cinéma d\'Ivoire') }} <span style="display:inline-block;margin-left:4px;padding:1px 7px;border-radius:999px;background:#EB6E00;color:#fff;font-size:10px;font-weight:800">{{ __('Nouveau') }}</span></p>
                            <i class="fas fa-chevron-right text-[10px] text-gray-300 group-hover:text-gray-500 transition"></i>
                        </a>
                        <a href="{{ route('comics.index') }}" class="flex items-center gap-3 px-2 py-3 group">
                            <p class="font-semibold text-xs text-gray-800 flex-1">{{ __('Les Astuces de Mian') }} <span style="display:inline-block;margin-left:4px;padding:1px 7px;border-radius:999px;background:#EB6E00;color:#fff;font-size:10px;font-weight:800">{{ __('Nouveau') }}</span></p>
                            <i class="fas fa-chevron-right text-[10px] text-gray-300 group-hover:text-gray-500 transition"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="pt-4 mt-2 border-t border-black/10 flex flex-col gap-2">
                <a href="{{ route('login') }}" class="text-center py-3 text-sm font-semibold text-gray-700 btn-ghost-header">{{ __('Connexion') }}</a>
                <a href="{{ route('plans.public') }}" class="text-center py-3 text-sm font-bold text-dark-900 btn-gold-header">{{ __('S’abonner') }}</a>
            </div>
        </div>
    </div>
</header>

{{-- ══════════════════════════════════════════════════════════
     FLASH INFO — bandeau défilant, géré depuis le back-office
     (Administration → Apparence → Flash info)
══════════════════════════════════════════════════════════ --}}
@if($activeFlashInfos->isNotEmpty())
@php
    $flashAllDismissible = $activeFlashInfos->every(fn ($f) => $f->is_dismissible);
    $flashIdsKey = $activeFlashInfos->pluck('id')->implode(',');
    $flashDuration = max(35, $activeFlashInfos->count() * 10);
@endphp
<div id="flash-ticker" class="flash-ticker relative z-10 overflow-hidden text-white"
     data-flash-ids="{{ $flashIdsKey }}" role="region" aria-label="{{ __('Fil d\'actualités') }}">
    <div class="flash-ticker-bg absolute inset-0 pointer-events-none" aria-hidden="true"></div>
    <div class="flash-ticker-sheen absolute inset-0 pointer-events-none" aria-hidden="true"></div>
    <div class="flash-ticker-accent absolute inset-x-0 top-0 h-px pointer-events-none" aria-hidden="true"></div>
    <div class="flash-ticker-accent-bottom absolute inset-x-0 bottom-0 h-px pointer-events-none" aria-hidden="true"></div>

    <div class="relative mx-auto flex min-h-[3.75rem] max-w-[95rem] items-center gap-2.5 px-3 py-2.5 sm:min-h-[4.5rem] sm:gap-5 sm:px-5 sm:py-4 md:min-h-[5.75rem] md:gap-8 md:px-10">
        <div class="shrink-0">
            <span class="flash-ticker-badge">
                <span class="flash-ticker-badge-orb">
                    <i class="fas fa-bullhorn flash-ticker-badge-horn" aria-hidden="true"></i>
                    <span class="flash-ticker-badge-ring"></span>
                    <span class="flash-ticker-badge-ring flash-ticker-badge-ring--2"></span>
                </span>
                <span class="flash-ticker-badge-copy">
                    <span class="flash-ticker-badge-live">{{ __('Flash') }}</span>
                    <span class="flash-ticker-badge-title">{{ __('Info') }}</span>
                </span>
            </span>
        </div>

        <div class="flash-ticker-track relative min-w-0 flex-1 overflow-hidden">
            <div class="flash-ticker-scroll flex w-max items-center whitespace-nowrap" style="animation-duration: {{ $flashDuration }}s">
                @for ($pass = 0; $pass < 2; $pass++)
                    @foreach($activeFlashInfos as $flash)
                        @if($flash->link_url)
                        <a href="{{ $flash->link_url }}" class="flash-ticker-item flash-ticker-item--{{ $flash->type }}">
                            <span class="flash-ticker-marker"></span>{{ $flash->message }}
                        </a>
                        @else
                        <span class="flash-ticker-item flash-ticker-item--{{ $flash->type }}">
                            <span class="flash-ticker-marker"></span>{{ $flash->message }}
                        </span>
                        @endif
                        <span class="flash-ticker-sep" aria-hidden="true"></span>
                    @endforeach
                @endfor
            </div>
        </div>

        @if($flashAllDismissible)
        <button type="button" class="flash-ticker-close shrink-0" onclick="dismissFlashTicker()" aria-label="{{ __('Fermer le fil d\'actualités') }}">
            <i class="fas fa-xmark"></i>
        </button>
        @endif
    </div>
</div>
<script>
    (function () {
        var el = document.getElementById('flash-ticker');
        if (!el) return;
        var storageKey = 'flashTickerDismissed';
        var currentIds = el.dataset.flashIds || '';

        window.dismissFlashTicker = function () {
            el.remove();
            try { localStorage.setItem(storageKey, currentIds); } catch (e) { /* indisponible : ignoré */ }
        };

        // Exécuté immédiatement pour éviter tout flash si le visiteur avait déjà
        // fermé exactement ce même jeu de messages lors d'une visite précédente.
        try {
            if (localStorage.getItem(storageKey) === currentIds) el.remove();
        } catch (e) { /* localStorage indisponible : on ignore */ }
    })();
</script>
@endif

{{-- ══════════════════════════════════════════════════════════
     MODAL DE CONTACT
══════════════════════════════════════════════════════════ --}}
<div id="contact-modal" class="hidden fixed inset-0 z-[60] p-4 bg-black/40" role="dialog" aria-modal="true" aria-labelledby="contact-modal-title">
    <div class="absolute inset-0" onclick="closeContactModal()" aria-hidden="true"></div>
    <style>
        /* Fenêtre de contact : en-tête vert à motifs, sujets en un clic, champs confortables. Aplats. */
        .ct { position: relative; width: 100%; max-width: 560px; max-height: 92vh; overflow-y: auto; border-radius: 26px; background: #fff; color: #111111; font-family: 'Montserrat', sans-serif; }
        .ct-head { position: relative; overflow: hidden; padding: 22px 24px 26px; background: #006B3F; color: #fff; }
        .ct-head .ivm-g { opacity: .1 !important; }
        .ct-head .ivm-g > * { stroke: #FFFFFF !important; }
        .ct-head > :not(.ivm):not(.ivm-band) { position: relative; z-index: 1; }
        .ct-head .ivm-band { height: 6px; }
        .ct-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 14px; }
        .ct-kick { display: inline-flex; align-items: center; gap: 7px; padding: 5px 11px; border-radius: 999px; background: rgba(255,255,255,.12); color: #FFFFFF; font-size: 11px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
        .ct-title { margin: 10px 0 0; font-family: 'Montserrat', serif; font-size: 26px; font-weight: 700; line-height: 1.15; color: #fff; }
        .ct-sub { margin: 6px 0 0; font-size: 14px; color: #C3DACD; }
        .ct-close { flex: none; width: 40px; height: 40px; border-radius: 999px; border: 0; background: rgba(255,255,255,.12); color: #fff; font-size: 18px; cursor: pointer; }
        .ct-close:hover { background: rgba(255,255,255,.22); }
        .ct-trust { display: flex; flex-wrap: wrap; gap: 6px 14px; margin: 14px 0 0; padding: 0; list-style: none; font-size: 12.5px; color: #E6F0EA; }
        .ct-trust li { display: inline-flex; align-items: center; gap: 6px; }
        .ct-trust a { color: #fff; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
        .ct-form { padding: 20px 24px 24px; display: flex; flex-direction: column; gap: 14px; }
        .ct-topics { display: flex; flex-wrap: wrap; gap: 6px; }
        .ct-topics button { height: 34px; padding: 0 13px; border-radius: 999px; border: 1px solid #C3DACD; background: #fff; color: #111111; font-size: 13px; font-weight: 600; cursor: pointer; }
        .ct-topics button:hover { border-color: #EB6E00; color: #B85600; }
        .ct-topics button.is-on { background: #E6F0EA; border-color: #EB6E00; color: #B85600; }
        .ct-label { display: block; margin: 0 0 6px; font-size: 13px; font-weight: 700; color: #111111; }
        .ct-label em { font-style: normal; font-weight: 600; color: #557466; }
        .ct-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .ct-input { width: 100%; min-height: 48px; padding: 12px 14px; border-radius: 14px; border: 1.5px solid #C3DACD; background: #FFFFFF; color: #111111; font: inherit; font-size: 15px; outline: none; transition: border-color .15s ease, background .15s ease; }
        .ct-input:focus { border-color: #EB6E00; background: #fff; box-shadow: 0 0 0 4px rgba(235,110,0,.12); }
        textarea.ct-input { min-height: 130px; resize: vertical; line-height: 1.55; }
        .ct-err { margin: 5px 0 0; font-size: 12.5px; font-weight: 600; color: #b42318; }
        .ct-count { margin: 5px 0 0; text-align: right; font-size: 12px; color: #557466; }
        .ct-send { display: flex; align-items: center; justify-content: center; gap: 9px; height: 52px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 15.5px; font-weight: 800; cursor: pointer; }
        .ct-send:hover { background: #B85600; }
        .ct-legal { margin: 0; text-align: center; font-size: 12px; color: #557466; }
        .ct button:focus-visible, .ct a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
        @media (max-width: 520px) {
            #contact-modal { padding: 0 !important; align-items: flex-end !important; }
            .ct { max-width: none; max-height: 94vh; border-radius: 24px 24px 0 0; }
            .ct-row { grid-template-columns: minmax(0, 1fr); }
            .ct-title { font-size: 22px; }
            .ct-head { padding: 18px 18px 22px; }
            .ct-form { padding: 16px 18px 20px; }
        }
    </style>
    <div class="ct">
        <div class="ct-head">
            @include('partials.ivorian-motifs', ['culture' => 'newsletter'])
            <div class="ct-top">
                <div>
                    <span class="ct-kick"><x-icon name="chat-round-dots" />{{ __('Contact') }}</span>
                    <p id="contact-modal-title" class="ct-title">{{ __('Envoyez-nous un message') }}</p>
                    <p class="ct-sub">{{ __('Nous vous répondrons dans les plus brefs délais.') }}</p>
                </div>
                <button type="button" onclick="closeContactModal()" class="ct-close" aria-label="{{ __('Fermer') }}">×</button>
            </div>
            <ul class="ct-trust">
                <li><x-icon name="shield-check" />{{ __('Données protégées') }}</li>
                <li><x-icon name="chat-round-dots" />{{ __('Ou appelez le') }} <a href="{{ $topPhoneHref }}">{{ $topPhoneDisplay }}</a></li>
            </ul>
        </div>
        <form method="post" action="{{ route('contact.store') }}" class="ct-form">
            @csrf
            {{-- Marqueur : rouvre cette fenêtre seulement si l'erreur vient de ce formulaire
                 (la connexion et l'inscription ont aussi un champ « email »). --}}
            <input type="hidden" name="_contact_form" value="1">

            <div>
                <span class="ct-label">{{ __('Votre demande concerne') }} <em>{{ __('(facultatif)') }}</em></span>
                <div class="ct-topics" data-ct-topics>
                    @foreach(['devis' => __('Demande de devis'), 'reservation' => __('Réservation'), 'prestataire' => __('Devenir prestataire'), 'partenariat' => __('Partenariat'), 'erreur' => __('Signaler une erreur'), 'autre' => __('Autre')] as $topicKey => $topic)
                        <button type="button" data-topic="{{ $topicKey }}">{{ $topic }}</button>
                    @endforeach
                </div>
            </div>

            <div class="ct-row">
                <div>
                    <label for="contact-name" class="ct-label">{{ __('Nom complet') }}</label>
                    <input id="contact-name" name="name" type="text" required maxlength="255" value="{{ old('name') }}" class="ct-input" placeholder="{{ __('Jean Dupont') }}" autocomplete="name">
                    @error('name')<p class="ct-err">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="contact-email" class="ct-label">{{ __('E-mail') }}</label>
                    <input id="contact-email" name="email" type="email" required maxlength="255" value="{{ old('email') }}" class="ct-input" placeholder="vous@exemple.ci" autocomplete="email">
                    @error('email')<p class="ct-err">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="contact-subject" class="ct-label">{{ __('Objet') }}</label>
                <input id="contact-subject" name="subject" type="text" required maxlength="255" value="{{ old('subject') }}" class="ct-input" placeholder="{{ __('Sujet de votre message') }}">
                @error('subject')<p class="ct-err">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="contact-message" class="ct-label">{{ __('Message') }}</label>
                <textarea id="contact-message" name="message" rows="5" required maxlength="5000" class="ct-input" placeholder="{{ __('Comment pouvons-nous vous aider ?') }}">{{ old('message') }}</textarea>
                <p class="ct-count" data-ct-count>0 / 5000</p>
                @error('message')<p class="ct-err">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="ct-send"><x-icon name="plane" />{{ __('Envoyer le message') }}</button>
            <p class="ct-legal">{{ __('Vos informations servent uniquement à vous répondre.') }}</p>
        </form>
    </div>
    <script>
    (function () {
        const subject = document.getElementById('contact-subject'), msg = document.getElementById('contact-message'), count = document.querySelector('[data-ct-count]');
        document.querySelectorAll('[data-ct-topics] button').forEach(b => b.addEventListener('click', () => {
            document.querySelectorAll('[data-ct-topics] button').forEach(x => x.classList.toggle('is-on', x === b));
            subject.value = b.textContent.trim();
        }));
        const upd = () => { count.textContent = msg.value.length + ' / 5000'; };
        msg.addEventListener('input', upd); upd();
    })();
    </script>
</div>
@if(old('_contact_form') && $errors->hasAny(['name', 'email', 'subject', 'message']))
    <span id="contact-modal-autoopen" class="hidden" aria-hidden="true"></span>
@endif

@include('partials.mian-welcome')

{{-- Barre d'onglets mobile (bas d'écran) : accès rapide + bouton Menu (ouvre le menu de l'en-tête) --}}
@php
    $tabUser = auth()->user();
    $tabDashboard = $tabUser ? match ($tabUser->role) {
        'admin' => route('admin.dashboard'),
        'editor' => route('editor.dashboard'),
        'provider' => route('provider.dashboard'),
        default => route('visitor.dashboard'),
    } : null;
@endphp
<style>
    .ti-tabbar { display: none; }
    @media (max-width: 767px) {
        body { padding-bottom: calc(72px + env(safe-area-inset-bottom)); }
        .ti-tabbar {
            display: grid; grid-template-columns: repeat(5, 1fr); align-items: end;
            position: fixed; left: 0; right: 0; bottom: 0; z-index: 45;
            padding: 6px 4px calc(6px + env(safe-area-inset-bottom));
            background: #ffffff; border-top: 1px solid #C3DACD; box-shadow: 0 -6px 20px rgb(14 59 42 / .08);
        }
        .ti-tab {
            display: flex; flex-direction: column; align-items: center; gap: 3px;
            padding: 6px 2px; border: 0; background: none; cursor: pointer;
            font: 600 11px/1.1 Montserrat, system-ui, sans-serif; color: #557466; text-decoration: none;
        }
        .ti-tab i { font-size: 19px; height: 24px; display: flex; align-items: center; }
        .ti-tab.is-active { color: #006B3F; }
        .ti-tab.is-active i { background: #E6F0EA; border-radius: 10px; padding: 0 14px; }
        .ti-tab--gold { color: #B85600; }
        .ti-tab--gold i { color: #EB6E00; }
        .ti-tab--main { margin-top: -26px; color: #006B3F; }
        .ti-tab--main i {
            width: 56px; height: 56px; border-radius: 50%; padding: 0; justify-content: center;
            background: #006B3F; color: #ffffff; font-size: 22px; border: 4px solid #ffffff;
            box-shadow: 0 8px 18px rgb(0 107 63 / .35);
        }
        .ti-tab--main.is-active i { background: #006B3F; padding: 0; border-radius: 50%; }
        .ti-tab[aria-expanded="true"] { color: #EB6E00; }
    }
</style>
<nav class="ti-tabbar" aria-label="{{ __('Navigation mobile') }}">
    <a href="{{ route('home') }}" class="ti-tab {{ request()->routeIs('home') ? 'is-active' : '' }}">
        <i class="fas fa-house"></i><span>{{ __('Accueil') }}</span>
    </a>
    <a href="{{ route('tourist.cities') }}" class="ti-tab {{ request()->routeIs('tourist.*') ? 'is-active' : '' }}">
        <i class="fas fa-umbrella-beach"></i><span>{{ __('Tourisme') }}</span>
    </a>
    @if($tabUser)
    <a href="{{ $tabDashboard }}" class="ti-tab ti-tab--main">
        <i class="fas fa-user"></i><span>{{ __('Mon espace') }}</span>
    </a>
    <a href="{{ route('events.index') }}" class="ti-tab {{ request()->routeIs('events.*') ? 'is-active' : '' }}">
        <i class="fas fa-calendar-days"></i><span>{{ __('Événements') }}</span>
    </a>
    @else
    <a href="{{ route('login') }}" class="ti-tab ti-tab--main {{ request()->routeIs('login') ? 'is-active' : '' }}">
        <i class="fas fa-right-to-bracket"></i><span>{{ __('Connexion') }}</span>
    </a>
    <a href="{{ route('plans.public') }}" class="ti-tab ti-tab--gold">
        <i class="fas fa-star"></i><span>{{ __('S’abonner') }}</span>
    </a>
    @endif
    <button type="button" id="ti-tab-menu" class="ti-tab" aria-expanded="false" aria-controls="public-mobile-menu">
        <i class="fas fa-bars"></i><span>{{ __('Menu') }}</span>
    </button>
</nav>
@include('partials.ai-chat-widget')
<script>
    (function () {
        var tab = document.getElementById('ti-tab-menu');
        var menu = document.getElementById('public-mobile-menu');
        if (!tab || !menu) return;
        function sync() { tab.setAttribute('aria-expanded', menu.classList.contains('hidden') ? 'false' : 'true'); }
        tab.addEventListener('click', function () {
            menu.classList.toggle('hidden');
            sync();
        });
        var burger = document.getElementById('public-menu-toggle');
        if (burger) burger.addEventListener('click', function () { setTimeout(sync, 0); });
    })();
</script>

@include('partials.theme-light-bridge')
<script>
    (function () {
        // Menu mobile
        const toggle = document.getElementById('public-menu-toggle');
        const menu   = document.getElementById('public-mobile-menu');
        if (toggle && menu) toggle.addEventListener('click', () => menu.classList.toggle('hidden'));

        // Dropdown "Mon espace"
        const btn      = document.getElementById('nav-user-dropdown-btn');
        const dropdown = document.getElementById('nav-user-dropdown');
        const chevron  = document.getElementById('nav-dd-chevron');
        const wrap     = document.getElementById('nav-user-dropdown-wrap');
        if (btn && dropdown) {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const isOpen = !dropdown.classList.contains('hidden');
                dropdown.classList.toggle('hidden', isOpen);
                chevron?.classList.toggle('rotate-180', !isOpen);
            });
            document.addEventListener('click', (e) => { if (!wrap?.contains(e.target)) { dropdown.classList.add('hidden'); chevron?.classList.remove('rotate-180'); } });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { dropdown.classList.add('hidden'); chevron?.classList.remove('rotate-180'); } });
        }

        // Header scroll effect
        const header = document.getElementById('main-header');
        function syncHeaderScroll() {
            if (!header) return;
            if (window.scrollY > 40) header.classList.add('header-scrolled');
            else header.classList.remove('header-scrolled');
        }
        window.addEventListener('scroll', syncHeaderScroll, { passive: true });
        syncHeaderScroll();

        // Contact modal
        window.openContactModal = function (topic) {
            const el = document.getElementById('contact-modal');
            if (!el) return;
            // Motif présélectionné (ex. « Demande de devis ») : remplit l'objet de l'e-mail envoyé à l'équipe.
            if (typeof topic === 'string') el.querySelector('[data-ct-topics] [data-topic="' + topic + '"]')?.click();
            el.classList.remove('hidden');
            el.classList.add('flex', 'items-center', 'justify-center');
            document.body.style.overflow = 'hidden';
            setTimeout(() => document.getElementById('contact-name')?.focus(), 60);
        };
        window.closeContactModal = function () {
            const el = document.getElementById('contact-modal');
            if (!el) return;
            el.classList.add('hidden');
            el.classList.remove('flex', 'items-center', 'justify-center');
            document.body.style.overflow = '';
        };
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') window.closeContactModal(); });
        if (document.getElementById('contact-modal-autoopen')) window.openContactModal();
    })();
</script>

@include('partials.homepage-bubbles')

{{-- Charte d'interface commune des pages publiques (après les styles propres à chaque page). --}}
@include('partials.ui-kit')
