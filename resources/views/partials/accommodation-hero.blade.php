@php
    /*
     * Haut de fiche hébergement (maquette « Pullman Abidjan ») partagé par la fiche
     * (accommodations.show) et la page des chambres (accommodations.rooms).
     * Paramètres : $accommodation ; facultatifs : $hx2Mode ('show' | 'rooms'), $hx2GalleryCount,
     * $hx2HasReviews, $freeDays, $hx2Fallback (photo de secours).
     */
    $hx2Mode = $hx2Mode ?? 'show';
    $hx2ShowUrl = route('accommodations.show', $accommodation->slug);
    $hx2Base = $hx2Mode === 'rooms' ? $hx2ShowUrl : '';
    $hxPrices = collect($accommodation->room_types ?? [])->pluck('price_xof')->filter(fn ($p) => (int) $p > 0);
    $freeDays = $freeDays ?? (new \App\Models\Reservation(['accommodation_id' => $accommodation->id]))->setRelation('accommodation', $accommodation)->freeCancellationDays();
    $hx2HasReviews = $hx2HasReviews ?? false;
@endphp
    <style>
        /* ═══ Haut de fiche hébergement (maquette) ═══ */
        .hx2 { box-sizing: border-box; max-width: 1240px; margin: 0 auto; padding: 0 20px 28px; font-family: 'Montserrat', sans-serif; color: #111111; }
        .hx2 * { box-sizing: border-box; }
        /* Icônes nues dans ce bloc (la règle générale du site les met sinon dans une pastille). */
        html body .hx2 i[class*="fa-"] { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; }
        html body .hx2 .hx2-about__contact i { width: 20px !important; }
        .hx2-hero { position: relative; overflow: hidden; min-height: 430px; margin: 0 -20px; border-radius: 0 0 0 44px; background: #00552F; color: #fff; }
        .hx2-hero__photo { position: absolute; top: 0; right: 0; bottom: 0; width: 64%; background-size: cover; background-position: center; }
        .hx2-hero__photo::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, #00552F 0%, rgba(0,85,47,.82) 12%, rgba(0,85,47,.25) 32%, rgba(0,85,47,0) 48%); }
        .hx2-hero__kente { position: absolute; left: 0; top: 84px; width: 26px; height: 190px; }
        .hx2-hero__txt { position: relative; z-index: 1; max-width: 660px; padding: 18px 0 74px 64px; }
        .hx2-crumb { display: inline-flex; flex-wrap: wrap; align-items: center; gap: 10px; min-height: 38px; padding: 4px 18px; border: 1.5px solid rgba(255,255,255,.55); border-radius: 999px; font-size: 16px; color: #fff; }
        .hx2-crumb a { color: #fff !important; }
        .hx2-crumb a:hover { text-decoration: underline; text-underline-offset: 3px; }
        .hx2-crumb a i { margin-right: 10px; color: #EB6E00; font-size: 17px; }
        .hx2-crumb > i { font-size: 11px; opacity: .8; }
        .hx2-crumb strong { font-weight: 800; color: #fff; }
        .hx2-badges { display: flex; align-items: center; gap: 16px; margin-top: 24px; }
        .hx2-type { display: inline-flex; align-items: center; gap: 10px; height: 38px; padding: 0 18px; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 18px; font-weight: 800; text-transform: uppercase; }
        .hx2-stars { color: #EB6E00; font-size: 27px; letter-spacing: 2px; line-height: 1; }
        .hx2-title { margin: 8px 0 0; font-size: clamp(38px, 3.4vw + 10px, 62px); font-weight: 800; line-height: 1.05; letter-spacing: -.02em; color: #fff !important; }
        .hx2-title em { font-style: normal; color: #EB6E00 !important; }
        .hx2-lead { margin: 14px 0 0; max-width: 34ch; font-size: 18px; line-height: 1.4; color: #fff !important; }
        .hx2-meta { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 0; margin: 18px 0 0; font-size: 16px; color: #fff !important; }
        .hx2-meta span { display: inline-flex; align-items: center; gap: 10px; }
        .hx2-meta span + span { margin-left: 18px; padding-left: 18px; border-left: 1.5px solid rgba(255,255,255,.5); }
        .hx2-meta i { color: #EB6E00; font-size: 19px; }
        .hx2-boxes { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin-top: 18px; }
        .hx2-from { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: 8px; margin: 0; padding: 10px 20px 10px; border: 2px solid #fff; border-radius: 18px; color: #fff !important; }
        .hx2-from small { flex-basis: 100%; font-size: 14px; line-height: 1.1; }
        .hx2-from strong { font-size: 27px; font-weight: 800; line-height: 1.15; }
        .hx2-from span { font-size: 16px; font-weight: 600; }
        .hx2-cancel { display: flex; align-items: center; gap: 12px; margin: 0; padding: 9px 18px 9px 14px; border: 2px solid #1E9C55; border-radius: 16px; background: rgba(0,0,0,.12); color: #fff !important; font-size: 14px; line-height: 1.25; }
        .hx2-cancel i { font-size: 22px; color: #22B35E; }
        .hx2-cancel strong { display: block; font-size: 15px; font-weight: 700; }

        .hx2-tabs { position: relative; z-index: 2; display: flex; align-items: stretch; margin: -38px 4px 0; padding: 10px; border-radius: 22px; background: #fff; box-shadow: 0 14px 34px -14px rgba(0,40,20,.35); overflow-x: auto; scrollbar-width: none; }
        .hx2-tabs::-webkit-scrollbar { display: none; }
        .hx2-tabs a { flex: 1 0 auto; display: inline-flex; align-items: center; justify-content: center; gap: 12px; min-height: 50px; padding: 0 22px; border-radius: 12px; color: #111111 !important; font-size: 17px; font-weight: 600; white-space: nowrap; }
        .hx2-tabs a + a { position: relative; }
        .hx2-tabs a + a::before { content: ''; position: absolute; left: 0; top: 12px; bottom: 12px; width: 1.5px; background: #D9DED9; }
        .hx2-tabs a.is-active + a::before { display: none; }
        .hx2-tabs a i { color: #0B5B36; font-size: 22px; }
        .hx2-tabs a:hover { background: #F3F7F4; }
        .hx2-tabs a.is-active { background: #EB6E00; color: #fff !important; font-weight: 700; box-shadow: 0 6px 14px -6px rgba(235,110,0,.7); }
        .hx2-tabs a.is-active i { color: #fff; }

        .hx2-amen { position: relative; overflow: hidden; display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); margin: 24px 0 0; padding: 12px 0; list-style: none; border-radius: 18px; background: #00552F; }
        .hx2-amen li { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; min-height: 56px; padding: 0 12px; color: #fff; font-size: 16px; font-weight: 600; text-align: center; }
        .hx2-amen li + li:not(.hx2-amen__kente) { border-left: 1.5px solid rgba(255,255,255,.45); }
        .hx2-amen li i { font-size: 28px; }
        .hx2-amen .hx2-amen__kente { position: absolute; right: 0; top: 0; bottom: 0; width: 92px; min-height: 0; padding: 0; background: repeating-linear-gradient(135deg, #EB6E00 0 6px, transparent 6px 12px), repeating-linear-gradient(45deg, rgba(0,85,47,.9) 0 6px, transparent 6px 14px); clip-path: polygon(30% 0, 100% 0, 100% 100%, 70% 100%); }

        .hx2-rooms { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; margin-top: 20px; scroll-margin-top: 110px; }
        .hx2-room { scroll-margin-top: 120px; display: flex; flex-direction: column; padding: 6px; border-radius: 22px; background: #fff; box-shadow: 0 10px 30px -16px rgba(0,40,20,.35); border: 1px solid #ECEFEC; }
        .hx2-room__media { position: relative; height: 240px; overflow: hidden; border-radius: 18px; background: #E6F0EA; }
        .hx2-room__media img { width: 100%; height: 100%; object-fit: cover; cursor: zoom-in; }
        .hx2-room__empty { display: flex; height: 100%; align-items: center; justify-content: center; color: #557466; font-size: 40px; }
        .hx2-room__nav { position: absolute; top: 50%; width: 40px; height: 40px; margin-top: -20px; display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 999px; background: #fff; color: #111111; font-size: 15px; box-shadow: 0 4px 12px rgba(0,0,0,.25); cursor: pointer; }
        .hx2-room__nav.is-prev { left: 16px; } .hx2-room__nav.is-next { right: 16px; }
        .hx2-room__nav:hover { background: #EB6E00; color: #fff; }
        .hx2-room__count { position: absolute; left: 18px; bottom: 14px; display: inline-flex; align-items: center; gap: 8px; height: 32px; padding: 0 12px; border-radius: 999px; background: rgba(0,40,20,.72); color: #fff; font-size: 15px; font-weight: 700; }
        .hx2-room__body { display: flex; flex: 1; flex-direction: column; padding: 14px 18px 16px; }
        .hx2-room__name { margin: 0; font-size: 25px; font-weight: 800; line-height: 1.2; color: #111111 !important; }
        .hx2-room__specs { display: flex; flex-wrap: wrap; align-items: center; margin: 10px 0 0; padding: 0; list-style: none; font-size: 15px; color: #333333; }
        .hx2-room__specs li { display: inline-flex; align-items: center; gap: 10px; }
        .hx2-room__specs li + li { margin-left: 16px; padding-left: 16px; border-left: 1.5px solid #D9DED9; }
        .hx2-room__specs span { width: 26px; height: 26px; display: inline-flex; align-items: center; justify-content: center; border-radius: 7px; background: #FDEFE3; color: #EB6E00; font-size: 13px; }
        .hx2-room__amen { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 14px; margin: 14px 0 0; padding: 0; list-style: none; }
        .hx2-room__amen li { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 6px; min-height: 62px; padding: 8px 6px; border-radius: 10px; background: #F6F4EE; color: #111111; font-size: 13px; font-weight: 500; text-align: center; line-height: 1.2; }
        .hx2-room__amen li i { color: #0B5B36; font-size: 22px; }
        .hx2-room__badges { display: flex; flex-wrap: wrap; gap: 6px; margin: 12px 0 0; }
        .hx2-room__badges span { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; background: #FDEFE3; color: #B85600; font-size: 12.5px; font-weight: 700; }
        .hx2-room__text { margin: 10px 0 0; font-size: 14.5px; line-height: 1.5; color: #333333; }
        .hx2-room__weekend { margin: 2px 0 0; font-size: 13.5px; font-weight: 600; color: #B85600; }
        .hx2-room__cond { display: flex; gap: 8px; margin: 10px 0 0; font-size: 13.5px; color: #333333; }
        .hx2-room__cond i { color: #006B3F; margin-top: 3px; }
        .hx2-room__foot { display: flex; align-items: flex-end; justify-content: space-between; gap: 14px; margin-top: auto; padding-top: 18px; }
        .hx2-room__price { display: flex; flex-wrap: wrap; align-items: baseline; column-gap: 8px; margin: 0; }
        .hx2-room__price small { flex-basis: 100%; font-size: 14px; color: #333333; }
        .hx2-room__price strong { font-size: 29px; font-weight: 800; line-height: 1.15; color: #EB6E00; }
        .hx2-room__price span { font-size: 15px; color: #333333; }
        .hx2-room__free { display: flex; align-items: center; gap: 8px; margin: 4px 0 0; font-size: 14.5px; font-weight: 600; color: #0B5B36; }
        .hx2-room__free i { color: #1E9C55; font-size: 17px; }
        .hx2-book { flex: none; display: inline-flex; align-items: center; gap: 12px; height: 48px; padding: 0 26px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font-size: 16px; font-weight: 800; box-shadow: 0 8px 18px -8px rgba(235,110,0,.8); cursor: pointer; transition: background-color .15s ease; }
        .hx2-book:hover { background: #B85600; }
        .hx2-book:focus-visible, .hx2-room__nav:focus-visible, .hx2-tabs a:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        .hx2-about { position: relative; overflow: hidden; display: grid; grid-template-columns: 200px minmax(0, 1fr) minmax(0, auto); align-items: center; gap: 26px; margin-top: 26px; padding: 8px 120px 8px 8px; border-radius: 22px; background: #fff; border: 1px solid #ECEFEC; box-shadow: 0 10px 30px -16px rgba(0,40,20,.3); scroll-margin-top: 110px; }
        .hx2-about__img { width: 200px; height: 144px; object-fit: cover; border-radius: 16px; }
        .hx2-about__h { margin: 0; font-size: 26px; font-weight: 800; color: #111111 !important; }
        .hx2-about__txt p { margin: 12px 0 0; max-width: 46ch; font-size: 15px; line-height: 1.5; color: #333333; }
        .hx2-about__contact { display: grid; gap: 10px; margin: 0; padding: 6px 0 6px 28px; list-style: none; border-left: 1.5px solid #D9DED9; font-size: 14.5px; color: #111111; }
        .hx2-about__contact li { display: flex; align-items: center; gap: 12px; }
        .hx2-about__contact i { width: 20px; text-align: center; color: #EB6E00; font-size: 17px; }
        .hx2-about__contact a { color: #111111 !important; word-break: break-word; }
        .hx2-about__contact a:hover { color: #B85600 !important; text-decoration: underline; text-underline-offset: 3px; }
        .hx2-about__swoosh { position: absolute; right: 0; top: 0; bottom: 0; width: 90px; height: 100%; pointer-events: none; }

        @media (max-width: 1023px) {
            .hx2-hero__photo { width: 70%; opacity: .55; }
            .hx2-tabs a { flex: 0 0 auto; }
            .hx2-rooms { grid-template-columns: minmax(0, 1fr); }
            .hx2-about { grid-template-columns: 160px minmax(0, 1fr); padding-right: 20px; }
            .hx2-about__img { width: 160px; height: 130px; }
            .hx2-about__contact { grid-column: 1 / -1; padding: 14px 4px 10px; border-left: 0; border-top: 1.5px solid #D9DED9; }
            .hx2-about__swoosh { display: none; }
        }
        @media (max-width: 639px) {
            .hx2 { padding: 0 16px 20px; }
            .hx2-hero { margin: 0 -16px; display: flex; flex-direction: column; min-height: 0; border-radius: 0 0 0 30px; }
            .hx2-hero__photo { position: relative; order: -1; width: 100%; height: 220px; opacity: 1; }
            .hx2-hero__photo::before { background: linear-gradient(0deg, #00552F 0%, rgba(0,85,47,0) 45%); }
            .hx2-hero__kente { display: none; }
            .hx2-hero__txt { padding: 0 18px 64px; margin-top: -40px; }
            .hx2-crumb { font-size: 13px; gap: 6px; padding: 4px 12px; background: rgba(0,85,47,.85); }
            .hx2-badges { margin-top: 16px; }
            .hx2-type { height: 32px; font-size: 15px; }
            .hx2-stars { font-size: 21px; }
            .hx2-lead { font-size: 16px; }
            .hx2-meta { flex-direction: column; align-items: flex-start; gap: 8px; font-size: 14px; }
            .hx2-meta span + span { margin-left: 0; padding-left: 0; border-left: 0; }
            .hx2-from strong { font-size: 22px; }
            .hx2-tabs { margin: -30px 0 0; padding: 8px; }
            .hx2-tabs a { min-height: 44px; padding: 0 14px; font-size: 14.5px; gap: 8px; }
            .hx2-tabs a i { font-size: 18px; }
            .hx2-amen { grid-template-columns: repeat(2, minmax(0, 1fr)); row-gap: 12px; }
            .hx2-amen li { font-size: 14px; }
            .hx2-amen li:nth-child(3) { border-left: 0 !important; }
            .hx2-amen .hx2-amen__kente { display: none; }
            .hx2-room__media { height: 210px; }
            .hx2-room__name { font-size: 21px; }
            .hx2-room__amen { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
            .hx2-room__foot { flex-direction: column; align-items: stretch; }
            .hx2-room__price strong { font-size: 25px; }
            .hx2-book { justify-content: center; }
            .hx2-about { grid-template-columns: minmax(0, 1fr); padding: 8px 8px 14px; gap: 14px; }
            .hx2-about__img { width: 100%; height: 170px; }
            .hx2-about__txt, .hx2-about__contact { padding-left: 10px; padding-right: 10px; }
        }
    </style>
        @php
            // Haut de fiche (maquette) : tout vient de la fiche de l'établissement et de ses chambres.
            $hx2Cover = $accommodation->cover_image ?: ($accommodation->thumbnail ?: ($hx2Fallback ?? null));
            $hx2Words = preg_split('/\s+/u', trim($accommodation->name));
            $hx2Last = count($hx2Words) > 1 ? array_pop($hx2Words) : null;
            $hx2First = implode(' ', $hx2Words);
            $hx2City = collect([$accommodation->quartier, $accommodation->city?->name])->filter()->unique()->join(', ');
            $hx2RoomCount = count($accommodation->room_types ?? []);
            $hx2PhotoCount = (int) ($hx2GalleryCount ?? 0);
            $hx2Amen = collect($accommodation->amenities ?? [])->take(4);
            $hx2RoomIcon = function (string $label): string {
                $l = \Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($label));
                foreach ([
                    'clim' => 'fa-snowflake', 'coffre' => 'fa-lock', 'minibar' => 'fa-martini-glass', 'bar' => 'fa-martini-glass',
                    'bureau' => 'fa-laptop', 'vue' => 'fa-city', 'nespresso' => 'fa-mug-hot', 'cafe' => 'fa-mug-hot',
                    'baignoire' => 'fa-bath', 'douche' => 'fa-shower', 'tv' => 'fa-tv', 'tele' => 'fa-tv', 'wifi' => 'fa-wifi',
                    'wi-fi' => 'fa-wifi', 'balcon' => 'fa-door-open', 'terrasse' => 'fa-umbrella-beach', 'piscine' => 'fa-person-swimming',
                    'cuisine' => 'fa-kitchen-set', 'parking' => 'fa-square-parking', 'lit' => 'fa-bed',
                ] as $k => $icon) {
                    if (str_contains($l, $k)) return $icon;
                }
                return 'fa-circle-check';
            };
        @endphp

        {{-- ═══ HAUT DE FICHE (maquette) : en-tête, onglets, équipements, chambres, à propos ═══ --}}
        <div class="hx2">
            <header class="hx2-hero">
                @if($hx2Cover)
                    <div class="hx2-hero__photo" style="background-image: url('{{ $hx2Cover }}')" role="img" aria-label="{{ $accommodation->name }}"></div>
                @endif
                <svg class="hx2-hero__kente" viewBox="0 0 26 190" aria-hidden="true" focusable="false"><path d="M0 8l13 13L0 34M0 46l13 13L0 72M0 84l13 13L0 110M0 122l13 13L0 148M0 160l13 13L0 186M8 0l14 14L8 28M8 38l14 14L8 66M8 76l14 14L8 104M8 114l14 14L8 142M8 152l14 14L8 180" fill="none" stroke="#EB6E00" stroke-width="4"/></svg>
                <div class="hx2-hero__txt">
                    <nav class="hx2-crumb" aria-label="{{ __('Fil d\'Ariane') }}">
                        <a href="{{ route('accommodations.index') }}"><i class="fas fa-house" aria-hidden="true"></i>{{ __('Hébergements') }}</a>
                        @if($accommodation->city)
                            <i class="fas fa-chevron-right" aria-hidden="true"></i>
                            <a href="{{ route('accommodations.index', ['ville' => $accommodation->city_id]) }}">{{ $accommodation->city->name }}</a>
                        @endif
                        <i class="fas fa-chevron-right" aria-hidden="true"></i>
                        <strong aria-current="page">{{ $accommodation->name }}</strong>
                    </nav>
                    <div class="hx2-badges">
                        <span class="hx2-type"><i class="fas fa-bed" aria-hidden="true"></i>{{ $accommodation->type_label }}</span>
                        @if($accommodation->stars)
                            <span class="hx2-stars" role="img" aria-label="{{ $accommodation->stars }} {{ __('étoiles') }}">{{ str_repeat('★', (int) $accommodation->stars) }}</span>
                        @endif
                    </div>
                    <h1 class="hx2-title">{{ $hx2First }}@if($hx2Last) <em>{{ $hx2Last }}</em>@endif</h1>
                    @if($accommodation->short_description)
                        <p class="hx2-lead">{{ $accommodation->localized('short_description') }}</p>
                    @endif
                    <p class="hx2-meta">
                        @if($hx2City)<span><i class="fas fa-location-dot" aria-hidden="true"></i>{{ $hx2City }}</span>@endif
                        @if($hx2RoomCount > 0)<span><i class="fas fa-bed" aria-hidden="true"></i>{{ trans_choice(':count type de chambre|:count types de chambres', $hx2RoomCount) }}</span>@endif
                    </p>
                    <div class="hx2-boxes">
                        @if($hxPrices->isNotEmpty())
                            <p class="hx2-from"><small>{{ __('Dès') }}</small><strong>{{ number_format((int) $hxPrices->min(), 0, ',', ' ') }} {{ __('FCFA') }}</strong> <span>/ {{ __('nuit') }}</span></p>
                        @endif
                        @if(($freeDays ?? 0) > 0)
                            <p class="hx2-cancel"><i class="fas fa-circle-check" aria-hidden="true"></i><span><strong>{{ __('Annulation gratuite') }}</strong>{{ trans_choice('jusqu\'à :count jour avant|jusqu\'à :count jours avant', $freeDays) }}</span></p>
                        @endif
                    </div>
                </div>
            </header>

            <nav class="hx2-tabs" aria-label="{{ __('Sections de la fiche') }}">
                @if($hx2RoomCount > 0)<a href="#chambres-disponibles" class="is-active"><i class="fas fa-bed" aria-hidden="true"></i>{{ __('Chambres & Tarifs') }}</a>@endif
                @if(!empty($accommodation->amenities))<a href="{{ $hx2Base }}#equipements"><i class="fas fa-layer-group" aria-hidden="true"></i>{{ __('Équipements') }}</a>@endif
                <a href="{{ $hx2Base }}#conditions"><i class="fas fa-bell-concierge" aria-hidden="true"></i>{{ __('Services') }}</a>
                @if($hx2PhotoCount > 0)<a href="{{ $hx2Base }}#galerie"><i class="far fa-image" aria-hidden="true"></i>{{ __('Galerie') }} ({{ trans_choice(':count photo|:count photos', $hx2PhotoCount) }})</a>@endif
                @if($hx2HasReviews)<a href="{{ $hx2Base }}#avis"><i class="far fa-star" aria-hidden="true"></i>{{ __('Avis clients') }}</a>@endif
            </nav>

            @if($hx2Amen->isNotEmpty())
                <ul class="hx2-amen" aria-label="{{ __('Équipements principaux') }}">
                    @foreach($hx2Amen as $am)
                        <li><i class="{{ $am['icon'] ?? 'fas fa-check' }}" aria-hidden="true"></i>{{ $am['label'] ?? '' }}</li>
                    @endforeach
                    <li class="hx2-amen__kente" aria-hidden="true"></li>
                </ul>
            @endif

            @if($hx2RoomCount > 0)
                <section id="chambres-disponibles" class="hx2-rooms" aria-label="{{ __('Chambres & Tarifs') }}">
                    @foreach($accommodation->room_types as $room)
                        @php
                            $roomPhotos = array_values(array_filter((array) ($room['photos'] ?? [])));
                            $roomName = $room['name'] ?? __('Chambre');
                            $roomAmen = is_array($room['amenities'] ?? null) ? $room['amenities'] : array_filter(array_map('trim', explode(',', (string) ($room['amenities'] ?? ''))));
                            $roomBadges = app(\App\Services\RoomRates::class)->badges($room);
                        @endphp
                        <article class="hx2-room" id="chambre-{{ \Illuminate\Support\Str::slug($roomName) ?: $loop->index }}" data-hx2-room data-photos='@json($roomPhotos)'>
                            <div class="hx2-room__media">
                                @if(!empty($roomPhotos))
                                    <img src="{{ $roomPhotos[0] }}" alt="{{ $roomName }}" loading="lazy" decoding="async" data-hx2-img data-hx2-zoom>
                                    @if(count($roomPhotos) > 1)
                                        <button type="button" class="hx2-room__nav is-prev" data-hx2-dir="-1" aria-label="{{ __('Photo précédente') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
                                        <button type="button" class="hx2-room__nav is-next" data-hx2-dir="1" aria-label="{{ __('Photo suivante') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
                                    @endif
                                    <span class="hx2-room__count"><i class="fas fa-camera" aria-hidden="true"></i>{{ trans_choice(':count photo|:count photos', count($roomPhotos)) }}</span>
                                @else
                                    <span class="hx2-room__empty"><i class="fas fa-bed" aria-hidden="true"></i></span>
                                @endif
                            </div>
                            <div class="hx2-room__body">
                                <h2 class="hx2-room__name">{{ $roomName }}</h2>
                                <ul class="hx2-room__specs">
                                    <li><span><i class="fas fa-user-group" aria-hidden="true"></i></span>{{ $room['max_adults'] ?? 2 }} {{ __('pers. max') }}</li>
                                    @if(!empty($room['area_m2']))<li><span><i class="fas fa-up-right-and-down-left-from-center" aria-hidden="true"></i></span>{{ $room['area_m2'] }} m²</li>@endif
                                    @if(!empty($room['beds']))<li><span><i class="fas fa-bed" aria-hidden="true"></i></span>{{ $room['beds'] }}</li>@endif
                                </ul>
                                @if(!empty($room['description']))
                                    <p class="hx2-room__text">{{ $room['description'] }}</p>
                                @endif
                                @if(!empty($roomAmen))
                                    <ul class="hx2-room__amen">
                                        @foreach($roomAmen as $ra)
                                            <li><i class="fas {{ $hx2RoomIcon($ra) }}" aria-hidden="true"></i>{{ $ra }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if($roomBadges)
                                    <p class="hx2-room__badges">@foreach($roomBadges as $badge)<span><i class="fas fa-tag" aria-hidden="true"></i>{{ $badge }}</span>@endforeach</p>
                                @endif
                                @if(!empty($room['conditions']))
                                    <p class="hx2-room__cond"><i class="fas fa-circle-info" aria-hidden="true"></i>{{ $room['conditions'] }}</p>
                                @endif
                                <div class="hx2-room__foot">
                                    <div class="min-w-0">
                                        @if(!empty($room['price_xof']))
                                            <p class="hx2-room__price"><small>{{ __('À partir de') }}</small><strong>{{ number_format((int) $room['price_xof'], 0, ',', ' ') }} {{ __('FCFA') }}</strong> <span>/ {{ __('nuit') }}</span></p>
                                            @if(!empty($room['weekend_price_xof']) && (int) $room['weekend_price_xof'] !== (int) $room['price_xof'])
                                                <p class="hx2-room__weekend">{{ __('Week-end :') }} {{ number_format((int) $room['weekend_price_xof'], 0, ',', ' ') }} {{ __('FCFA') }}</p>
                                            @endif
                                        @else
                                            <p class="hx2-room__price"><small>{{ __('Tarif') }}</small><strong>{{ __('Sur demande') }}</strong></p>
                                        @endif
                                        @if(($freeDays ?? 0) > 0)
                                            <p class="hx2-room__free"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ trans_choice('Annulation gratuite jusqu\'à :count jour avant|Annulation gratuite jusqu\'à :count jours avant', $freeDays) }}</p>
                                        @endif
                                    </div>
                                    @if(!empty($room['price_xof']))
                                        @if($hx2Mode === 'rooms')
                                            <a href="{{ $hx2ShowUrl }}?room={{ urlencode($roomName) }}#booking-module" class="hx2-book">{{ __('Réserver') }}<i class="fas fa-arrow-right" aria-hidden="true"></i></a>
                                        @else
                                            <button type="button" onclick="reserveThisRoom('{{ addslashes($roomName) }}')" class="hx2-book">{{ __('Réserver') }}<i class="fas fa-arrow-right" aria-hidden="true"></i></button>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </section>
            @endif

            <section class="hx2-about" id="apercu" aria-labelledby="hx2-about-title">
                @if($accommodation->thumbnail ?: $hx2Cover)
                    <img class="hx2-about__img" src="{{ $accommodation->thumbnail ?: $hx2Cover }}" alt="" loading="lazy" decoding="async">
                @endif
                <div class="hx2-about__txt">
                    <h2 id="hx2-about-title" class="hx2-about__h">{{ __('À propos de l\'hôtel') }}</h2>
                    <p>{{ $accommodation->localized('description') ?: ($accommodation->localized('short_description') ?: __('Description non disponible.')) }}</p>
                </div>
                <ul class="hx2-about__contact">
                    @if($hx2City)<li><i class="fas fa-location-dot" aria-hidden="true"></i>{{ $hx2City }}</li>@endif
                    @if($accommodation->phone)<li><i class="fas fa-phone" aria-hidden="true"></i><a href="tel:{{ preg_replace('/\s+/', '', $accommodation->phone) }}">{{ $accommodation->phone }}</a></li>@endif
                    @if($accommodation->email)<li><i class="fas fa-envelope" aria-hidden="true"></i><a href="mailto:{{ $accommodation->email }}">{{ $accommodation->email }}</a></li>@endif
                    @if($accommodation->website)<li><i class="fas fa-globe" aria-hidden="true"></i><a href="{{ $accommodation->website }}" target="_blank" rel="noopener noreferrer">{{ preg_replace('#^https?://(www\.)?#', '', rtrim($accommodation->website, '/')) }}</a></li>@endif
                    @if($accommodation->check_in_time || $accommodation->check_out_time)
                        <li><i class="fas fa-clock" aria-hidden="true"></i>@if($accommodation->check_in_time){{ __('Arrivée') }} {{ substr($accommodation->check_in_time, 0, 5) }}@endif @if($accommodation->check_in_time && $accommodation->check_out_time)·@endif @if($accommodation->check_out_time){{ __('Départ') }} {{ substr($accommodation->check_out_time, 0, 5) }}@endif</li>
                    @endif
                </ul>
                <svg class="hx2-about__swoosh" viewBox="0 0 90 180" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="M90 0C80 70 52 130 0 180H90Z" fill="#fff"/><path d="M90 30C82 92 56 140 14 180H0C52 130 80 70 90 0Z" fill="#EB6E00"/><path d="M90 70C84 116 64 152 34 180H22C60 146 84 100 90 46Z" fill="#118A47"/></svg>
            </section>
        </div>
        <script>
            // Cartes de chambres : défilement des photos de chaque chambre.
            document.querySelectorAll('[data-hx2-room]').forEach(function (card) {
                var photos = []; try { photos = JSON.parse(card.dataset.photos || '[]'); } catch (e) {}
                var img = card.querySelector('[data-hx2-img]'), i = 0;
                card.querySelectorAll('[data-hx2-dir]').forEach(function (b) {
                    b.addEventListener('click', function () {
                        if (!img || photos.length < 2) return;
                        i = (i + Number(b.dataset.hx2Dir) + photos.length) % photos.length;
                        img.src = photos[i];
                    });
                });
                if (img) img.addEventListener('click', function () {
                    if (typeof openLightbox !== 'function') return;
                    if (openLightbox.length >= 2) openLightbox(photos, i); else openLightbox(photos[i] || img.src);
                });
            });
        </script>
