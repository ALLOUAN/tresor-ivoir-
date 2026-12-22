@extends('layouts.app')

@section('title', 'Bannières des sections — Accueil')
@section('page-title', 'Bannières des sections — Accueil')

@section('content')
<style>
    .sb-row { display: grid; grid-template-columns: 1fr; gap: .5rem; align-items: start; }
    @media (min-width: 768px) {
        .sb-row--3 { grid-template-columns: 200px 1fr 1fr; }
        .sb-row--2 { grid-template-columns: 200px 1fr; gap: .75rem; }
        .sb-label { padding-top: .5rem; }
        .sb-save { width: auto; }
    }
</style>
@include('admin.system.partials.administration-settings-tabs', ['active' => 'section-banners'])

@if(session('success'))
<div class="mb-5 px-4 py-3 bg-emerald-900/30 border border-emerald-800 text-emerald-300 text-sm rounded-xl flex items-center gap-2">
    <i class="fas fa-circle-check shrink-0"></i> {{ session('success') }}
</div>
@endif
@if($errors->any())
<div class="mb-5 px-4 py-3 bg-red-900/30 border border-red-800 text-red-300 text-sm rounded-xl">
    <ul class="list-disc list-inside space-y-0.5">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<p class="mb-5 text-sm text-slate-400">
    Chaque section de la page d'accueil a une photo en bandeau, à droite du titre. Ajoutez ici une bannière pour la remplacer. Les textes du bandeau (badge, titre, accroche, bouton) et le filigrane se modifient dans « Textes et filigrane du bandeau », sous chaque photo.
    Sans bannière (ou bannière désactivée), la photo par défaut est affichée.
    Format paysage conseillé : au moins 1600 × 600 px, sujet principal plutôt à droite (le côté gauche est fondu sous le titre).
</p>

<div class="space-y-6">
@foreach($banners as $key => $banner)
    @php
        $section = \App\Models\HomeSectionBanner::SECTIONS[$key];
        $visible = $banner->isVisible();
    @endphp
    <div class="bg-green-900 border border-slate-800 rounded-xl overflow-hidden shadow-lg shadow-green-950/20" id="banniere-{{ $key }}">
        <div class="px-5 py-4 bg-green-700 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-white font-semibold text-lg tracking-tight">{{ $section['label'] }}</h2>
                <p class="text-green-100/80 text-xs mt-0.5">Bandeau de la section « {{ $section['label'] }} » sur la page d'accueil.</p>
            </div>
            <a href="{{ route('home') }}#{{ $section['anchor'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-xs text-green-100 hover:text-white">
                <i class="fas fa-arrow-up-right-from-square"></i> Voir sur le site
            </a>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            {{-- État actuel --}}
            <div>
                <p class="text-xs text-slate-400 mb-2 uppercase tracking-wide">Affichée actuellement</p>
                <div class="rounded-xl border border-slate-800 bg-slate-800/30 overflow-hidden">
                    <img src="{{ $visible ? $banner->image_url : $banner->defaultUrl() }}" alt="" class="w-full h-48 object-cover bg-slate-900" loading="lazy">
                    <div class="p-3 flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $visible ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-slate-600/30 text-slate-300 border border-slate-600/40' }}">
                            {{ $visible ? 'Bannière personnalisée' : ($banner->image_url ? 'Bannière désactivée — photo par défaut' : 'Photo par défaut') }}
                        </span>
                        @if($banner->image_url)
                            <div class="flex items-center gap-2">
                                <form method="POST" action="{{ route('admin.administration.section-banners.toggle', $key) }}">
                                    @csrf @method('PATCH')
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-orange-500/90 hover:bg-orange-400 text-white text-xs font-medium transition">
                                        <i class="fas {{ $banner->is_active ? 'fa-eye-slash' : 'fa-eye' }}"></i>
                                        {{ $banner->is_active ? 'Désactiver' : 'Activer' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.administration.section-banners.destroy', $key) }}" onsubmit="return confirm('Supprimer cette bannière ? La photo par défaut sera affichée.');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-700/90 hover:bg-red-600 text-white text-xs font-medium transition">
                                        <i class="fas fa-trash-can"></i> Supprimer
                                    </button>
                                </form>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Ajout / remplacement --}}
            <div>
                <p class="text-xs text-slate-400 mb-2 uppercase tracking-wide">{{ $banner->image_url ? 'Remplacer la bannière' : 'Ajouter une bannière' }}</p>
                <form method="POST" action="{{ route('admin.administration.section-banners.update', $key) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <label class="flex flex-col items-center justify-center border-2 border-dashed border-slate-700 hover:border-orange-500/50 rounded-xl p-5 cursor-pointer transition group">
                        <i class="fas fa-cloud-arrow-up text-2xl text-slate-600 group-hover:text-orange-400/70 mb-2 transition"></i>
                        <span class="text-slate-500 text-xs group-hover:text-slate-300 transition">Cliquez pour choisir une image (JPG, PNG, WebP — 5 Mo max)</span>
                        <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" class="hidden"
                               onchange="const p=document.getElementById('preview_{{ $key }}');const r=new FileReader();r.onload=e=>{p.src=e.target.result;p.classList.remove('hidden');};r.readAsDataURL(this.files[0])">
                    </label>
                    <img id="preview_{{ $key }}" src="" alt="" class="w-full h-40 object-cover rounded-lg border border-slate-700 bg-slate-900 hidden">

                    <label class="flex items-center gap-2.5 cursor-pointer group">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" {{ $banner->is_active ? 'checked' : '' }}
                               class="rounded border-slate-600 bg-slate-800 text-orange-500">
                        <span class="text-sm text-slate-300 group-hover:text-white transition">Afficher la bannière sur le site</span>
                    </label>

                    <button type="submit" class="w-full px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-black font-bold text-sm rounded-xl transition flex items-center justify-center gap-2">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </form>
            </div>
        </div>

        {{-- Textes et filigrane --}}
        @php
            $tFields = \App\Models\HomeSectionBanner::textFieldsFor($key);
            $tDefaults = \App\Models\HomeSectionBanner::DEFAULT_TEXTS[$key] ?? [];
            $tValues = $banner->texts ?? [];
        @endphp
        <details class="border-t border-slate-800" @if($errors->any() && old('_section') === $key) open @endif>
            <summary class="px-6 py-4 cursor-pointer text-sm font-semibold text-white hover:text-orange-300 flex items-center gap-2">
                <i class="fas fa-pen-to-square text-orange-400"></i> Textes et filigrane du bandeau
                @if($tValues || $banner->watermark_url)<span class="ml-2 px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">Personnalisés</span>@endif
            </summary>
            <form method="POST" action="{{ route('admin.administration.section-banners.texts', $key) }}" enctype="multipart/form-data" class="px-6 pb-6 space-y-5">
                @csrf
                @method('PUT')
                <input type="hidden" name="_section" value="{{ $key }}">
                <p class="text-xs text-slate-400">Laissez un champ vide pour garder le texte par défaut (affiché en gris). Sans texte anglais, la version anglaise du site garde sa traduction par défaut.</p>

                <div class="grid grid-cols-1 gap-4">
                    @foreach($tFields as $field => [$fLabel, $fMax])
                        @php $def = array_key_exists($field, $tDefaults) ? ($tDefaults[$field] ?? 'Texte automatique (calculé par la page)') : null; @endphp
                        <div class="sb-row sb-row--3">
                            <span class="sb-label text-sm text-slate-300">{{ $fLabel }}</span>
                            <label class="block">
                                <span class="sr-only">{{ $fLabel }} — français</span>
                                <input type="text" name="texts[{{ $field }}][fr]" maxlength="{{ $fMax }}" value="{{ old('texts.'.$field.'.fr', $tValues[$field]['fr'] ?? '') }}" placeholder="{{ $def ? 'FR : '.$def : 'Français' }}"
                                       class="w-full rounded-lg bg-slate-800 border border-slate-700 text-white text-sm px-3 py-2 placeholder-slate-500 focus:border-orange-500 focus:ring-orange-500">
                            </label>
                            <label class="block">
                                <span class="sr-only">{{ $fLabel }} — anglais</span>
                                <input type="text" name="texts[{{ $field }}][en]" maxlength="{{ $fMax }}" value="{{ old('texts.'.$field.'.en', $tValues[$field]['en'] ?? '') }}" placeholder="EN : traduction par défaut"
                                       class="w-full rounded-lg bg-slate-800 border border-slate-700 text-white text-sm px-3 py-2 placeholder-slate-500 focus:border-orange-500 focus:ring-orange-500">
                            </label>
                        </div>
                    @endforeach
                </div>

                <div class="sb-row sb-row--2 pt-2 border-t border-slate-800">
                    <span class="sb-label text-sm text-slate-300">Filigrane (image en transparence dans la carte du titre)</span>
                    <div class="flex flex-wrap items-center gap-4">
                        <img src="{{ \App\Models\HomeSectionBanner::watermarkFor($key) }}" alt="" class="h-20 w-20 object-contain rounded-lg p-1" style="background:rgba(255,255,255,.9)">
                        <div class="space-y-2">
                            <input type="file" name="watermark_file" accept="image/png,image/webp,image/jpeg" class="block text-xs text-slate-300 file:mr-3 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:bg-slate-700 file:text-white">
                            <p class="text-xs text-slate-500">PNG ou WebP à fond transparent conseillé, 2 Mo max.</p>
                            @if($banner->watermark_url)
                                <label class="flex items-center gap-2 text-xs text-slate-300"><input type="checkbox" name="watermark_reset" value="1" class="rounded border-slate-600 bg-slate-800 text-orange-500"> Revenir au filigrane par défaut</label>
                            @endif
                        </div>
                    </div>
                </div>

                <button type="submit" class="sb-save w-full px-6 py-2.5 bg-orange-500 hover:bg-orange-600 text-black font-bold text-sm rounded-xl transition inline-flex items-center justify-center gap-2">
                    <i class="fas fa-save"></i> Enregistrer les textes
                </button>
            </form>
        </details>
    </div>
@endforeach
</div>

@endsection
