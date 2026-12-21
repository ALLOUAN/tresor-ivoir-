<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if(!empty($siteBrand['favicon_url']))
        <link rel="icon" href="{{ $siteBrand['favicon_url'] }}" type="image/png">
    @endif
    <title>{{ __('Créer un compte') }} — {{ $siteBrand['site_name'] }}</title>
    @include('partials.theme-init')
    @include('partials.icon-styles')
    @include('partials.theme-light-bridge')
    <style>
        /* Proposition B — « formulaire guidé » : une colonne centrée, barre d'étapes, champs regroupés
           en trois blocs numérotés, avantages sous le bouton. Charte : vert, orange, blanc, aplats. */
        .rb-stage { position: relative; overflow: hidden; flex: 1; padding: 40px 16px 64px; background: #E6F0EA; }
        .rb-stage > .ivm .ivm-g { opacity: .2 !important; }
        .rb-wrap { position: relative; z-index: 1; width: 100%; max-width: 640px; margin: 0 auto; font-family: 'Montserrat', sans-serif; color: #111111; }

        .rb-back { display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 600; color: #557466; text-decoration: none; }
        .rb-back:hover { color: #B85600; }
        .rb-back .ico { width: 16px; height: 16px; }

        /* Barre d'étapes */
        .rb-steps { display: flex; align-items: center; gap: 12px; margin: 18px 0 0; padding: 0; list-style: none; }
        .rb-steps li { display: flex; align-items: center; gap: 10px; font-size: 13.5px; font-weight: 700; color: #557466; }
        .rb-steps li b { flex: none; width: 30px; height: 30px; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; font-size: 13px; border: 1.5px solid #C3DACD; background: #fff; color: #557466; }
        .rb-steps li.is-done b { border-color: #006B3F; background: #006B3F; color: #fff; }
        .rb-steps li.is-done b .ico { width: 15px; height: 15px; }
        .rb-steps li.is-now { color: #111111; }
        .rb-steps li.is-now b { border-color: #EB6E00; background: #EB6E00; color: #fff; }
        .rb-steps .rb-steps__bar { flex: 1; height: 2px; max-width: 90px; border-radius: 2px; background: #006B3F; }

        .rb-card { margin-top: 18px; padding: 34px 38px 30px; border-radius: 24px; background: #fff; border: 1px solid #C3DACD; }
        .rb-title { margin: 0; font-size: 30px; font-weight: 700; line-height: 1.15; color: #111111; }
        .rb-sub { margin: 8px 0 0; font-size: 14.5px; line-height: 1.55; color: #557466; }
        .rb-alert { display: flex; gap: 10px; margin: 20px 0 0; padding: 12px 14px; border-radius: 14px; background: #fdeceb; border: 1px solid #f5c2bd; color: #8a241c; font-size: 14px; }
        .rb-alert .ico { flex: none; width: 18px; height: 18px; margin-top: 1px; }

        /* Blocs numérotés */
        .rb-sec { margin: 28px 0 0; padding: 26px 0 0; border: 0; border-top: 1px solid #E6F0EA; }
        .rb-sec:first-of-type { border-top: 0; padding-top: 0; }
        .rb-sec legend { display: flex; align-items: center; gap: 10px; float: left; width: 100%; margin: 0 0 16px; padding: 0; font-size: 16px; font-weight: 700; color: #111111; }
        .rb-sec legend span { flex: none; width: 26px; height: 26px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; background: #E6F0EA; color: #006B3F; font-size: 13px; font-weight: 800; }
        .rb-sec legend + * { clear: both; }
        .rb-fields { display: flex; flex-direction: column; gap: 16px; }
        .rb-row { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }

        .rb-label { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; margin: 0 0 6px; font-size: 13.5px; font-weight: 700; color: #333333; }
        .rb-label em { font-style: normal; font-weight: 500; font-size: 12.5px; color: #557466; }
        .rb-field { position: relative; }
        .rb-field > .ico { position: absolute; left: 14px; top: 50%; width: 18px; height: 18px; transform: translateY(-50%); color: #557466; pointer-events: none; }
        html .rb-input { width: 100%; height: 50px; padding: 0 14px 0 44px; border-radius: 12px; border: 1.5px solid #C3DACD !important; background: #fff !important; color: #111111 !important; font: inherit; font-size: 15px; outline: none; transition: border-color .15s ease, box-shadow .15s ease; }
        html .rb-input.no-ico { padding-left: 14px; }
        html .rb-input::placeholder { color: #8AA99B; }
        html .rb-input:hover { border-color: #EB6E00 !important; }
        html .rb-input:focus { border-color: #EB6E00 !important; box-shadow: 0 0 0 4px rgba(235,110,0,.12) !important; }
        html .rb-input[aria-invalid="true"] { border-color: #c0362c !important; }
        .rb-input.has-eye { padding-right: 50px; }
        .rb-eye { position: absolute; right: 6px; top: 50%; transform: translateY(-50%); width: 40px; height: 40px; border: 0; border-radius: 10px; background: transparent; color: #557466; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; }
        .rb-eye:hover { background: #E6F0EA; color: #111111; }
        .rb-eye .ico { width: 18px; height: 18px; }
        .rb-err { margin: 6px 0 0; font-size: 12.5px; font-weight: 600; color: #b42318; }
        .rb-exists { margin: 4px 0 0; font-size: 13px; color: #111111; }
        .rb-exists a { color: #B85600; font-weight: 600; text-decoration: underline; text-underline-offset: 2px; }
        .rb-hint { margin: 6px 0 0; font-size: 12.5px; color: #557466; }

        .rb-meter { display: grid; grid-template-columns: repeat(4, 1fr); gap: 4px; margin-top: 8px; }
        .rb-meter i { height: 4px; border-radius: 4px; background: #C3DACD; transition: background .2s ease; }
        .rb-meter[data-level="1"] i:nth-child(-n+1) { background: #c0362c; }
        .rb-meter[data-level="2"] i:nth-child(-n+2) { background: #EB6E00; }
        .rb-meter[data-level="3"] i:nth-child(-n+3) { background: #006B3F; }
        .rb-meter[data-level="4"] i { background: #006B3F; }
        .rb-meter-txt { display: flex; justify-content: space-between; gap: 8px; margin: 6px 0 0; font-size: 12.5px; color: #557466; }
        .rb-meter-txt b { font-weight: 700; color: #333333; }
        .rb-match { margin: 6px 0 0; font-size: 12.5px; font-weight: 600; }
        .rb-match.is-ok { color: #006B3F; }
        .rb-match.is-ko { color: #b42318; }

        .rb-checks { display: flex; flex-direction: column; gap: 12px; margin: 26px 0 0; padding: 22px 0 0; border-top: 1px solid #E6F0EA; }
        .rb-check { display: flex; align-items: flex-start; gap: 10px; font-size: 13.5px; line-height: 1.5; color: #333333; cursor: pointer; }
        .rb-check input { flex: none; width: 18px; height: 18px; margin-top: 2px; accent-color: #EB6E00; }
        .rb-check a { color: #B85600; font-weight: 700; }
        .rb-submit { display: flex; width: 100%; align-items: center; justify-content: center; gap: 9px; height: 54px; margin-top: 24px; border: 0; border-radius: 999px; background: #EB6E00; color: #fff; font: inherit; font-size: 15.5px; font-weight: 800; cursor: pointer; transition: background .15s ease; }
        .rb-submit:hover { background: #B85600; }
        .rb-submit .ico { width: 18px; height: 18px; }
        .rb-submit[disabled] { opacity: .7; cursor: progress; }
        .rb-secure { display: flex; align-items: center; justify-content: center; gap: 7px; margin: 12px 0 0; font-size: 12.5px; color: #557466; }
        .rb-secure .ico { width: 15px; height: 15px; color: #006B3F; }
        .rb-login { margin: 22px 0 0; padding-top: 18px; border-top: 1px solid #E6F0EA; text-align: center; font-size: 14px; color: #557466; }
        .rb-login a { color: #B85600; font-weight: 700; text-decoration: none; }
        .rb-login a:hover, .rb-check a:hover { text-decoration: underline; text-underline-offset: 3px; }

        /* Avantages sous la carte */
        .rb-perks { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 14px; margin: 22px 0 0; padding: 0; list-style: none; }
        .rb-perks li { display: flex; align-items: flex-start; gap: 10px; font-size: 13.5px; font-weight: 700; line-height: 1.35; color: #111111; }
        .rb-perks li > .ico { flex: none; width: 36px; height: 36px; padding: 9px; border-radius: 11px; background: #fff; border: 1px solid #C3DACD; color: #006B3F; }
        .rb-perks small { display: block; margin-top: 3px; font-size: 12.5px; font-weight: 400; color: #557466; }
        .rb-pro { margin: 22px 0 0; text-align: center; font-size: 13.5px; color: #557466; }
        .rb-pro a { color: #006B3F; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; }
        .rb-pro a:hover { color: #00552F; }
        .rb-wrap a:focus-visible, .rb-wrap button:focus-visible, .rb-check input:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }

        @media (max-width: 640px) {
            .rb-stage { padding: 18px 12px 36px; }
            .rb-steps { gap: 8px; }
            .rb-steps li { font-size: 12.5px; gap: 7px; }
            .rb-steps .rb-steps__bar { max-width: 40px; }
            .rb-card { padding: 24px 18px 22px; border-radius: 20px; }
            .rb-title { font-size: 24px; }
            .rb-row { grid-template-columns: minmax(0, 1fr); gap: 16px; }
            .rb-perks { grid-template-columns: minmax(0, 1fr); gap: 12px; }
        }
        @media (prefers-reduced-motion: reduce) { .rb-meter i, .rb-input { transition: none; } }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-803c04c8.css') }}?v={{ @filemtime(public_path('css/tw-803c04c8.css')) }}">
</head>
<body class="min-h-screen flex flex-col" style="background:#E6F0EA">

@include('partials.public-top-nav')

<div class="rb-stage">
    @include('partials.ivorian-motifs', ['culture' => 'national'])
    <div class="rb-wrap">
        <a href="{{ route('home') }}" class="rb-back"><x-icon name="alt-arrow-left" />{{ __('Retour à l\'accueil') }}</a>

        <ol class="rb-steps" aria-label="{{ __('Étapes de l\'inscription') }}">
            <li class="is-done"><b><x-icon name="check-circle" /></b>{{ __('Type de compte') }}</li>
            <li class="rb-steps__bar" aria-hidden="true"></li>
            <li class="is-now" aria-current="step"><b>2</b>{{ __('Vos informations') }}</li>
        </ol>

        <div class="rb-card">
            <h1 class="rb-title">{{ __('Créer mon compte') }}</h1>
            <p class="rb-sub">{{ __('Un compte client gratuit pour réserver, acheter et tout retrouver au même endroit. Aucun paiement demandé.') }}</p>

            @if ($errors->any())
                <div class="rb-alert" role="alert">
                    <x-icon name="danger-circle" />
                    <p style="margin:0">{{ trans_choice('Corrigez le champ signalé ci-dessous.|Corrigez les :count champs signalés ci-dessous.', $errors->count(), ['count' => $errors->count()]) }}</p>
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}" data-rb-form novalidate>
                @csrf
                <input type="hidden" name="role" value="visitor">

                <fieldset class="rb-sec">
                    <legend><span>1</span>{{ __('Qui êtes-vous ?') }}</legend>
                    <div class="rb-row">
                        <div>
                            <label for="first_name" class="rb-label">{{ __('Prénom') }}</label>
                            <input id="first_name" name="first_name" type="text" required maxlength="80" value="{{ old('first_name') }}" autocomplete="given-name" placeholder="{{ __('Jean') }}" class="rb-input no-ico" @error('first_name') aria-invalid="true" aria-describedby="first_name-err" @enderror>
                            @error('first_name')<p class="rb-err" id="first_name-err">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="last_name" class="rb-label">{{ __('Nom') }}</label>
                            <input id="last_name" name="last_name" type="text" required maxlength="80" value="{{ old('last_name') }}" autocomplete="family-name" placeholder="{{ __('Kouassi') }}" class="rb-input no-ico" @error('last_name') aria-invalid="true" aria-describedby="last_name-err" @enderror>
                            @error('last_name')<p class="rb-err" id="last_name-err">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rb-sec">
                    <legend><span>2</span>{{ __('Comment vous joindre ?') }}</legend>
                    <div class="rb-fields">
                        <div>
                            <label for="email" class="rb-label">{{ __('Adresse e-mail') }}</label>
                            <div class="rb-field">
                                <x-icon name="letter" />
                                <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email') }}" autocomplete="email" inputmode="email" placeholder="vous@exemple.ci" class="rb-input" aria-describedby="email-hint @error('email') email-err @enderror" @error('email') aria-invalid="true" @enderror>
                            </div>
                            @error('email')
                                <p class="rb-err" id="email-err">{{ $message }}</p>
                                @if($message === 'Cette adresse e-mail est déjà utilisée.')
                                    <p class="rb-exists">{{ __('Vous avez déjà un compte avec cette adresse.') }}
                                        <a href="{{ route('login') }}">{{ __('Se connecter') }}</a> · <a href="{{ route('password.request') }}">{{ __('Mot de passe oublié ?') }}</a></p>
                                @endif
                            @enderror
                            <p class="rb-hint" id="email-hint">{{ __('Un code de vérification vous sera envoyé à cette adresse.') }}</p>
                        </div>
                        <div>
                            <label for="phone" class="rb-label">{{ __('Téléphone') }} <em>{{ __('(facultatif)') }}</em></label>
                            <div class="rb-field">
                                <x-icon name="phone" />
                                <input id="phone" name="phone" type="tel" maxlength="20" value="{{ old('phone') }}" autocomplete="tel" inputmode="tel" placeholder="+225 07 00 00 00 00" class="rb-input" aria-describedby="phone-hint @error('phone') phone-err @enderror" @error('phone') aria-invalid="true" @enderror>
                            </div>
                            @error('phone')<p class="rb-err" id="phone-err">{{ $message }}</p>@enderror
                            <p class="rb-hint" id="phone-hint">{{ __('Pratique pour être joint par l\'établissement le jour J.') }}</p>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="rb-sec">
                    <legend><span>3</span>{{ __('Sécurisez votre compte') }}</legend>
                    <div class="rb-fields">
                        <div>
                            <label for="password" class="rb-label">{{ __('Mot de passe') }}</label>
                            <div class="rb-field">
                                <x-icon name="lock-keyhole-minimalistic" />
                                <input id="password" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="{{ __('8 caractères minimum') }}" class="rb-input has-eye" aria-describedby="pw-meter-txt @error('password') password-err @enderror" @error('password') aria-invalid="true" @enderror>
                                <button type="button" class="rb-eye" data-rb-eye="password" aria-label="{{ __('Afficher le mot de passe') }}" aria-pressed="false"><x-icon name="eye" /></button>
                            </div>
                            @error('password')<p class="rb-err" id="password-err">{{ $message }}</p>@enderror
                            <div class="rb-meter" data-rb-meter data-level="0" aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                            <p class="rb-meter-txt" id="pw-meter-txt"><span>{{ __('Astuce : mélangez lettres, chiffres et symboles.') }}</span><b data-rb-meter-label></b></p>
                        </div>
                        <div>
                            <label for="password_confirmation" class="rb-label">{{ __('Confirmer le mot de passe') }}</label>
                            <div class="rb-field">
                                <x-icon name="lock-keyhole-minimalistic" />
                                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" placeholder="{{ __('Saisissez-le à nouveau') }}" class="rb-input has-eye" aria-describedby="pw-match">
                                <button type="button" class="rb-eye" data-rb-eye="password_confirmation" aria-label="{{ __('Afficher le mot de passe') }}" aria-pressed="false"><x-icon name="eye" /></button>
                            </div>
                            <p class="rb-match" id="pw-match" data-rb-match aria-live="polite"></p>
                        </div>
                    </div>
                </fieldset>

                {{-- Champ piège anti-robots : invisible et ignoré par les lecteurs d'écran, doit rester vide --}}
                <div aria-hidden="true" style="position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden"><label for="website">Site web</label><input id="website" name="website" type="text" tabindex="-1" autocomplete="off" value=""></div>

                <div class="rb-checks">
                    <label class="rb-check" for="newsletter_opt_in">
                        <input id="newsletter_opt_in" name="newsletter_opt_in" type="checkbox" value="1" @checked(old('newsletter_opt_in'))>
                        <span>{{ __('Je souhaite recevoir la newsletter : adresses, événements et bons plans en Côte d\'Ivoire. Désinscription en un clic.') }}</span>
                    </label>
                    <div>
                        <label class="rb-check" for="terms">
                            <input id="terms" name="terms" type="checkbox" value="1" required @checked(old('terms')) @error('terms') aria-invalid="true" @enderror>
                            <span>{{ __('J\'accepte les') }} <a href="{{ route('information.show', 'conditions-generales-utilisation') }}" target="_blank" rel="noopener">{{ __('conditions générales d\'utilisation') }}</a> {{ __('de') }} {{ $siteBrand['site_name'] }}.</span>
                        </label>
                        @error('terms')<p class="rb-err">{{ $message }}</p>@enderror
                    </div>
                </div>

                <button type="submit" class="rb-submit" data-rb-submit>{{ __('Créer mon compte') }}<x-icon name="arrow-right" /></button>
                <p class="rb-secure"><x-icon name="shield-check" />{{ __('Vos données restent confidentielles.') }}</p>
            </form>

            <p class="rb-login">{{ __('Déjà inscrit ?') }} <a href="{{ route('login') }}">{{ __('Se connecter') }}</a></p>
        </div>

        <ul class="rb-perks">
            <li><x-icon name="bed" /><span>{{ __('Réservez en ligne') }}<small>{{ __('Hôtels, résidences, visites et expériences.') }}</small></span></li>
            <li><x-icon name="clipboard-list" /><span>{{ __('Suivez vos commandes') }}<small>{{ __('Réservations, achats et historique réunis.') }}</small></span></li>
            <li><x-icon name="heart" /><span>{{ __('Gardez vos coups de cœur') }}<small>{{ __('Vos adresses favorites, sur tous vos appareils.') }}</small></span></li>
        </ul>
        <p class="rb-pro">{{ __('Vous êtes un professionnel du tourisme ?') }} <a href="{{ route('plans.public') }}">{{ __('Créer un compte prestataire') }}</a></p>
    </div>
</div>

@include('partials.homepage-footer')

<script>
(function () {
    var form = document.querySelector('[data-rb-form]');
    if (!form) return;
    var pw = document.getElementById('password'), pw2 = document.getElementById('password_confirmation');
    var meter = document.querySelector('[data-rb-meter]'), meterLabel = document.querySelector('[data-rb-meter-label]'), match = document.querySelector('[data-rb-match]');
    var labels = {{ \Illuminate\Support\Js::from(['', __('Faible'), __('Moyen'), __('Bon'), __('Excellent')]) }};
    var txt = {{ \Illuminate\Support\Js::from(['ok' => __('Les mots de passe correspondent.'), 'ko' => __('Les mots de passe ne correspondent pas.'), 'show' => __('Afficher le mot de passe'), 'hide' => __('Masquer le mot de passe')]) }};

    // Jauge indicative : la seule règle exigée reste « 8 caractères minimum ».
    function level(v) {
        if (!v) return 0;
        if (v.length < 8) return 1;
        var s = 1 + (/[a-z]/.test(v) && /[A-Z]/.test(v) ? 1 : 0) + (/\d/.test(v) ? 1 : 0) + (/[^A-Za-z0-9]/.test(v) ? 1 : 0) + (v.length >= 12 ? 1 : 0);
        return Math.min(4, Math.max(2, s));
    }
    function checkMatch() {
        if (!pw2.value) { match.textContent = ''; match.className = 'rb-match'; return; }
        var ok = pw.value === pw2.value;
        match.textContent = ok ? txt.ok : txt.ko;
        match.className = 'rb-match ' + (ok ? 'is-ok' : 'is-ko');
    }
    pw.addEventListener('input', function () { var l = level(pw.value); meter.dataset.level = l; meterLabel.textContent = labels[l]; checkMatch(); });
    pw2.addEventListener('input', checkMatch);

    document.querySelectorAll('[data-rb-eye]').forEach(function (b) {
        b.addEventListener('click', function () {
            var input = document.getElementById(b.dataset.rbEye), show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            b.setAttribute('aria-pressed', show ? 'true' : 'false');
            b.setAttribute('aria-label', show ? txt.hide : txt.show);
        });
    });

    // Validation native du navigateur au moment de l'envoi (novalidate évite les bulles au premier focus).
    form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) { e.preventDefault(); form.reportValidity(); return; }
        if (pw.value !== pw2.value) { e.preventDefault(); checkMatch(); pw2.focus(); return; }
        form.querySelector('[data-rb-submit]').disabled = true;
    });

    // Avec une erreur serveur, le premier champ en erreur reçoit le focus.
    var bad = form.querySelector('[aria-invalid="true"]'); if (bad) bad.focus();
})();
</script>
</body>
</html>
