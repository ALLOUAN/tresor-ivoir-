<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $package->name }}@if($place) — {{ $place->name }}@endif — {{ $siteBrand['site_name'] }}</title>
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags((string) $package->description), 155) }}">
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Montserrat', sans-serif; background: #E6F0EA; color: #111111; }
        .lx-slots { display: grid; grid-template-columns: repeat(auto-fill, minmax(86px, 1fr)); gap: 6px; }
        .lx-slot { padding: 10px 4px; border-radius: 12px; border: 1.5px solid #C3DACD; background: #fff; font-weight: 800; cursor: pointer; }
        .lx-slot:disabled { background: #E6F0EA; color: #8AA99B; border-style: dashed; text-decoration: line-through; cursor: not-allowed; }
        .lx-slot.is-active { background: #EB6E00; border-color: #EB6E00; color: #fff; }
        .lx-slot:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
    </style>
    @include('partials.detail-theme')
    @include('partials.booking-page-theme')
    @include('partials.offer-page-theme')
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
    @include('partials.activity-detail-theme')
    <style>
        /* ═══ Fiche formule : blocs propres (le reste vient de la fiche activité) ═══ */
        html body .ax-terms h3 .ico, html body .ax-terms li .ico { font-size: 21px !important; }
        .ax-terms { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .ax-terms > div { padding: 20px 22px; border-radius: 18px; background: #F5F9F6; border: 1px solid #E1ECE5; }
        .ax-terms h3 { display: flex; align-items: center; gap: 10px; margin: 0 0 12px; font-size: 18px; font-weight: 800; color: #111111; }
        .ax-terms h3 .ico { color: #006B3F; }
        .ax-terms ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 10px; }
        .ax-terms li { display: flex; gap: 10px; align-items: flex-start; font-size: 15px; line-height: 1.4; color: #333333; }
        .ax-terms li .ico { color: #EB6E00; margin-top: 1px; }
        .ax-terms li b { color: #111111; }
        .ax-title em { white-space: nowrap; } /* « bien-être » ne se coupe pas au trait d'union */
        @media (max-width: 760px) { .ax-terms { grid-template-columns: minmax(0, 1fr); } }
    </style>
</head>
<body class="dx text-[#0E3B2A]">
    @include('partials.page-background')
    @include('partials.public-top-nav')
@php
    $fmt = fn (int $x) => number_format($x, 0, ',', ' ').' FCFA';
    $incl = \App\Models\Activity::lines($package->includes);
    $user = auth()->user();

    // ── Présentation (maquette de la fiche activité) ──
    $axSrc = fn ($p) => $p ? (\Illuminate\Support\Str::startsWith($p, ['http://', 'https://', '/', 'data:']) ? $p : asset('storage/'.ltrim($p, '/'))) : null;
    $images = collect($package->images ?? [])->filter()->values();
    $axHero = $axSrc($images->first()) ?? $axSrc($place?->cover_image) ?? $axSrc($place?->thumbnail);
    $placeUrl = $place ? route('leisure.show', $place->slug) : null;
    $m = (int) $package->duration_minutes;
    $dur = $m ? ($m >= 60 ? intdiv($m, 60).' h'.($m % 60 ? ' '.str_pad((string) ($m % 60), 2, '0', STR_PAD_LEFT) : '') : $m.' min') : null;
    $kindIcon = ['birthday' => 'confetti', 'group' => 'users-group-two-rounded', 'corporate' => 'case'][$package->kind] ?? 'star';
    // Titre : la fin passe en orange, comme sur la fiche activité.
    $axTitle = [$package->name, ''];
    if (preg_match('/^(.+?\s(?:de la|de l’|de l\'|du|des|de|d’|au|aux|à la)\s?)(\S.*)$/u', $package->name, $axM)) {
        $axTitle = [$axM[1], $axM[2]];
    } elseif (count($axW = preg_split('/\s+/', trim($package->name))) > 2) {
        $axTitle = [implode(' ', array_slice($axW, 0, (int) ceil(count($axW) / 2))).' ', implode(' ', array_slice($axW, (int) ceil(count($axW) / 2)))];
    }
    $axCity = $place?->city?->name;
    $axWhere = $place ? ($axCity && ! \Illuminate\Support\Str::contains($place->name, $axCity) ? $place->name.' — '.$axCity : $place->name) : null;
    $axChips = array_values(array_filter([
        ['users-group-rounded', __('Inclus'), __(':n participants', ['n' => $package->included_participants])],
        $dur ? ['clock-circle', __('Durée'), $dur] : null,
        ['calendar', __('Groupe'), __('De :min à :max', ['min' => $package->min_participants, 'max' => $package->max_participants ?: '∞'])],
    ]));
    $axAddress = $place ? trim(implode(', ', array_filter([
        $place->adresse ?? null, $place->quartier ?? null,
        $axCity && ! \Illuminate\Support\Str::contains((string) ($place->adresse ?? ''), $axCity) ? $axCity : null,
    ]))) : '';
    $axMaps = $place && ($place->latitude ?? null) && ($place->longitude ?? null)
        ? 'https://www.google.com/maps/search/?api=1&query='.$place->latitude.','.$place->longitude
        : ($axAddress ? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($place->name.', '.$axAddress) : null);
@endphp

<div class="ax">
    <span class="ax-chev" aria-hidden="true"></span>

    <section class="ax-hero" aria-labelledby="ax-title">
        @if($axHero)<div class="ax-hero__photo" style="background-image:url('{{ $axHero }}')" role="img" aria-label="{{ $place?->name ?? $package->name }}"></div>@endif
        <span class="ax-chev" aria-hidden="true"></span>
        <div class="ax-acts">
            @include('partials.place-card-fav', ['providerId' => $package->provider_id, 'name' => $place?->name ?? $package->name, 'favClass' => 'ax-round'])
            <button type="button" class="ax-round" data-place-share="{{ url()->current() }}" data-place-title="{{ $package->name }}" aria-label="{{ __('Partager :name', ['name' => $package->name]) }}" title="{{ __('Partager') }}"><x-icon name="share" /></button>
        </div>
        <div class="ax-hero__in">
            <div class="ax-hero__txt">
                <nav aria-label="{{ __('Fil d\'Ariane') }}">
                    <ol class="ax-crumb">
                        <li><a href="{{ url('/') }}" aria-label="{{ __('Accueil') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9v11h13V9"/><path d="M10 20v-5.5h4V20"/></svg></a></li>
                        <li><a href="{{ route('leisure.index') }}">{{ __('Loisirs & culture') }}</a></li>
                        @if($place)<li><a href="{{ $placeUrl }}">{{ $place->name }}</a></li>@endif
                    </ol>
                </nav>
                <span class="ax-badge"><x-icon name="{{ $kindIcon }}" />{{ $package->kindLabel() }}</span>
                <h1 class="ax-title" id="ax-title">{{ $axTitle[0] }}@if($axTitle[1] !== '')<em>{{ $axTitle[1] }}</em>@endif</h1>
                @if($axWhere)
                    <p class="ax-where"><x-icon name="map-point" /><a href="{{ $placeUrl }}">{{ $axWhere }}</a></p>
                @endif
                <ul class="ax-chips">
                    @foreach($axChips as $c)
                        <li><x-icon name="{{ $c[0] }}" /><span>{{ $c[1] }}<b>{{ $c[2] }}</b></span></li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

<div class="ax-wrap">
    <nav class="ax-tabs" data-ox-tabs aria-label="{{ __('Sections de la page') }}">
        <a href="#apercu"><x-icon name="info-circle" />{{ __('Aperçu') }}</a>
        <a href="#tarifs"><x-icon name="tag-price" />{{ __('Tarifs et annulation') }}</a>
        @if($images->isNotEmpty())<a href="#galerie"><x-icon name="gallery" />{{ __('Galerie') }} ({{ trans_choice(':count photo|:count photos', $images->count()) }})</a>@endif
        @if($place)<a href="#acces"><x-icon name="map-point" />{{ __('Accès & localisation') }}</a>@endif
    </nav>

    <div class="ax-grid">
        <div class="ax-main dx-main">
            <section class="ax-sec" id="apercu">
                <div class="ax-brief">
                    <div>
                        <h2 class="ax-h2">{{ __('En bref') }}</h2>
                        @if($package->description)<p class="ax-text">{{ $package->description }}</p>@endif
                    </div>
                    @if($incl)
                        <div class="ax-hl">
                            <h3><x-icon name="star" />{{ __('La formule comprend') }}</h3>
                            <ul>
                                @foreach($incl as $l)
                                    <li><span class="ax-tick" aria-hidden="true"><svg viewBox="0 0 12 12" width="11" height="11"><path d="M2.2 6.3 4.8 8.8 9.8 3.4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>{{ $l }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
                @if($images->isNotEmpty())
                    <div class="ax-thumbs" id="galerie">
                        @foreach($images->take(4) as $i => $img)
                            <button type="button" data-lb="{{ $i }}" aria-label="{{ __('Agrandir la photo :n', ['n' => $i + 1]) }}"><img src="{{ $axSrc($img) }}" alt="{{ $package->name }}" loading="lazy">@if($i === 3 && $images->count() > 4)<span class="ax-thumbs__more">+{{ $images->count() - 4 }}</span>@endif</button>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="ax-sec" id="tarifs">
                <h2 class="ax-h2">{{ __('Tarifs et annulation') }}</h2>
                <div class="ax-terms">
                    <div>
                        <h3><x-icon name="tag-price" />{{ __('Tarifs') }}</h3>
                        <ul>
                            <li><x-icon name="calendar" /><span>{{ __('Du lundi au vendredi : :a', ['a' => $fmt($package->weekday_price_xof)]) }}</span></li>
                            @if($package->weekend_price_xof)<li><x-icon name="calendar" /><span>{{ __('Samedi et dimanche : :a', ['a' => $fmt($package->weekend_price_xof)]) }}</span></li>@endif
                            <li><x-icon name="users-group-rounded" /><span>{{ __('De :min à :max participants', ['min' => $package->min_participants, 'max' => $package->max_participants ?: '∞']) }}</span></li>
                            @if($package->extra_participant_xof)<li><x-icon name="users-group-two-rounded" /><span>{{ __(':n participants inclus', ['n' => $package->included_participants]) }} · {{ __('+ :a par participant en plus', ['a' => $fmt($package->extra_participant_xof)]) }}</span></li>@endif
                        </ul>
                    </div>
                    <div>
                        <h3><x-icon name="card" />{{ __('Paiement et annulation') }}</h3>
                        <ul>
                            <li><x-icon name="card" /><span>{{ $package->deposit_xof ? __('Acompte de :a en ligne pour bloquer la date, solde sur place', ['a' => $fmt($package->deposit_xof)]) : __('Paiement intégral en ligne') }}</span></li>
                            <li><x-icon name="restart" /><span>{{ __('Annulation gratuite jusqu\'à :d jours avant (remboursement sur votre solde)', ['d' => $package->free_cancellation_days]) }}</span></li>
                        </ul>
                    </div>
                </div>
            </section>

            @if($place)
                <section class="ax-sec" id="acces">
                    <h2 class="ax-h2">{{ __('Accès & localisation') }}</h2>
                    <div class="ax-access">
                        <ul>
                            <li><x-icon name="map-point" /><span><b class="text-[#111111]">{{ $place->name }}</b>@if($axAddress)<br>{{ $axAddress }}@endif</span></li>
                            @if($place->phone ?? null)<li><x-icon name="phone" /><a href="tel:{{ preg_replace('/[^0-9+]/', '', $place->phone) }}">{{ $place->phone }}</a></li>@endif
                        </ul>
                        <div class="ax-access__btns">
                            @if($axMaps)<a href="{{ $axMaps }}" target="_blank" rel="noopener" class="is-main"><x-icon name="routing" />{{ __('Itinéraire') }}</a>@endif
                            <a href="{{ $placeUrl }}" class="is-ghost">{{ __('Voir le lieu') }}</a>
                        </div>
                    </div>
                </section>
            @endif
        </div>

        <aside class="ax-side w-full" id="reserver">
            <div class="tp-card ox-card ax-book">
                <p class="ax-book__head"><x-icon name="{{ $kindIcon }}" /><span>{{ __('Réservez votre formule') }}</span></p>
                <div class="ax-book__price">
                    <small>{{ __('À partir de') }}</small>
                    <p><b>{{ $fmt($package->weekday_price_xof) }}</b></p>
                    <div class="ox-card__badges">
                        @if($package->free_cancellation_days)<span><x-icon name="restart" />{{ __('Annulation gratuite') }}</span>@endif
                        @if($package->deposit_xof)<span class="is-neutral"><x-icon name="card" />{{ __('Acompte :a', ['a' => $fmt($package->deposit_xof)]) }}</span>@endif
                    </div>
                </div>
                <div class="ox-card__body">
                @if(! $user)
                    <a href="{{ route('login', ['redirect' => request()->getRequestUri()]) }}" class="tp-submit inline-flex items-center justify-center gap-2"><i class="fas fa-right-to-bracket" aria-hidden="true"></i>{{ __('Se connecter pour réserver') }}</a>
                @elseif($user->role !== 'visitor')
                    <p class="tp-note">{{ __('Les réservations se font avec un compte visiteur.') }}</p>
                @else
                    <form method="POST" action="{{ route('leisure-package.book', $package->slug) }}" id="pk-form" data-slots="{{ route('leisure-package.slots', $package->slug) }}">
                        @csrf
                        <label for="pk-date" class="tp-label">{{ __('Date') }}</label>
                        <input id="pk-date" type="date" name="date" required min="{{ now('Africa/Abidjan')->addDays(2)->toDateString() }}" value="{{ old('date', now('Africa/Abidjan')->next(\Carbon\Carbon::SATURDAY)->toDateString()) }}" class="tp-input">
                        <span class="tp-label">{{ __('Heure de début') }}</span>
                        <div class="lx-slots" id="pk-slots" role="radiogroup" aria-label="{{ __('Heure de début') }}"></div>
                        <input type="hidden" name="time" id="pk-time" value="{{ old('time') }}">
                        <label for="pk-n" class="tp-label">{{ __('Nombre de participants') }}</label>
                        <input id="pk-n" type="number" name="participants" required min="{{ $package->min_participants }}" max="{{ $package->max_participants ?: 500 }}" value="{{ old('participants', max($package->min_participants, $package->included_participants)) }}" class="tp-input">
                        @if($package->kind === 'birthday')
                            <label for="pk-c" class="tp-label">{{ __('Prénom de l\'enfant fêté') }}</label>
                            <input id="pk-c" type="text" name="celebrant_name" maxlength="120" value="{{ old('celebrant_name') }}" class="tp-input">
                        @endif
                        <label for="pk-p" class="tp-label">{{ __('Téléphone') }}</label>
                        <input id="pk-p" type="tel" name="phone" required maxlength="30" value="{{ old('phone', $user->phone) }}" class="tp-input">
                        <label for="pk-m" class="tp-label">{{ __('Demandes particulières') }}</label>
                        <textarea id="pk-m" name="message" rows="2" maxlength="1000" class="tp-input" placeholder="{{ __('Allergies, thème, gâteau…') }}">{{ old('message') }}</textarea>
                        <span class="tp-label">{{ __('Paiement') }}</span>
                        <div class="tp-choice">
                            <label><input type="radio" name="payment_method" value="cinetpay" @checked(old('payment_method', 'cinetpay') === 'cinetpay')>{{ __('Mobile Money / carte') }}<small>CinetPay</small></label>
                            <label><input type="radio" name="payment_method" value="wallet" @checked(old('payment_method') === 'wallet')>{{ __('Mon solde') }}<small>Trésors d'Ivoire</small></label>
                        </div>
                        <div class="tp-sum" id="pk-sum" aria-live="polite"></div>
                        @if($errors->leisure->any())<p class="tp-err">{{ $errors->leisure->first() }}</p>@endif
                        <button type="submit" class="tp-submit"><x-icon name="{{ $kindIcon }}" class="mr-1.5" /><span id="pk-label">{{ __('Réserver') }}</span></button>
                    </form>
                @endif
                </div>
            </div>
        </aside>
    </div>
</div>
</div>

<div class="ox-bar" data-ox-bar>
    <span><small>{{ __('À partir de') }}</small><b>{{ $fmt($package->weekday_price_xof) }}</b></span>
    <a href="#reserver"><x-icon name="{{ $kindIcon }}" />{{ __('Réserver') }}</a>
</div>

@if($images->isNotEmpty())
<div class="tp-lb" id="tp-lb" role="dialog" aria-modal="true" aria-label="{{ __('Photos') }}">
    <button type="button" data-lb-close style="top:16px;right:16px" aria-label="{{ __('Fermer') }}"><i class="fas fa-xmark"></i></button>
    <button type="button" data-lb-step="-1" style="left:16px;top:50%" aria-label="{{ __('Photo précédente') }}"><i class="fas fa-chevron-left"></i></button>
    <img src="" alt="{{ $package->name }}">
    <button type="button" data-lb-step="1" style="right:16px;top:50%" aria-label="{{ __('Photo suivante') }}"><i class="fas fa-chevron-right"></i></button>
</div>
@endif

<script>
(function () {
    const lb = document.getElementById('tp-lb'); if (!lb) return;
    const photos = @json($images->map(fn ($p) => $axSrc($p))->values()), lbImg = lb.querySelector('img');
    let at = 0;
    const show = i => { at = (i + photos.length) % photos.length; lbImg.src = photos[at]; };
    document.querySelectorAll('[data-lb]').forEach(b => b.addEventListener('click', () => { show(+b.dataset.lb); lb.classList.add('is-open'); }));
    lb.querySelector('[data-lb-close]').addEventListener('click', () => lb.classList.remove('is-open'));
    lb.querySelectorAll('[data-lb-step]').forEach(b => b.addEventListener('click', () => show(at + (+b.dataset.lbStep))));
    document.addEventListener('keydown', e => { if (lb.classList.contains('is-open') && e.key === 'Escape') lb.classList.remove('is-open'); });
})();
(function () {
    const form = document.getElementById('pk-form'); if (!form) return;
    const P = { included: {{ $package->included_participants }}, extra: {{ (int) $package->extra_participant_xof }}, deposit: {{ (int) $package->deposit_xof }} };
    const T = {{ \Illuminate\Support\Js::from(['none' => __('Aucun horaire ce jour-là.'), 'total' => __('Total'), 'now' => __('À payer maintenant'), 'site' => __('Solde sur place'), 'pay' => __('Réserver et payer :a'), 'extra' => __('participant(s) en plus'), 'base' => __('Forfait')]) }};
    const fmt = n => Number(n).toLocaleString('fr-FR') + ' FCFA';
    const date = document.getElementById('pk-date'), box = document.getElementById('pk-slots'), time = document.getElementById('pk-time'), n = document.getElementById('pk-n');
    let base = 0;
    function load() {
        fetch(form.dataset.slots + '?date=' + date.value, { headers: { Accept: 'application/json' } }).then(r => r.json()).then(j => {
            base = j.base_price;
            box.innerHTML = (j.slots || []).map(s => '<button type="button" class="lx-slot' + (time.value === s.time && s.available ? ' is-active' : '') + '" data-time="' + s.time + '"' + (s.available ? '' : ' disabled') + '>' + s.time.replace(':', ' h ') + '</button>').join('') || '<p class="tp-note">' + T.none + '</p>';
            if (!(j.slots || []).some(s => s.available && s.time === time.value)) time.value = '';
            sum();
        });
    }
    box.addEventListener('click', e => { const b = e.target.closest('.lx-slot'); if (!b || b.disabled) return; time.value = b.dataset.time; box.querySelectorAll('.lx-slot').forEach(x => x.classList.toggle('is-active', x === b)); });
    function sum() {
        const extra = Math.max(0, (+n.value || 0) - P.included), total = base + extra * P.extra, now = P.deposit ? Math.min(P.deposit, total) : total;
        document.getElementById('pk-sum').innerHTML = '<p><span>' + T.base + '</span><span>' + fmt(base) + '</span></p>' + (extra ? '<p><span>' + extra + ' ' + T.extra + '</span><span>' + fmt(extra * P.extra) + '</span></p>' : '')
            + '<p class="is-total"><span>' + T.total + '</span><span>' + fmt(total) + '</span></p><p class="is-now"><span>' + T.now + '</span><span>' + fmt(now) + '</span></p>'
            + (total > now ? '<p><span>' + T.site + '</span><span>' + fmt(total - now) + '</span></p>' : '');
        document.getElementById('pk-label').textContent = T.pay.replace(':a', fmt(now));
    }
    date.addEventListener('change', load); n.addEventListener('input', sum); load();
})();
</script>

@include('partials.place-card-script')
@include('partials.homepage-footer')
@include('partials.image-protection')
</body>
</html>
