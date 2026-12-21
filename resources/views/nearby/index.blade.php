<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" id="html-root" class="overflow-x-hidden">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Autour de moi') }} — {{ $siteBrand['site_name'] }}</title>
    @include('partials.share-meta', ['title' => __('Autour de moi'), 'description' => __('Ce qui est ouvert près de vous en ce moment : restaurants, hôtels, sites, loisirs et transports vérifiés.')])
    @include('partials.theme-init')
    @include('partials.theme-light-bridge')
    @include('partials.icon-styles')
    <style>
        body { font-family: 'Montserrat', sans-serif; background: #FCFAF6; color: #111111; }
        .font-serif { font-family: 'Montserrat', serif; }
    </style>
    <link rel="stylesheet" href="{{ asset('css/tw-99914b93.css') }}?v={{ @filemtime(public_path('css/tw-99914b93.css')) }}">
</head>
<body class="text-[#0E3B2A]">
    @include('partials.page-background')
    @include('partials.public-top-nav')

    {{-- Interface « Autour de moi » (liste + carte), partagée avec l'accueil. --}}
    @include('partials.nearby-explorer', ['cities' => $cities])

    @include('partials.homepage-footer')
</body>
</html>
