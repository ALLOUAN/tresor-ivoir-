<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @if(!empty($siteBrand['favicon_url']))
        <link rel="icon" href="{{ $siteBrand['favicon_url'] }}" type="image/png">
    @endif
    <title>{{ __('Connexion') }} — {{ $siteBrand['site_name'] }}</title>
    @include('partials.theme-init')
        @include('partials.icon-styles')
        @include('partials.theme-light-bridge')
    <style>
        /* Image de fond configurable (back-office) de la page de connexion. */
        .login-bg {
            background-image: linear-gradient(rgba(0,85,47, 0.8), rgba(0,85,47, 0.8)), var(--login-bg-image, none);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        /* ═══ Connexion (maquette « Bon retour parmi nous ») ═══ */
        .login-wrap { position: relative; z-index: 1; width: 100%; max-width: 1180px; font-family: 'Montserrat', sans-serif; }
        .login-shell { position: relative; display: grid; grid-template-columns: minmax(0, 1.08fr) minmax(0, 1fr); overflow: hidden; border-radius: 30px; background: #ffffff; border: 1px solid #ECEFEC; box-shadow: 0 26px 60px -24px rgb(14 59 42 / .35); }
        /* Icônes nues (la règle générale du site les met sinon dans une pastille). */
        html body .login-shell i[class*="fa-"] { width: auto !important; height: auto !important; min-width: 0 !important; padding: 0 !important; border: 0 !important; border-radius: 0 !important; background: none !important; box-shadow: none !important; }

        /* Panneau de marque : photos du site (Man, Abidjan) sous un dégradé vert qui porte le texte
           (couleurs en CSS : le pont de thème clair réécrit les utilitaires text-white). */
        .login-aside { position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: space-between; min-height: 640px; padding: 50px 40px 112px 50px; color: #ffffff;
            background:
                linear-gradient(90deg, #0A5A30 0%, rgba(10,90,48,.97) 28%, rgba(10,90,48,.72) 46%, rgba(10,90,48,.18) 66%, rgba(10,90,48,0) 80%),
                linear-gradient(0deg, rgba(6,60,32,.55) 0%, rgba(6,60,32,0) 38%),
                #0A5A30 url('{{ asset('images/login/man-montagnes-cascades.jpg') }}?v={{ @filemtime(public_path('images/login/man-montagnes-cascades.jpg')) }}') 62% top / cover no-repeat; }
        .login-aside > :not(.login-aside__city) { position: relative; z-index: 1; }
        .login-aside__city { position: absolute; left: 0; right: 0; bottom: -1px; z-index: 0; width: 100%; height: 40%; pointer-events: none; }
        .login-aside__txt { max-width: 340px; }
        .login-aside__kicker { position: relative; display: inline-block; margin: 0; padding-bottom: 14px; font-size: 17px; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; color: #FFFFFF; }
        .login-aside__kicker::after { content: none; position: absolute; left: 0; bottom: 0; width: 230px; height: 4px; border-radius: 4px; background: linear-gradient(90deg, #EB6E00 0%, #EB6E00 55%, rgba(235,110,0,0) 100%); }
        .login-aside__title { margin: 26px 0 0; font-family: 'Montserrat', sans-serif; font-size: clamp(38px, 2.6vw + 12px, 54px); line-height: 1.08; font-weight: 800; letter-spacing: -.02em; color: #ffffff !important; }
        .login-aside__title em { font-style: normal; color: #EB6E00 !important; }
        .login-aside__lead { margin: 18px 0 0; max-width: 25rem; font-size: 16px; line-height: 1.5; font-weight: 500; color: #ffffff !important; }
        .login-aside__list { margin: 26px 0 0; padding: 0; list-style: none; display: grid; gap: 16px; }
        .login-aside__list li { display: flex; align-items: center; gap: 16px; font-size: 15.5px; font-weight: 600; line-height: 1.35; color: #ffffff; }
        html body .login-shell .login-aside__list li > i[class*="fa-"] { flex: none; width: 46px !important; height: 46px !important; display: inline-flex !important; align-items: center; justify-content: center; border-radius: 12px !important; background: #EB6E00 !important; border: 2px solid rgba(255,255,255,.35) !important; color: #FFFFFF !important; font-size: 20px; box-shadow: 0 6px 14px -6px rgba(0,0,0,.45) !important; }
        html body .login-shell .login-aside__list li:nth-child(even) > i[class*="fa-"] { background: #1E8A4C !important; }
        .login-aside__note { display: flex; align-items: center; gap: 14px; margin: 30px 0 0; max-width: 18rem; font-size: 14px; line-height: 1.4; color: #ffffff !important; }
        html body .login-aside__note i { flex: none; color: #FFFFFF !important; font-size: 30px; }

        /* Formulaire */
        .login-panel { padding: 40px 64px 44px; }
        .login-logo { display: block; width: 100%; max-width: 250px; height: auto; margin: 0 auto 18px; }
        .login-back { display: inline-flex; align-items: center; gap: 8px; font-size: 15px; font-weight: 500; color: #111111 !important; }
        .login-back i { color: #EB6E00 !important; }
        .login-back:hover { color: #B85600 !important; }
        .login-title { position: relative; margin: 22px 0 0; padding-bottom: 14px; font-family: 'Montserrat', sans-serif; font-size: clamp(34px, 2vw + 14px, 46px); font-weight: 800; letter-spacing: -.02em; line-height: 1.1; color: #00552F !important; }
        .login-title::after { content: none; position: absolute; left: 0; bottom: 0; width: 96px; height: 5px; border-radius: 5px; background: #EB6E00; }
        .login-subtitle { margin: 18px 0 26px; font-size: 17px; color: #333333; }
        .login-label { display: block; margin-bottom: 8px; font-size: 16px; font-weight: 700; color: #111111; }
        html:not(.dark) .login-input {
            width: 100%; height: 58px;
            padding: 0 16px 0 56px;
            background: #ffffff !important;
            border: 1.5px solid #C9CFCB !important;
            border-radius: 12px;
            font-size: 16px; color: #111111 !important;
            transition: border-color .15s ease, box-shadow .15s ease;
        }
        html:not(.dark) .login-input:hover { border-color: #EB6E00 !important; }
        html:not(.dark) .login-input:focus { outline: none; border: 2px solid #EB6E00 !important; box-shadow: 0 0 0 4px rgb(235 110 0 / .12) !important; }
        html:not(.dark) .login-input.is-invalid { border-color: #c0362c !important; }
        .login-input-icon { position: absolute; left: 18px; top: 0; bottom: 0; display: flex; align-items: center; pointer-events: none; }
        html body .login-input-icon i { color: #6B7280 !important; font-size: 20px; }
        html body .login-field:focus-within .login-input-icon i { color: #EB6E00 !important; }
        .login-eye {
            position: absolute; right: 8px; top: 50%; transform: translateY(-50%);
            width: 44px; height: 44px; border-radius: 10px;
            display: inline-flex; align-items: center; justify-content: center;
        }
        html body .login-eye i { color: #4B5563 !important; font-size: 21px; }
        .login-eye:hover { background: #F3F7F4; }
        .login-eye:focus-visible, .login-back:focus-visible, .login-link:focus-visible, .login-submit:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
        .login-check { width: 20px; height: 20px; accent-color: #EB6E00; }
        .login-link { color: #EB6E00 !important; }
        .login-link:hover { color: #B85600 !important; text-decoration: underline; text-underline-offset: 3px; }
        html body .login-link i { color: inherit !important; }
        .login-forgot { font-size: 15px; font-weight: 600; }
        .login-submit {
            width: 100%; height: 62px; border: 0; border-radius: 999px; cursor: pointer;
            display: inline-flex; align-items: center; justify-content: center; gap: 18px;
            background: linear-gradient(180deg, #F58A1F 0%, #EB6E00 55%, #D96200 100%) !important; color: #fff !important;
            font-size: 19px; font-weight: 800;
            box-shadow: 0 14px 26px -12px rgba(235,110,0,.85) !important;
            transition: filter .15s ease, transform .15s ease;
        }
        .login-submit:hover { filter: brightness(.94); transform: translateY(-1px); }
        html body .login-submit i { color: #fff !important; font-size: 18px; }
        .login-alert { margin-bottom: 18px; padding: 12px 14px; border-radius: 10px; border: 1px solid; border-left-width: 4px; display: flex; gap: 10px; font-size: 14px; }
        .login-alert--error { background: #fdeceb; border-color: #f5c2bd; border-left-color: #c0362c; color: #8a241c; }
        .login-alert--success { background: #E6F0EA; border-color: #C3DACD; border-left-color: #006B3F; color: #006B3F; }
        .login-signup {
            margin-top: 34px; padding-top: 26px; border-top: 2px solid #E3E6E4;
            display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px 14px;
            font-size: 16px; color: #4B5563;
        }
        .login-signup .login-link { font-size: 18px; font-weight: 800; display: inline-flex; align-items: center; gap: 12px; }

        /* Frise kente et silhouette d'Abidjan sous la carte */
        .login-decor { display: flex; align-items: flex-end; gap: 20px; margin: 22px 18px 0; }
        .login-decor img { display: block; height: auto; }
        .login-decor__kente { width: 41%; }
        .login-decor__skyline { width: 57%; margin-left: auto; }

        /* Avec l'image de fond d'admin (voile sombre), le cadre ressort sur la photo. */
        .login-bg .login-shell { box-shadow: 0 24px 60px rgb(14 59 42 / .45); }
        .login-bg .login-decor { display: none; }

        /* Motifs ivoiriens : trame légère autour de la carte (fond crème) */
        .login-stage > .ivm .ivm-g { opacity: .16 !important; }

        @media (max-width: 1180px) {
            .login-panel { padding: 36px 40px 40px; }
            .login-aside { padding: 46px 36px 104px 40px; }
        }
        @media (max-width: 1023px) {
            .login-wrap { max-width: 34rem; }
            .login-shell { grid-template-columns: minmax(0, 1fr); border-radius: 24px; }
            /* Petit écran : la photo devient un bandeau d'accueil, sans la liste. */
            .login-aside { min-height: 0; padding: 30px 28px 92px; background-position: 0 0, 0 0, 62% 35%; }
            .login-aside__txt { max-width: 62%; }
            .login-aside__kicker { font-size: 13px; padding-bottom: 10px; }
            .login-aside__kicker::after { width: 140px; height: 3px; }
            .login-aside__title { margin-top: 16px; font-size: 32px; }
            .login-aside__lead, .login-aside__list, .login-aside__note { display: none; }
            .login-decor { display: none; }
        }
        @media (max-width: 639px) {
            .login-panel { padding: 28px 20px 30px; }
            .login-logo { max-width: 240px; margin-bottom: 18px; }
            .login-aside { padding: 24px 20px 80px; }
            .login-aside__txt { max-width: 64%; }
            .login-aside__title { font-size: 26px; }
            .login-title { font-size: 32px; }
            .login-subtitle { font-size: 15px; }
            .login-forgot { font-size: 13.5px; }
            .login-submit { height: 56px; font-size: 17px; }
            .login-signup { font-size: 14.5px; }
            .login-signup .login-link { font-size: 16px; }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-803c04c8.css') }}?v={{ @filemtime(public_path('css/tw-803c04c8.css')) }}">
</head>
@php
    $loginBackgroundImage = \Illuminate\Support\Facades\Schema::hasTable('login_background_images')
        ? \App\Models\LoginBackgroundImage::query()->find(1)
        : null;
    $hasCustomLoginBg = $loginBackgroundImage && $loginBackgroundImage->isVisible();
@endphp
<body class="min-h-screen bg-green-950 flex flex-col">
    @unless($hasCustomLoginBg)
        @include('partials.page-background')
    @endunless

@include('partials.public-top-nav')

    <div class="login-stage flex-1 flex items-center justify-center px-4 py-10 sm:py-14 relative overflow-hidden {{ $hasCustomLoginBg ? 'login-bg' : '' }}"
        @if($hasCustomLoginBg)
            style="--login-bg-image: url('{{ $loginBackgroundImage->image_url }}');"
        @endif
    >
    @unless($hasCustomLoginBg)
        @include('partials.ivorian-motifs', ['culture' => 'national'])
    @endunless
    <div class="login-wrap">
    <div class="login-shell">

        {{-- Panneau de marque : ce que permet un compte (photos du site, composition de la maquette) --}}
        <aside class="login-aside">
            {{-- Abidjan de nuit dans la vague orange / blanc / vert (comme la maquette) --}}
            <svg class="login-aside__city" viewBox="0 0 600 260" preserveAspectRatio="xMaxYMax slice" aria-hidden="true" focusable="false">
                <defs><clipPath id="login-city-clip"><path d="M244 262 C 336 204, 448 136, 604 106 L604 262 Z"/></clipPath></defs>
                <image href="{{ asset('images/login/abidjan-nuit.jpg') }}" x="232" y="92" width="380" height="243" preserveAspectRatio="xMidYMid slice" clip-path="url(#login-city-clip)"/>
                <path d="M238 264 C 332 200, 446 130, 606 99" fill="none" stroke="#1E8A4C" stroke-width="12"/>
                <path d="M226 264 C 322 194, 440 120, 606 88" fill="none" stroke="#FFFFFF" stroke-width="6"/>
                <path d="M-6 262 L-6 238 C 110 262, 214 246, 300 200 C 386 152, 480 100, 606 74 L606 70 C 470 92, 376 140, 292 186 C 204 236, 104 250, -6 226 Z" fill="#EB6E00"/>
                <path d="M-6 250 C 104 272, 196 262, 280 226" fill="none" stroke="#FFFFFF" stroke-width="5"/>
                <path d="M-6 262 L-6 256 C 100 276, 190 268, 268 238 L 250 262 Z" fill="#EB6E00"/>
            </svg>
            <div class="login-aside__txt">
                <p class="login-aside__kicker">{{ __('Espace membres') }}</p>
                <h1 class="login-aside__title">{{ __('Bon retour') }}<br>@php($lgEnd = __('parmi nous.'))@php($lgCut = mb_strrpos($lgEnd, ' '))@if($lgCut !== false){{ mb_substr($lgEnd, 0, $lgCut) }} <em>{{ mb_substr($lgEnd, $lgCut + 1) }}</em>@else<em>{{ $lgEnd }}</em>@endif</h1>
                <p class="login-aside__lead">{{ __('Retrouvez vos réservations, vos échanges et vos adresses favorites en Côte d\'Ivoire.') }}</p>

                <ul class="login-aside__list">
                    <li><i class="fas fa-bed" aria-hidden="true"></i><span>{{ __('Réservez un hébergement et suivez vos acomptes') }}</span></li>
                    <li><i class="fas fa-right-left" aria-hidden="true"></i><span>{{ __('Échangez en toute sécurité avec les prestataires') }}</span></li>
                    <li><i class="far fa-heart" aria-hidden="true"></i><span>{{ __('Gardez vos lieux et événements favoris') }}</span></li>
                    <li><i class="fas fa-store" aria-hidden="true"></i><span>{{ __('Prestataire ? Gérez votre fiche et vos demandes') }}</span></li>
                </ul>
            </div>
            <p class="login-aside__note"><i class="fas fa-shield-halved" aria-hidden="true"></i><span>{{ __('Connexion sécurisée — vos données restent privées.') }}</span></p>
        </aside>

        {{-- Formulaire --}}
        <div class="login-panel">
            <a href="{{ route('home') }}" aria-label="{{ $siteBrand['site_name'] }} — {{ __('Accueil') }}">
                <img src="{{ asset('images/brand/logo-horizontal.png') }}" alt="{{ $siteBrand['site_name'] }}" class="login-logo" decoding="async">
            </a>
            <a href="{{ route('home') }}" class="login-back">
                <i class="fas fa-arrow-left" aria-hidden="true"></i> {{ __('Retour à l\'accueil') }}
            </a>

            <h2 class="login-title">{{ __('Connexion') }}</h2>
            <p class="login-subtitle">{{ __('Accédez à votre espace') }} {{ $siteBrand['site_name'] }}.</p>

            @if ($errors->any())
                <div class="login-alert login-alert--error" role="alert">
                    <i class="fas fa-circle-exclamation mt-0.5 shrink-0"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            @if (session('status'))
                <div class="login-alert login-alert--success" role="status">
                    <i class="fas fa-circle-check mt-0.5 shrink-0"></i>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
                @csrf

                {{-- Email --}}
                <div>
                    <label for="email" class="login-label">{{ __('Adresse e-mail') }}</label>
                    <div class="relative login-field">
                        <span class="login-input-icon"><i class="far fa-envelope" aria-hidden="true"></i></span>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            value="{{ old('email') }}"
                            required
                            autofocus
                            autocomplete="email"
                            placeholder="vous@exemple.ci"
                            class="login-input @error('email') is-invalid @enderror"
                        >
                    </div>
                </div>

                {{-- Password --}}
                <div>
                    <div class="flex items-center justify-between gap-3 mb-2">
                        <label for="password" class="login-label !mb-0">{{ __('Mot de passe') }}</label>
                        <a href="{{ route('password.request') }}" class="login-link login-forgot">{{ __('Mot de passe oublié ?') }}</a>
                    </div>
                    <div class="relative login-field">
                        <span class="login-input-icon"><i class="fas fa-lock" aria-hidden="true"></i></span>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="login-input pr-12"
                        >
                        <button type="button" class="login-eye" data-toggle-password="password" aria-label="{{ __('Afficher le mot de passe') }}" aria-pressed="false">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                {{-- Remember me --}}
                <label for="remember" class="inline-flex items-center gap-2.5 cursor-pointer select-none">
                    <input id="remember" name="remember" type="checkbox" class="login-check">
                    <span style="color:#111111; font-size:16px">{{ __('Se souvenir de moi') }}</span>
                </label>

                {{-- Submit --}}
                <button type="submit" class="login-submit">
                    {{ __('Se connecter') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            {{-- Pas encore de compte --}}
            <div class="login-signup">
                <span>{{ __('Pas encore de compte ?') }}</span>
                <button type="button" data-open-register-modal class="login-link">
                    {{ __('Créer un compte') }} <i class="fas fa-arrow-right" aria-hidden="true"></i>
                </button>
            </div>
        </div>
    </div>

    {{-- Frise kente et silhouette d'Abidjan (décor de la maquette) --}}
    <div class="login-decor" aria-hidden="true">
        <img src="{{ asset('images/login/frise-kente.png') }}" alt="" class="login-decor__kente" width="625" height="40" loading="lazy">
        <img src="{{ asset('images/login/silhouette-abidjan.png') }}" alt="" class="login-decor__skyline" width="760" height="92" loading="lazy">
    </div>
    </div>
    </div>

    <script>
        // Afficher / masquer le mot de passe (aucun effet sur l'envoi du formulaire).
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-toggle-password'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? {{ \Illuminate\Support\Js::from(__('Masquer le mot de passe')) }} : {{ \Illuminate\Support\Js::from(__('Afficher le mot de passe')) }});
                btn.querySelector('i').className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        });
    </script>

@include('partials.homepage-footer')
@include('partials.register-choice-modal')

</body>
</html>
