@php
    $c = $siteBrand['contact'] ?? [];
    $s = $siteBrand['social'] ?? [];
    // Les 5 réseaux de la maquette sont toujours affichés : lien si l'adresse est renseignée
    // dans les réglages du site, simple pastille sinon (TikTok n'a pas encore de réglage).
    $socialRows = [
        ['url' => $s['facebook_url'] ?? null, 'icon' => 'fa-facebook-f', 'label' => __('Facebook'), 'key' => 'fb'],
        ['url' => $s['instagram_url'] ?? null, 'icon' => 'fa-instagram', 'label' => __('Instagram'), 'key' => 'ig'],
        ['url' => $s['youtube_url'] ?? null, 'icon' => 'fa-youtube', 'label' => __('YouTube'), 'key' => 'yt'],
        ['url' => $s['tiktok_url'] ?? null, 'icon' => 'fa-tiktok', 'label' => __('TikTok'), 'key' => 'tt'],
        ['url' => $s['linkedin_url'] ?? null, 'icon' => 'fa-linkedin-in', 'label' => __('LinkedIn'), 'key' => 'in'],
    ];
    if (!empty($s['twitter_url'])) {
        $socialRows[] = ['url' => $s['twitter_url'], 'icon' => 'fa-x-twitter', 'label' => __('Twitter / X'), 'key' => 'x'];
    }
    $waHref = \App\Models\SiteSetting::whatsappHref($s['whatsapp_phone'] ?? null);
    $mapHref = (!empty($c['latitude']) && !empty($c['longitude']))
        ? 'https://www.google.com/maps?q='.urlencode($c['latitude'].','.$c['longitude'])
        : null;
    $infoPages = $informationPages ?? (\Illuminate\Support\Facades\Schema::hasTable('information_pages')
        ? \App\Models\InformationPage::query()->orderBy('sort_order')->orderBy('id')->get()
        : collect());
    $homeProviderCategories = $homeProviderCategories ?? (\Illuminate\Support\Facades\Schema::hasTable('provider_categories')
        ? \App\Models\ProviderCategory::query()->where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->limit(6)->get()
        : collect());
    $infoLegal = $infoPages->firstWhere('slug', 'legal-notice');
    $infoGuide = $infoPages->firstWhere('slug', 'user-guide');
    $footerBlurb = !empty($siteBrand['site_description'])
        ? \Illuminate\Support\Str::limit(strip_tags($siteBrand['site_description']), 220)
        : __('Le magazine de référence pour explorer la culture, l\'art de vivre et le tourisme en Côte d\'Ivoire.');
    $hasContact = !empty($c['phone_1']) || !empty($c['phone_2']) || !empty($c['email_primary']) || !empty($c['email_secondary']) || !empty($c['contact_form_email']) || !empty($c['address']) || !empty($c['opening_hours']);
@endphp

{{--
    Pied de page commun (maquette « Ne manquez rien de l'Ivoire ») :
    fond vert profond, photos décoratives sur les côtés (images/footer/), encart d'inscription
    (bandeau vert + panneau blanc à bord courbe tricolore), carte de liens, ligne de copyright.
    Liens, réseaux et coordonnées viennent des réglages du site et de la base.
--}}
<style>
    html .footer-ultra { position: relative; overflow: hidden; background: #023B1A; color: #fff; font-family: 'Montserrat', sans-serif; }
    html .footer-ultra .ftx-side { position: absolute; top: 0; bottom: 0; z-index: 0; height: 100%; width: auto; max-width: none; object-fit: cover; pointer-events: none; user-select: none; }
    html .footer-ultra .ftx-side--l { left: 0; object-position: right center; }
    html .footer-ultra .ftx-side--r { right: 0; object-position: left center; }
    /* Collage « Cultures » à gauche : photos réelles des peuples (page /cultures), recadrées sur le sujet. */
    html .footer-ultra .ftx-collage { position: absolute; left: 0; top: 0; bottom: 0; z-index: 0; width: max(190px, calc((100% - 1280px) / 2 + 40px)); background: #023B1A url('/images/footer/kente.jpg') left top / 120px auto repeat; pointer-events: none; user-select: none; }
    html .footer-ultra .ftx-collage::after { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, rgba(2,59,26,.55), rgba(2,59,26,.82) 85%, #023B1A); }
    html .footer-ultra .ftx-ph { position: absolute; z-index: 1; width: 80%; max-width: 290px; aspect-ratio: 4 / 5; padding: 7px; background: #fff; border-radius: 6px; box-shadow: 0 18px 30px -14px rgba(0,0,0,.65); }
    html .footer-ultra .ftx-ph img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: 2% 50%; border-radius: 2px; }
    html .footer-ultra .ftx-ph:nth-child(1) { top: 2%; left: 5%; transform: rotate(-6deg); }
    html .footer-ultra .ftx-ph:nth-child(2) { top: 25%; left: 12%; transform: rotate(5deg); }
    html .footer-ultra .ftx-ph:nth-child(3) { top: 48%; left: 4%; transform: rotate(-4deg); }
    html .footer-ultra .ftx-ph:nth-child(4) { top: 71%; left: 13%; transform: rotate(6deg); }
    html .footer-ultra .ftx-ph:nth-child(n+5) { display: none; }
    html .footer-ultra .footer-ultra-inner { position: relative; z-index: 1; box-sizing: border-box; max-width: 1280px; margin: 0 auto; padding: 44px 32px 26px; }

    /* ── Encart d'inscription ── */
    html .footer-ultra .nlx { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) 200px minmax(0, 40%); min-height: 210px; margin-bottom: 52px; border: 2px solid rgba(255,255,255,.82); border-radius: 34px; background: #023B1A; color: #fff; }
    html .footer-ultra .nlx-pitch { position: relative; padding: 16px 0 40px 42px; min-width: 0; }
    html .footer-ultra .nlx-kick { display: inline-flex; align-items: center; gap: 8px; height: 34px; padding: 0 16px 0 4px; border-radius: 999px; background: #EB6E00; color: #fff !important; font-size: 16px; font-weight: 800; letter-spacing: .01em; text-transform: uppercase; }
    html .footer-ultra .nlx-kick .ico { width: 27px; height: 27px; border-radius: 999px; background: rgba(0,0,0,.16); color: #fff; font-size: 15px; }
    html .footer-ultra .nlx-title { margin: 8px 0 0; font-size: clamp(24px, 1.1vw + 11px, 31px); font-weight: 800; line-height: 1.15; letter-spacing: -.01em; white-space: nowrap; color: #fff !important; }
    html .footer-ultra .nlx-title em { font-style: normal; color: #EB6E00 !important; }
    html .footer-ultra .nlx-lead { margin: 10px 0 0; max-width: 30ch; font-size: 16px; line-height: 1.4; color: #fff !important; }
    html .footer-ultra .nlx-perks { position: absolute; left: 30px; bottom: -24px; display: flex; gap: 8px; margin: 0; padding: 0; list-style: none; }
    html .footer-ultra .nlx-perks li { display: inline-flex; align-items: center; gap: 8px; height: 46px; padding: 0 18px; border: 2px solid #1E9C55; border-radius: 999px; background: #023B1A; color: #fff !important; font-size: 16px; font-weight: 700; }
    html .footer-ultra .nlx-perks li .ico { font-size: 17px; color: #fff; }
    html .footer-ultra .nlx-art { position: relative; }
    html .footer-ultra .nlx-eleph { position: absolute; left: -12px; top: 18px; width: 152px; height: auto; }
    html .footer-ultra .nlx-swoosh { position: absolute; top: 12px; right: -1px; bottom: -2px; width: 110px; height: calc(100% - 10px); }
    html .footer-ultra .nlx-form-col { display: flex; flex-direction: column; justify-content: center; margin: 12px 6px -2px 0; padding: 18px 26px 26px 10px; border-radius: 0 28px 30px 0; background: #fff; }
    html .footer-ultra .nlx-label { display: flex; align-items: center; gap: 8px; margin: 0 0 10px; font-size: 16px; font-weight: 700; color: #111111 !important; }
    html .footer-ultra .nlx-label .ico { color: #EB6E00; font-size: 17px; }
    html .footer-ultra .nlx-row { display: flex; gap: 8px; padding: 4px; border: 2px solid #C9D2CC; border-radius: 999px; background: #fff; transition: border-color .15s ease, box-shadow .15s ease; }
    html .footer-ultra .nlx-row:focus-within { border-color: #EB6E00; box-shadow: 0 0 0 4px rgba(235,110,0,.14); }
    html .footer-ultra .nlx-row input { flex: 1; min-width: 0; height: 44px; padding: 0 16px; border: 0 !important; background: transparent !important; color: #111111 !important; font: inherit; font-size: 16px; outline: none; box-shadow: none !important; }
    html .footer-ultra .nlx-row input::placeholder { color: #7B8A82; }
    html .footer-ultra .nlx-send { flex: none; display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 22px; border: 0; border-radius: 999px; background: #EB6E00 !important; color: #fff !important; font-size: 16px; font-weight: 800; cursor: pointer; }
    html .footer-ultra .nlx-send:hover { background: #B85600 !important; }
    html .footer-ultra .nlx-send .ico { font-size: 16px; color: #fff !important; }
    html .footer-ultra .nlx-send:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    html .footer-ultra .nlx-note { display: flex; align-items: center; gap: 8px; margin: 12px 0 0; font-size: 13.5px; color: #333333 !important; }
    html .footer-ultra .nlx-note .ico { font-size: 17px; color: #1E9C55; }
    html .footer-ultra .nlx-msg { margin: 0 0 10px; padding: 9px 14px; border-radius: 14px; font-size: 13.5px; font-weight: 600; }
    html .footer-ultra .nlx-msg.is-ok { background: #E6F0EA; color: #006B3F !important; border: 1px solid #C3DACD; }
    html .footer-ultra .nlx-msg.is-info { background: #E6F0EA; color: #B85600 !important; border: 1px solid #C3DACD; }
    html .footer-ultra .nlx-msg.is-err { background: #fdf0ee; color: #b42318 !important; border: 1px solid #f4cfc9; }
    html .footer-ultra .nlx-err { margin: 8px 0 0 14px; font-size: 12.5px; font-weight: 600; color: #b42318 !important; }

    /* ── Carte de liens ── */
    html .footer-ultra .fx { border: 2px solid rgba(255,255,255,.55); border-radius: 34px; background: #023B1A; color: #fff; }
    html .footer-ultra .fx-grid { display: grid; grid-template-columns: minmax(0, 1.25fr) repeat(3, minmax(0, 1fr)); padding: 22px 34px 0 58px; }
    html .footer-ultra .fx-brand { grid-row: span 2; padding: 0 38px 22px 0; border-right: 1px solid rgba(255,255,255,.2); margin-bottom: 0; }
    html .footer-ultra .fx-logo { display: inline-block; padding: 10px 18px; border-radius: 14px; background: #fff; }
    html .footer-ultra .fx-logo img { display: block; width: 205px; height: auto; }
    html .footer-ultra .fx-blurb { margin: 18px 0 0; max-width: 31ch; font-size: 16px; line-height: 1.4; color: #fff !important; }
    html .footer-ultra .fx-actions { display: grid; gap: 10px; max-width: 242px; margin-top: 18px; }
    html .footer-ultra .fx-cta, html .footer-ultra .fx-ghost { display: inline-flex; align-items: center; justify-content: center; gap: 10px; height: 44px; padding: 0 18px; border-radius: 999px; font-size: 16px; font-weight: 800; transition: background-color .15s ease, border-color .15s ease, color .15s ease; }
    html .footer-ultra .fx-cta { background: #EB6E00; color: #fff !important; }
    html .footer-ultra .fx-cta:hover { background: #B85600; }
    html .footer-ultra .fx-cta .ico { transition: transform .15s ease; }
    html .footer-ultra .fx-cta:hover .ico { transform: translateX(3px); }
    html .footer-ultra .fx-ghost { border: 2px solid #fff; color: #fff !important; }
    html .footer-ultra .fx-ghost:hover { background: rgba(255,255,255,.1); }
    html .footer-ultra .fx-colwrap { padding: 4px 0 22px 40px; border-right: 1px solid rgba(255,255,255,.2); margin-bottom: 0; }
    html .footer-ultra .fx-grid > .fx-colwrap:nth-child(4) { border-right: 0; }
    html .footer-ultra .fx-col summary { list-style: none; display: flex; align-items: center; gap: 12px; margin-bottom: 12px; font-size: 19px; font-weight: 800; letter-spacing: .01em; text-transform: uppercase; color: #fff !important; cursor: default; }
    html .footer-ultra .fx-col summary::-webkit-details-marker { display: none; }
    html .footer-ultra .fx-h__ic { width: 32px; height: 32px; flex: none; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; background: #EB6E00; color: #fff; font-size: 19px; }
    html .footer-ultra .fx-h__chev { display: none; margin-left: auto; font-size: 13px; transition: transform .2s ease; }
    html .footer-ultra .fx-list { margin: 0; padding: 0 0 0 4px; list-style: none; }
    html .footer-ultra .fx-link { display: inline-block; padding: 3px 0; font-size: 16px; line-height: 1.3; color: #fff !important; transition: color .15s ease; }
    html .footer-ultra .fx-link:hover, html .footer-ultra .fx-link:focus-visible { color: #F6A04D !important; text-decoration: underline; text-underline-offset: 3px; }
    html .footer-ultra .fx-contact { margin-top: 14px; padding-top: 14px; border-top: 1px solid rgba(255,255,255,.16); display: grid; gap: 8px; }
    html .footer-ultra .fx-contact a, html .footer-ultra .fx-contact p { display: flex; align-items: flex-start; gap: 10px; margin: 0; font-size: 14px; line-height: 1.45; color: #fff !important; word-break: break-word; }
    html .footer-ultra .fx-contact a:hover { text-decoration: underline; text-underline-offset: 3px; }
    html .footer-ultra .fx-contact i { width: 18px; flex: none; margin-top: 2px; text-align: center; color: #F6A04D; }
    html .footer-ultra .fx-follow { grid-column: 2 / -1; display: flex; align-items: center; gap: 26px; min-height: 76px; margin-left: -1px; padding: 10px 0 10px 40px; border-top: 1px solid rgba(255,255,255,.16); }
    html .footer-ultra .fx-follow__label { margin: 0; padding-right: 26px; border-right: 1px solid rgba(255,255,255,.3); font-size: 16px; font-weight: 800; color: #fff !important; }
    html .footer-ultra .fx-social { display: flex; flex-wrap: wrap; gap: 8px; }
    html .footer-ultra .fx-social > * { width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; background: #fff; font-size: 15px; transition: transform .15s ease; }
    html .footer-ultra .fx-social a:hover { transform: translateY(-2px); }
    html .footer-ultra .fx-social > [data-k] { box-shadow: 0 2px 6px rgba(0,0,0,.28); }
    html .footer-ultra .fx-social [data-k="fb"] { background: #fff; color: #1877F2 !important; font-size: 17px; }
    html .footer-ultra .fx-social [data-k="ig"] { background: #3B4A55; color: #fff !important; }
    html .footer-ultra .fx-social [data-k="yt"] { background: #E52D27; color: #fff !important; }
    html .footer-ultra .fx-social [data-k="x"] { background: #111111; color: #fff !important; }
    html .footer-ultra .fx-social [data-k="tt"] { background: #C8611B; color: #fff !important; }
    html .footer-ultra .fx-social [data-k="in"] { background: #4E8A6A; color: #fff !important; }
    html .footer-ultra .fx-social [data-k="wa"] { background: #25D366; color: #fff !important; }
    html .footer-ultra .fx-kente { flex: 1; min-width: 120px; max-width: 392px; height: 40px; margin-left: auto; background: url('{{ asset('images/footer/kente.jpg') }}') right center / auto 100% no-repeat; -webkit-mask-image: linear-gradient(90deg, transparent, #000 30%); mask-image: linear-gradient(90deg, transparent, #000 30%); }

    /* ── Ligne du bas ── */
    html .footer-ultra .fx-bottom { display: flex; flex-wrap: wrap; align-items: center; gap: 12px 24px; padding: 14px 4px 0; font-size: 16px; color: #fff !important; }
    html .footer-ultra .fx-bottom p { margin: 0; color: #fff !important; }
    html .footer-ultra .fx-bottom nav { display: flex; align-items: center; margin-left: auto; }
    html .footer-ultra .fx-bottom nav a { color: #fff !important; }
    html .footer-ultra .fx-bottom nav a + a { margin-left: 16px; padding-left: 16px; border-left: 1px solid rgba(255,255,255,.4); }
    html .footer-ultra .fx-bottom nav a:hover { text-decoration: underline; text-underline-offset: 3px; }
    html .footer-ultra .fx-top { width: 46px; height: 46px; flex: none; display: inline-flex; align-items: center; justify-content: center; margin-left: 40px; border: 0; border-radius: 999px; background: #fff; color: #006B3F; font-size: 16px; cursor: pointer; transition: background-color .15s ease, color .15s ease; }
    html .footer-ultra .fx-top:hover { background: #EB6E00; color: #fff; }
    html .footer-ultra a:focus-visible, html .footer-ultra button:focus-visible, html .footer-ultra summary:focus-visible { outline: 3px solid #F6A04D; outline-offset: 3px; border-radius: 8px; }

    @media (max-width: 1279px) {
        html .footer-ultra .ftx-side, html .footer-ultra .ftx-collage { opacity: .35; }
        html .footer-ultra .nlx { grid-template-columns: minmax(0, 1fr) 150px minmax(0, 40%); }
        html .footer-ultra .nlx-title { white-space: normal; }
        html .footer-ultra .nlx-eleph { width: 112px; top: 34px; left: -14px; }
        html .footer-ultra .nlx-swoosh { width: 80px; }
        html .footer-ultra .fx-grid { padding-left: 34px; }
        html .footer-ultra .fx-brand { padding-right: 26px; }
        html .footer-ultra .fx-colwrap, html .footer-ultra .fx-follow { padding-left: 26px; }
    }
    @media (max-width: 1023px) {
        html .footer-ultra .ftx-side, html .footer-ultra .ftx-collage { display: none; }
        html .footer-ultra .footer-ultra-inner { padding: 32px 24px 24px; }
        html .footer-ultra .nlx { grid-template-columns: minmax(0, 1fr); margin-bottom: 28px; border-radius: 28px; }
        html .footer-ultra .nlx-pitch { padding: 18px 24px 22px; }
        html .footer-ultra .nlx-lead { max-width: none; }
        html .footer-ultra .nlx-title { white-space: normal; }
        html .footer-ultra .nlx-perks { position: static; flex-wrap: wrap; margin-top: 16px; }
        html .footer-ultra .nlx-art { display: none; }
        html .footer-ultra .nlx-form-col { margin: 0 6px 6px; padding: 20px 20px 22px; border-radius: 22px; }
        html .footer-ultra .fx-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); padding: 26px 26px 0; }
        html .footer-ultra .fx-brand { grid-column: 1 / -1; grid-row: auto; padding: 0 0 24px; border-right: 0; border-bottom: 1px solid rgba(255,255,255,.16); margin-bottom: 22px; }
        html .footer-ultra .fx-colwrap { padding-left: 0; padding-right: 16px; border-right: 0; }
        html .footer-ultra .fx-follow { grid-column: 1 / -1; padding-left: 0; }
    }
    @media (max-width: 767px) {
        html .footer-ultra .footer-ultra-inner { padding: 24px 16px 20px; }
        html .footer-ultra .nlx-perks li { height: 38px; padding: 0 13px; font-size: 14px; }
        html .footer-ultra .nlx-row { flex-direction: column; border-radius: 20px; }
        html .footer-ultra .nlx-send { justify-content: center; }
        html .footer-ultra .fx { border-radius: 26px; }
        html .footer-ultra .fx-grid { grid-template-columns: minmax(0, 1fr); padding: 22px 18px 0; }
        html .footer-ultra .fx-brand { margin-bottom: 0; }
        html .footer-ultra .fx-actions { max-width: none; }
        html .footer-ultra .fx-colwrap { padding: 0; border-bottom: 1px solid rgba(255,255,255,.16); }
        html .footer-ultra .fx-col summary { margin: 0; min-height: 56px; font-size: 16px; cursor: pointer; }
        html .footer-ultra .fx-h__chev { display: inline-block; }
        html .footer-ultra .fx-col[open] .fx-h__chev { transform: rotate(180deg); }
        html .footer-ultra .fx-col[open] .fx-list { padding-bottom: 12px; }
        html .footer-ultra .fx-contact { margin: 0 0 16px; }
        html .footer-ultra .fx-follow { flex-wrap: wrap; gap: 14px; border-top: 0; }
        html .footer-ultra .fx-kente { display: none; }
        html .footer-ultra .fx-follow { padding: 16px 0 6px; }
        html .footer-ultra .fx-follow__label { width: 100%; padding-right: 0; border-right: 0; }
        html .footer-ultra .fx-grid { padding-bottom: 14px; }
        html .footer-ultra .fx-bottom { font-size: 14px; }
        html .footer-ultra .fx-bottom nav { margin-left: 0; }
        html .footer-ultra .fx-top { margin-left: auto; }
    }
    @media (prefers-reduced-motion: reduce) { html .footer-ultra * { transition: none !important; } }

    /* Bande décorative au-dessus du pied de page (toutes les pages publiques). */
    .ftx-band { position: relative; z-index: 1; margin: 28px 0 -5px; line-height: 0; pointer-events: none; user-select: none; }
    .ftx-band img { display: block; width: 100%; height: auto; min-height: 44px; object-fit: cover; object-position: right bottom; }
</style>

{{-- Bande décorative de bas de page (chevrons tricolores + silhouette d'Abidjan), au-dessus du pied de page. --}}
<div class="ftx-band" aria-hidden="true">
    {{-- Vectoriel : net à toutes les tailles et sur les écrans haute définition. --}}
    <img src="{{ asset('images/footer/bande-ivoire.svg') }}?v={{ @filemtime(public_path('images/footer/bande-ivoire.svg')) }}" alt="" width="2030" height="140" loading="lazy" decoding="async">
</div>

<footer class="footer-ultra">
    @php
        // Photos des peuples de la page Cultures : deux masques (Sénoufo, Gouro) entre la danse et la pêche.
        $ftxSlugs = ['abron-brong', 'senoufo', 'gouro', 'godie'];
        $ftxCulture = rescue(fn () => \App\Models\CulturalPeople::whereIn('slug', $ftxSlugs)->where('is_active', true)
            ->whereNotNull('thumbnail')->where('thumbnail', '!=', '')->get(['slug', 'name', 'thumbnail'])
            ->sortBy(fn ($p) => array_search($p->slug, $ftxSlugs))->values(), collect(), false);
    @endphp
    @if($ftxCulture->count() >= 3)
        <div class="ftx-collage" aria-hidden="true">
            @foreach($ftxCulture as $ftxP)
                <span class="ftx-ph"><img src="{{ $ftxP->thumbnail }}" alt="" loading="lazy" decoding="async"></span>
            @endforeach
        </div>
    @else
        <img class="ftx-side ftx-side--l" src="{{ asset('images/footer/deco-gauche.jpg') }}" alt="" width="452" height="724" loading="lazy" decoding="async">
    @endif
    <img class="ftx-side ftx-side--r" src="{{ asset('images/footer/deco-droite.jpg') }}" alt="" width="480" height="724" loading="lazy" decoding="async">

    <div class="footer-ultra-inner">
        <div id="newsletter-footer" class="scroll-mt-28">
            <div class="nlx">
                <div class="nlx-pitch">
                    <span class="nlx-kick"><x-icon name="letter" />{{ __('Inscription') }}</span>
                    <h2 class="nlx-title">{{ __('Ne manquez rien') }} <em>{{ __('de l\'Ivoire') }}</em></h2>
                    <p class="nlx-lead">{{ __('Articles, adresses et événements sélectionnés pour vous, directement dans votre boîte mail.') }}</p>
                    <ul class="nlx-perks">
                        <li><x-icon name="check-circle" />{{ __('Articles') }}</li>
                        <li><x-icon name="check-circle" />{{ __('Adresses') }}</li>
                        <li><x-icon name="check-circle" />{{ __('Événements') }}</li>
                    </ul>
                </div>
                <div class="nlx-art" aria-hidden="true">
                    <img class="nlx-eleph" src="{{ asset('images/footer/elephant.jpg') }}" alt="" width="152" height="174" loading="lazy" decoding="async">
                    <svg class="nlx-swoosh" viewBox="0 0 200 210" preserveAspectRatio="none" focusable="false">
                        <path d="M200 0H158C150 88 118 166 46 210H200Z" fill="#fff"/>
                        <path d="M158 0C150 88 118 166 46 210H30C104 164 140 88 152 0Z" fill="#118A47"/>
                        <path d="M152 0C140 88 104 164 30 210H22C96 164 134 88 148 0Z" fill="#fff"/>
                        <path d="M148 0C134 88 96 164 22 210H0C84 162 128 88 144 0Z" fill="#EB6E00"/>
                    </svg>
                </div>
                <div class="nlx-form-col">
                    @if (session('newsletter_success'))
                        <div class="nlx-msg is-ok" role="status">{{ session('newsletter_success') }}</div>
                    @endif
                    @if (session('newsletter_info'))
                        <div class="nlx-msg is-info" role="status">{{ session('newsletter_info') }}</div>
                    @endif
                    @if (session('newsletter_error'))
                        <div class="nlx-msg is-err" role="alert">{{ session('newsletter_error') }}</div>
                    @endif
                    <form method="post" action="{{ route('newsletter.subscribe') }}">
                        @csrf
                        <label for="newsletter-email" class="nlx-label"><x-icon name="letter" />{{ __('Adresse e-mail') }}</label>
                        <div class="nlx-row">
                            <input type="email" name="newsletter_email" id="newsletter-email" required maxlength="255" value="{{ old('newsletter_email') }}" placeholder="{{ __('votre@email.com') }}" autocomplete="email" @error('newsletter_email') aria-invalid="true" aria-describedby="newsletter-email-error" @enderror>
                            <button type="submit" class="nlx-send"><x-icon name="plane" />{{ __('S\'abonner') }}</button>
                        </div>
                    </form>
                    @error('newsletter_email')
                        <p id="newsletter-email-error" class="nlx-err">{{ $message }}</p>
                    @enderror
                    <p class="nlx-note"><x-icon name="check-circle" />{{ __('Pas de spam — désinscription en un clic à tout moment.') }}</p>
                </div>
            </div>
        </div>

        <div class="fx">
            <div class="fx-grid">
                <div class="fx-brand">
                    <a href="{{ route('home') }}" class="fx-logo" aria-label="{{ $siteBrand['site_name'] }}">
                        <img src="{{ $siteBrand['logo_horizontal_url'] ?? $siteBrand['logo_url'] }}" alt="{{ $siteBrand['site_name'] }}" width="1200" height="449">
                    </a>
                    <p class="fx-blurb">{{ $footerBlurb }}</p>
                    <div class="fx-actions">
                        <a href="{{ route('register') }}" class="fx-cta">{{ __('Devenir prestataire') }} <x-icon name="arrow-right" /></a>
                        <a href="{{ route('login') }}" class="fx-ghost"><x-icon name="user-rounded" /> {{ __('Espace membres') }}</a>
                    </div>
                </div>

                <div class="fx-colwrap">
                    <details class="fx-col" open data-fx-col>
                        <summary><span class="fx-h__ic"><x-icon name="book" /></span>{{ __('Magazine') }}<i class="fas fa-chevron-down fx-h__chev" aria-hidden="true"></i></summary>
                        <ul class="fx-list">
                            <li><a href="{{ route('articles.index') }}" class="fx-link">{{ __('Tous les articles') }}</a></li>
                            <li><a href="{{ route('discoveries.index') }}" class="fx-link">{{ __('Découvertes') }}</a></li>
                            <li><a href="{{ route('events.index') }}" class="fx-link">{{ __('Événements') }}</a></li>
                            <li><a href="{{ route('bundles.index') }}" class="fx-link">{{ __('Offres groupées') }}</a></li>
                            @if(config('ai.enabled', true))
                                <li><a href="{{ route('trip.create') }}" class="fx-link">{{ __('Planifier mon séjour') }}</a></li>
                                <li><a href="{{ route('ai.for-you') }}" class="fx-link">{{ __('Pour vous') }}</a></li>
                            @endif
                        </ul>
                    </details>
                </div>

                <div class="fx-colwrap">
                    <details class="fx-col" open data-fx-col>
                        <summary><span class="fx-h__ic"><x-icon name="widget" /></span>{{ __('Annuaire') }}<i class="fas fa-chevron-down fx-h__chev" aria-hidden="true"></i></summary>
                        <ul class="fx-list">
                            <li><a href="{{ route('providers.index') }}" class="fx-link">{{ __('Tous les prestataires') }}</a></li>
                            <li><a href="{{ route('accommodations.index') }}" class="fx-link">{{ __('Résidences & Hôtels') }}</a></li>
                            <li><a href="{{ route('art.index') }}" class="fx-link">{{ __('Art & Créations') }}</a></li>
                            @foreach($homeProviderCategories->take(3) as $pc)
                                <li><a href="{{ route('providers.index', ['categorie' => $pc->slug]) }}" class="fx-link">{{ $pc->localized('name') }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                </div>

                <div class="fx-colwrap">
                    <details class="fx-col" open data-fx-col>
                        <summary><span class="fx-h__ic"><x-icon name="info-circle" /></span>{{ __('Contact') }}<i class="fas fa-chevron-down fx-h__chev" aria-hidden="true"></i></summary>
                        <ul class="fx-list">
                            @foreach($infoPages as $infoPage)
                                <li><a href="{{ route('information.show', $infoPage) }}" class="fx-link">{{ $infoPage->localized('title') }}</a></li>
                            @endforeach
                        </ul>
                    </details>
                    {{-- Coordonnées (réglages du site) : affichées seulement si elles sont renseignées. --}}
                    @if($hasContact)
                        <div class="fx-contact">
                            @if(!empty($c['phone_1']))<a href="tel:{{ preg_replace('/\s+/', '', $c['phone_1']) }}"><i class="fas fa-phone" aria-hidden="true"></i>{{ $c['phone_1'] }}</a>@endif
                            @if(!empty($c['phone_2']))<a href="tel:{{ preg_replace('/\s+/', '', $c['phone_2']) }}"><i class="fas fa-phone" aria-hidden="true"></i>{{ $c['phone_2'] }}</a>@endif
                            @if(!empty($c['email_primary']))<a href="mailto:{{ $c['email_primary'] }}"><i class="fas fa-envelope" aria-hidden="true"></i>{{ $c['email_primary'] }}</a>@endif
                            @if(!empty($c['email_secondary']))<a href="mailto:{{ $c['email_secondary'] }}"><i class="fas fa-envelope" aria-hidden="true"></i>{{ $c['email_secondary'] }}</a>@endif
                            @if(!empty($c['contact_form_email']))<a href="mailto:{{ $c['contact_form_email'] }}"><i class="fas fa-paper-plane" aria-hidden="true"></i>{{ $c['contact_form_email'] }}</a>@endif
                            @if(!empty($c['address']))
                                @if($mapHref)<a href="{{ $mapHref }}" target="_blank" rel="noopener noreferrer"><i class="fas fa-location-dot" aria-hidden="true"></i>{{ $c['address'] }}</a>@else<p><i class="fas fa-location-dot" aria-hidden="true"></i>{{ $c['address'] }}</p>@endif
                            @endif
                            @if(!empty($c['opening_hours']))<p class="whitespace-pre-line"><i class="fas fa-clock" aria-hidden="true"></i>{{ $c['opening_hours'] }}</p>@endif
                        </div>
                    @endif
                </div>

                <div class="fx-follow">
                    <p class="fx-follow__label">{{ __('Suivez-nous') }}</p>
                    <div class="fx-social">
                        @foreach($socialRows as $row)
                            @if(!empty($row['url']))
                                <a href="{{ $row['url'] }}" data-k="{{ $row['key'] }}" target="_blank" rel="noopener noreferrer" title="{{ $row['label'] }}" aria-label="{{ $row['label'] }}"><i class="fab {{ $row['icon'] }}" aria-hidden="true"></i></a>
                            @else
                                <span data-k="{{ $row['key'] }}" title="{{ $row['label'] }}" role="img" aria-label="{{ $row['label'] }}"><i class="fab {{ $row['icon'] }}" aria-hidden="true"></i></span>
                            @endif
                        @endforeach
                        @if($waHref)
                            <a href="{{ $waHref }}" data-k="wa" target="_blank" rel="noopener noreferrer" title="{{ __('WhatsApp') }}" aria-label="{{ __('WhatsApp') }}"><i class="fab fa-whatsapp" aria-hidden="true"></i></a>
                        @endif
                    </div>
                    <span class="fx-kente" aria-hidden="true"></span>
                </div>
            </div>
        </div>

        <div class="fx-bottom">
            <p>&copy; {{ date('Y') }} {{ $siteBrand['site_name'] }} — {{ __('Tous droits réservés') }}</p>
            <nav aria-label="{{ __('Informations légales') }}">
                @if($infoLegal)<a href="{{ route('information.show', $infoLegal) }}">{{ __('Mentions légales') }}</a>@endif
                @if($infoGuide)<a href="{{ route('information.show', $infoGuide) }}">{{ __('CGU') }}</a>@endif
            </nav>
            <button type="button" class="fx-top" onclick="window.scrollTo({ top: 0, behavior: 'smooth' })" aria-label="{{ __('Haut de page') }}" title="{{ __('Haut de page') }}"><i class="fas fa-arrow-up" aria-hidden="true"></i></button>
        </div>
    </div>
    <script>
        // Mobile : colonnes de liens repliées par défaut ; ordinateur : toujours ouvertes.
        (function () {
            var mq = window.matchMedia('(max-width: 767px)');
            function sync() { document.querySelectorAll('[data-fx-col]').forEach(function (d) { d.open = !mq.matches; }); }
            sync(); mq.addEventListener ? mq.addEventListener('change', sync) : mq.addListener(sync);
            document.querySelectorAll('[data-fx-col] > summary').forEach(function (s) {
                s.addEventListener('click', function (e) { if (!mq.matches) e.preventDefault(); });
            });
        })();
    </script>
</footer>
