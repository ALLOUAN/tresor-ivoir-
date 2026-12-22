<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Cultures Ivoiriennes') }} — {{ $siteBrand['site_name'] ?? 'Trésors d\'Ivoire' }}</title>
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
        @include('partials.icon-styles')
    <style>
        body { font-family: 'Montserrat', sans-serif; }
        .font-serif { font-family: 'Montserrat', serif; }
        html:not(.dark) body { background:#C3DACD; color: #111111; }
        /* Image de fond configurable (back-office) du bandeau de la page Cultures. */
        .cultural-hero {
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }
        /* Image configurée : couleurs vraies, sans voile ni cadre — le titre se pose
           directement sur l'image (prévoir un visuel au centre clair). */
        .cultural-hero[style*="--cultural-hero-bg-image"] {
            background-image: var(--cultural-hero-bg-image, none);
        }
        /* Domaines en accordéon sur mobile et tablette (sur ordinateur : barre latérale, bouton masqué). */
        .dom-acc { display: none; }
        @media (max-width: 1023px) {
            .dom-acc { display: flex; align-items: center; gap: 12px; width: 100%; padding: 10px 14px 10px 10px; border: 1px solid #C3DACD; border-radius: 18px; background: #fff; color: #111111; font: inherit; text-align: left; cursor: pointer; box-shadow: 0 10px 24px -20px rgba(14,59,42,.5); }
            .dom-acc__ico { flex: none; width: 40px; height: 40px; border-radius: 12px; background: #EB6E00; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; }
            .dom-acc__ico .ico, .dom-acc__ico i { color: #fff; }
            .dom-acc__txt { flex: 1; min-width: 0; }
            .dom-acc__txt small { display: block; font-size: 11px; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; color: #557466; }
            .dom-acc__txt b { display: block; font-size: 15.5px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .dom-acc__count { flex: none; min-width: 28px; height: 26px; padding: 0 8px; border-radius: 999px; background: #E6F0EA; font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center; }
            .dom-acc__chev { flex: none; color: #B85600; transition: transform .2s ease; }
            .dom-acc[aria-expanded="true"] { border-color: #EB6E00; border-radius: 18px 18px 0 0; box-shadow: none; }
            .dom-acc[aria-expanded="true"] .dom-acc__chev { transform: rotate(180deg); }
            .dom-acc:focus-visible { outline: 3px solid #EB6E00; outline-offset: 2px; }
            /* Liste repliée par défaut ; dépliée : grille de pastilles sous le bouton, sans défilement horizontal. */
            .filter-aside .filter-row { display: none !important; }
            .filter-aside.is-open .filter-row { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; overflow: visible; margin: 0; padding: 12px; border: 1px solid #EB6E00; border-top: 0; border-radius: 0 0 18px 18px; background: #fff; }
            .filter-aside.is-open .filter-row > a { white-space: normal; justify-content: flex-start; min-width: 0; }
        }
        @media (max-width: 420px) { .filter-aside.is-open .filter-row { grid-template-columns: minmax(0, 1fr); } }
    </style>
    @include('partials.filter-sidebar')
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
</head>
<body class="bg-[#ffffff] text-white min-h-screen">
    @include('partials.page-background')

@include('partials.public-top-nav')

@php
    $culturalHeroImage = \Illuminate\Support\Facades\Schema::hasTable('cultural_hero_images')
        ? \App\Models\CulturalHeroImage::query()->find(1)
        : null;
@endphp

{{-- Hero --}}
<section class="hero-cultures relative py-20 overflow-hidden {{ ($culturalHeroImage && $culturalHeroImage->isVisible()) ? 'cultural-hero' : '' }}"
    @if($culturalHeroImage && $culturalHeroImage->isVisible())
        style="--cultural-hero-bg-image: url('{{ $culturalHeroImage->image_url }}');"
    @endif
>
    @unless($culturalHeroImage && $culturalHeroImage->isVisible())
        @include('partials.ivorian-motifs', ['culture' => 'cultures'])
    @endunless
    <div class="max-w-6xl mx-auto px-6 text-center relative z-10">
        <div class="ti-hero-card inline-block rounded-2xl px-6 py-8 sm:px-12 sm:py-10">
            <p class="text-orange-400 text-sm font-medium uppercase tracking-widest mb-3">{{ __('Patrimoine Vivant') }}</p>
            <h1 class="font-serif text-4xl md:text-5xl font-bold text-white mb-4">
                {{ __('Cultures Ivoiriennes') }}
            </h1>
            <p class="text-gray-200 text-xl max-w-2xl mx-auto">
                {{ __('Partez à la rencontre des peuples qui façonnent l\'identité culturelle de la Côte d\'Ivoire.') }}
            </p>
        </div>
    </div>
</section>

@include('partials.hero-separator', ['class' => 'mb-8', 'motif' => 'kente'])

{{-- Domaines culturels (barre latérale sur ordinateur, rangée défilante sur mobile) + grille des peuples --}}
<div class="filter-layout">
@if($domains->isNotEmpty())
<section class="filter-aside max-w-6xl mx-auto px-6 pb-8" aria-label="{{ __('Domaines culturels') }}">
    {{-- Mobile et tablette : accordéon (le domaine choisi est affiché, la liste se déplie au toucher). --}}
    <button type="button" class="dom-acc" data-dom-acc aria-expanded="false" aria-controls="domain-filter-row">
        <span class="dom-acc__ico" aria-hidden="true"><i class="fas fa-layer-group"></i></span>
        <span class="dom-acc__txt">
            <small>{{ __('Domaines culturels') }}</small>
            <b>{{ $domain?->name ?? __('Tous les peuples') }}</b>
        </span>
        <span class="dom-acc__count">{{ $domains->count() + 1 }}</span>
        <i class="fas fa-chevron-down dom-acc__chev" aria-hidden="true"></i>
    </button>
    <div class="filter-row flex flex-wrap gap-2 justify-center" id="domain-filter-row" data-filter-row>
        <p class="filter-title" data-sub="{{ __('Filtrer les peuples') }}">{{ __('Domaines culturels') }}</p>
        <a href="{{ route('cultural.peoples') }}"
            class="domain-filter-pill inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-medium transition
                {{ !request('domaine') ? 'bg-orange-500 text-black' : 'bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white border border-slate-700' }}">
            <i class="fas fa-globe text-xs"></i> {{ __('Tous les peuples') }}
        </a>
        @foreach($domains as $domainPill)
        <a href="{{ route('cultural.peoples', ['domaine' => $domainPill->slug]) }}"
            class="domain-filter-pill inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-medium transition border
                {{ request('domaine') === $domainPill->slug
                    ? 'bg-orange-500 text-black border-orange-500'
                    : 'bg-slate-800/60 text-slate-300 hover:bg-slate-700 hover:text-white border-slate-700' }}"
            style="{{ request('domaine') === $domainPill->slug || !$domainPill->color ? '' : 'border-color:'.$domainPill->color.'40' }}">
            @if($domainPill->icon)<i class="{{ $domainPill->icon }} text-xs" style="{{ ($domainPill->color && request('domaine') !== $domainPill->slug) ? 'color:'.$domainPill->color : '' }}"></i>@endif
            {{ $domainPill->name }}
        </a>
        @endforeach
    </div>
</section>
@endif

{{-- Grille peuples --}}
<section class="filter-main max-w-6xl mx-auto px-6 pb-20" id="peuples" style="scroll-margin-top: 90px">
    @if($domain)
    <p class="ti-people-count">
        <span>{{ $peoples->count() }} {{ $peoples->count() > 1 ? __('peuples liés') : __('peuple lié') }} {{ __('au domaine') }} <strong>{{ $domain->name }}</strong></span>
        <a href="{{ route('cultural.peoples') }}"><i class="fas fa-xmark"></i> {{ __('Retirer le filtre') }}</a>
    </p>
    @endif
    @if($peoples->isEmpty())
    <div class="text-center py-20 text-slate-500">
        <i class="fas fa-users text-5xl mb-4 block text-slate-700"></i>
        @if($domain)
        <p>{{ __('Aucun peuple lié au domaine «') }} {{ $domain->name }} {{ __('» pour le moment.') }}</p>
        <a href="{{ route('cultural.peoples') }}" class="text-orange-400 hover:text-orange-300 text-sm mt-2 inline-block">{{ __('Voir tous les peuples') }}</a>
        @else
        <p>{{ __('Aucun peuple disponible pour le moment.') }}</p>
        @endif
    </div>
    @else
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($peoplesPage as $people)
            @include('partials.people-card', ['people' => $people, 'headingTag' => 'h2'])
        @endforeach
    </div>
    @include('partials.simple-pager', ['paginator' => $peoplesPage, 'label' => __('Pagination des peuples')])
    @endif
</section>
</div>

<script>
// Accordéon des domaines (mobile et tablette) : ouvre / ferme la liste sous le bouton.
document.querySelector('[data-dom-acc]')?.addEventListener('click', function () {
    const open = this.getAttribute('aria-expanded') !== 'true';
    this.setAttribute('aria-expanded', open ? 'true' : 'false');
    this.closest('.filter-aside').classList.toggle('is-open', open);
});
</script>
@include('partials.homepage-footer')
</body>
</html>
