@extends('layouts.app')

@section('title', isset($article) ? ('Modifier — '.$article->title_fr) : 'Nouvel article')
@section('page-title', isset($article) ? 'Modifier l\'article' : 'Nouvel article')

@section('header-actions')
<div class="flex items-center gap-2">
    <button type="button" onclick="openArticlePreviewModal()"
            class="inline-flex items-center gap-1.5 px-3 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs rounded-lg transition">
        <i class="fas fa-eye"></i> Prévisualiser
    </button>
    <a href="{{ route('editor.articles.index') }}"
       class="inline-flex items-center gap-1.5 px-4 py-2 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs rounded-lg transition">
        <i class="fas fa-arrow-left"></i> Retour
    </a>
</div>
@endsection

@section('content')
@php
    $isEdit = isset($article);
@endphp

<form method="POST" action="{{ $isEdit ? route('editor.articles.update', $article) : route('editor.articles.store') }}" id="articleForm" enctype="multipart/form-data">
@csrf
@if($isEdit)
@method('PUT')
@endif

@include('partials.ai-writing-tools', ['aiWriting' => ['actions' => [
    ['id' => 'sum_fr', 'label' => 'Résumé (FR)', 'icon' => 'fa-align-left', 'action' => 'summary', 'lang' => 'fr', 'payload' => ['title' => 'title_fr', 'content' => 'content_fr'], 'apply' => ['text' => ['excerpt_fr', 'Résumé (FR)']]],
    ['id' => 'seo_fr', 'label' => 'SEO (FR)', 'icon' => 'fa-magnifying-glass', 'action' => 'seo', 'lang' => 'fr', 'payload' => ['title' => 'title_fr', 'content' => 'content_fr'], 'apply' => ['meta_title' => ['meta_title_fr', 'Titre SEO (FR)'], 'meta_desc' => ['meta_desc_fr', 'Description SEO (FR)']]],
    ['id' => 'tit_fr', 'label' => 'Titres alternatifs (FR)', 'icon' => 'fa-heading', 'action' => 'titles', 'lang' => 'fr', 'payload' => ['title' => 'title_fr', 'content' => 'content_fr'], 'apply' => ['titles' => 'title_fr']],
    ['id' => 'sum_en', 'label' => 'Summary (EN)', 'icon' => 'fa-align-left', 'action' => 'summary', 'lang' => 'en', 'payload' => ['title' => 'title_en', 'content' => 'content_en'], 'apply' => ['text' => ['excerpt_en', 'Summary (EN)']]],
    ['id' => 'seo_en', 'label' => 'SEO (EN)', 'icon' => 'fa-magnifying-glass', 'action' => 'seo', 'lang' => 'en', 'payload' => ['title' => 'title_en', 'content' => 'content_en'], 'apply' => ['meta_title' => ['meta_title_en', 'SEO title (EN)'], 'meta_desc' => ['meta_desc_en', 'SEO description (EN)']]],
    ['id' => 'tr_fr_en', 'label' => 'Traduire FR → EN', 'icon' => 'fa-language', 'action' => 'translate', 'from' => 'fr', 'to' => 'en', 'map' => [
        'title' => ['title_fr', 'title_en', 'Titre'], 'excerpt' => ['excerpt_fr', 'excerpt_en', 'Résumé'], 'content' => ['content_fr', 'content_en', 'Contenu'],
        'meta_title' => ['meta_title_fr', 'meta_title_en', 'Titre SEO'], 'meta_desc' => ['meta_desc_fr', 'meta_desc_en', 'Description SEO']]],
    ['id' => 'tr_en_fr', 'label' => 'Traduire EN → FR', 'icon' => 'fa-language', 'action' => 'translate', 'from' => 'en', 'to' => 'fr', 'map' => [
        'title' => ['title_en', 'title_fr', 'Titre'], 'excerpt' => ['excerpt_en', 'excerpt_fr', 'Résumé'], 'content' => ['content_en', 'content_fr', 'Contenu'],
        'meta_title' => ['meta_title_en', 'meta_title_fr', 'Titre SEO'], 'meta_desc' => ['meta_desc_en', 'meta_desc_fr', 'Description SEO']]],
]]])
{{-- Lang tabs --}}
<div class="flex items-center gap-1 mb-6 bg-green-900/50 border border-slate-800 rounded-xl p-1 w-fit">
    <button type="button" onclick="switchLang('fr')" id="tab-fr"
        class="px-4 py-2 rounded-lg text-xs font-medium transition lang-tab bg-slate-700 text-white">
        🇫🇷 Français
    </button>
    <button type="button" onclick="switchLang('en')" id="tab-en"
        class="px-4 py-2 rounded-lg text-xs font-medium transition lang-tab text-slate-400 hover:text-white hover:bg-slate-800">
        🇬🇧 English
    </button>
</div>

<div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6">

    {{-- ── Main content ────────────────────────────────────────── --}}
    <div class="space-y-5">

        {{-- FR panel --}}
        <div id="panel-fr" class="space-y-5">
            {{-- Title FR --}}
            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <label class="block text-xs text-slate-400 font-medium mb-2 uppercase tracking-wider">Titre (FR) <span class="text-red-400">*</span></label>
                <input type="text" name="title_fr" id="title_fr" value="{{ old('title_fr', $article->title_fr ?? null) }}"
                    placeholder="Ex: Les palais royaux d'Abomey…"
                    class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-3 text-white text-base outline-none transition placeholder-slate-600"
                    oninput="autoSlug(this.value, 'slug_fr')">
                @error('title_fr') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Slug FR --}}
            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <label class="block text-xs text-slate-400 font-medium mb-2 uppercase tracking-wider">Slug FR</label>
                <div class="flex items-center gap-2">
                    <span class="text-slate-600 text-xs shrink-0">/articles/</span>
                    <input type="text" name="slug_fr" id="slug_fr" value="{{ old('slug_fr', $article->slug_fr ?? null) }}"
                        placeholder="titre-de-l-article"
                        class="flex-1 bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-2.5 text-slate-300 text-sm outline-none transition placeholder-slate-600 font-mono">
                </div>
                @error('slug_fr') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Excerpt FR --}}
            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <label class="block text-xs text-slate-400 font-medium mb-2 uppercase tracking-wider">Résumé (FR)</label>
                <textarea name="excerpt_fr" id="excerpt_fr" rows="3" placeholder="Un court résumé accrocheur…"
                    class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-3 text-slate-300 text-sm outline-none transition placeholder-slate-600 resize-y">{{ old('excerpt_fr', $article->excerpt_fr ?? null) }}</textarea>
                @error('excerpt_fr') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Content FR --}}
            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs text-slate-400 font-medium uppercase tracking-wider">Contenu (FR)</label>
                    <span id="wordCount-fr" class="text-slate-600 text-xs">0 mots</span>
                </div>
                <textarea name="content_fr" id="content_fr" rows="20"
                    placeholder="Rédigez votre article ici…"
                    class="rich-editor w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-3 text-slate-300 text-sm outline-none transition placeholder-slate-600 resize-y leading-relaxed">{{ old('content_fr', $article->content_fr ?? null) }}</textarea>
                @error('content_fr') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- SEO FR --}}
            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                    <i class="fas fa-magnifying-glass text-orange-500/60"></i> SEO (FR)
                </h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-slate-500 mb-1.5">Titre SEO</label>
                        <input type="text" name="meta_title_fr" value="{{ old('meta_title_fr', $article->meta_title_fr ?? null) }}"
                            placeholder="Laissez vide pour utiliser le titre principal"
                            class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-2.5 text-slate-300 text-sm outline-none transition placeholder-slate-600">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 mb-1.5">Méta description</label>
                        <textarea name="meta_desc_fr" rows="2" placeholder="Description pour les moteurs de recherche (max 160 car.)…"
                            class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-2.5 text-slate-300 text-sm outline-none transition placeholder-slate-600 resize-none">{{ old('meta_desc_fr', $article->meta_desc_fr ?? null) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        {{-- EN panel --}}
        <div id="panel-en" class="space-y-5 hidden">
            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <label class="block text-xs text-slate-400 font-medium mb-2 uppercase tracking-wider">Title (EN)</label>
                <input type="text" name="title_en" value="{{ old('title_en', $article->title_en ?? null) }}"
                    placeholder="e.g. The Royal Palaces of Abomey…"
                    class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-3 text-white text-base outline-none transition placeholder-slate-600"
                    oninput="autoSlug(this.value, 'slug_en')">
            </div>

            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <label class="block text-xs text-slate-400 font-medium mb-2 uppercase tracking-wider">Slug EN</label>
                <div class="flex items-center gap-2">
                    <span class="text-slate-600 text-xs shrink-0">/articles/</span>
                    <input type="text" name="slug_en" id="slug_en" value="{{ old('slug_en', $article->slug_en ?? null) }}"
                        placeholder="article-title"
                        class="flex-1 bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-2.5 text-slate-300 text-sm outline-none transition placeholder-slate-600 font-mono">
                </div>
            </div>

            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <label class="block text-xs text-slate-400 font-medium mb-2 uppercase tracking-wider">Excerpt (EN)</label>
                <textarea name="excerpt_en" rows="3" placeholder="A short catchy summary…"
                    class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-3 text-slate-300 text-sm outline-none transition placeholder-slate-600 resize-y">{{ old('excerpt_en', $article->excerpt_en ?? null) }}</textarea>
            </div>

            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs text-slate-400 font-medium uppercase tracking-wider">Content (EN)</label>
                    <span id="wordCount-en" class="text-slate-600 text-xs">0 words</span>
                </div>
                <textarea name="content_en" id="content_en" rows="20"
                    placeholder="Write your article here…"
                    class="rich-editor w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-3 text-slate-300 text-sm outline-none transition placeholder-slate-600 resize-y leading-relaxed">{{ old('content_en', $article->content_en ?? null) }}</textarea>
            </div>

            <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
                <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                    <i class="fas fa-magnifying-glass text-orange-500/60"></i> SEO (EN)
                </h3>
                <div class="space-y-3">
                    <div>
                        <label class="block text-xs text-slate-500 mb-1.5">SEO Title</label>
                        <input type="text" name="meta_title_en" value="{{ old('meta_title_en', $article->meta_title_en ?? null) }}"
                            placeholder="Leave empty to use main title"
                            class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-2.5 text-slate-300 text-sm outline-none transition placeholder-slate-600">
                    </div>
                    <div>
                        <label class="block text-xs text-slate-500 mb-1.5">Meta description</label>
                        <textarea name="meta_desc_en" rows="2" placeholder="Description for search engines (max 160 chars)…"
                            class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-4 py-2.5 text-slate-300 text-sm outline-none transition placeholder-slate-600 resize-none">{{ old('meta_desc_en', $article->meta_desc_en ?? null) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

    </div>{{-- /main --}}

    {{-- ── Sidebar ─────────────────────────────────────────────── --}}
    <div class="space-y-5">

        {{-- Publish --}}
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
            <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fas fa-paper-plane text-orange-500/60"></i> Publication
            </h3>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs text-slate-500 mb-1.5">Statut</label>
                    <select name="status"
                        class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-3 py-2.5 text-slate-300 text-sm outline-none transition">
                        <option value="draft" {{ old('status', $article->status ?? 'draft')==='draft' ? 'selected':'' }}>Brouillon</option>
                        <option value="review" {{ old('status', $article->status ?? null)==='review' ? 'selected':'' }}>Soumettre pour révision</option>
                        @if(auth()->user()->isAdmin())
                        <option value="published" {{ old('status', $article->status ?? null)==='published' ? 'selected':'' }}>Publier directement</option>
                        <option value="archived" {{ old('status', $article->status ?? null)==='archived' ? 'selected':'' }}>Archiver</option>
                        @endif
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1.5">Mode de publication</label>
                    <select name="publication_mode" id="publication_mode"
                        class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-3 py-2.5 text-slate-300 text-sm outline-none transition"
                        onchange="togglePublicationMode()">
                        <option value="now" {{ old('publication_mode', (($article->scheduled_at ?? null) ? 'schedule' : 'now')) === 'now' ? 'selected' : '' }}>Publier / soumettre maintenant</option>
                        <option value="schedule" {{ old('publication_mode', (($article->scheduled_at ?? null) ? 'schedule' : 'now')) === 'schedule' ? 'selected' : '' }}>Planifier la publication</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1.5">Date de publication</label>
                    <input type="datetime-local" name="published_at" value="{{ old('published_at', isset($article) && $article->published_at ? $article->published_at->format('Y-m-d\TH:i') : null) }}"
                        class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-3 py-2.5 text-slate-300 text-sm outline-none transition">
                </div>
                <div id="scheduled_at_group">
                    <label class="block text-xs text-slate-500 mb-1.5">Publication planifiée</label>
                    <input type="datetime-local" name="scheduled_at" value="{{ old('scheduled_at', isset($article) && $article->scheduled_at ? $article->scheduled_at->format('Y-m-d\TH:i') : null) }}"
                        class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-3 py-2.5 text-slate-300 text-sm outline-none transition">
                    @error('scheduled_at') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="flex gap-2 mt-5">
                <button type="submit" name="status" value="draft"
                    class="flex-1 px-3 py-2 bg-slate-700 hover:bg-slate-600 text-slate-200 text-xs font-medium rounded-lg transition">
                    <i class="fas fa-floppy-disk mr-1"></i> {{ $isEdit ? 'Enregistrer' : 'Brouillon' }}
                </button>
                <button type="submit" name="status" value="review"
                    class="flex-1 px-3 py-2 bg-orange-500 hover:bg-orange-600 text-black text-xs font-semibold rounded-lg transition">
                    <i class="fas fa-paper-plane mr-1"></i> {{ $isEdit ? 'Mettre à jour' : 'Soumettre' }}
                </button>
            </div>
            <p id="autosaveStatus" class="text-xs text-slate-600 mt-2 min-h-[1.25rem]" aria-live="polite"></p>
            <button type="button" class="text-[11px] text-slate-500 hover:text-orange-400/90 mt-1 underline"
                    onclick="try { localStorage.removeItem('tresor_editor_article_draft_v1'); document.getElementById('autosaveStatus').textContent='Brouillon local effacé'; } catch(e) {}">
                Effacer le brouillon local
            </button>
        </div>

        {{-- Category --}}
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
            <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fas fa-folder text-orange-500/60"></i> Rubrique <span class="text-red-400">*</span>
            </h3>
            <select name="category_id"
                class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-3 py-2.5 text-slate-300 text-sm outline-none transition">
                <option value="">— Choisir une rubrique —</option>
                @foreach($categories as $cat)
                <option value="{{ $cat->id }}" {{ old('category_id', $article->category_id ?? null) == $cat->id ? 'selected' : '' }}>
                    {{ $cat->name_fr }}
                </option>
                @endforeach
            </select>
            @error('category_id') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>

        {{-- Uploaders --}}
        @if(($uploaders ?? collect())->isNotEmpty())
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
            <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fas fa-users text-orange-500/60"></i> Uploader(s) associé(s)
            </h3>
            <p class="text-[11px] text-slate-600 mb-3">Sélectionnez un ou plusieurs comptes associés à cette publication.</p>
            @php $selectedUploaders = old('uploader_ids', $selectedUploaderIds ?? []); @endphp
            <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                @foreach($uploaders as $uploader)
                <label class="flex items-center justify-between gap-2 rounded-lg border border-slate-800 bg-slate-800/30 px-3 py-2 cursor-pointer hover:border-slate-700 transition">
                    <span class="text-xs text-slate-300 truncate">{{ $uploader->full_name }} <span class="text-slate-500">({{ $uploader->role }})</span></span>
                    <input type="checkbox" name="uploader_ids[]" value="{{ $uploader->id }}"
                        {{ in_array($uploader->id, $selectedUploaders) ? 'checked' : '' }}
                        class="w-3.5 h-3.5 accent-orange-500 rounded">
                </label>
                @endforeach
            </div>
            @error('uploader_ids') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            @error('uploader_ids.*') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
        </div>
        @endif

        {{-- Cover --}}
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
            <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fas fa-image text-orange-500/60"></i> Image de couverture
            </h3>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs text-slate-500 mb-1.5">{{ isset($article) && !empty($article->cover_url) ? 'Remplacer l\'image' : 'Importer une image' }}</label>
                    <input type="file" name="cover_image" id="cover_image" accept="image/jpeg,image/png,image/webp"
                        class="w-full bg-slate-800 border border-slate-700 file:border-0 file:bg-slate-700 file:text-slate-300 file:px-3 file:py-2 file:mr-3 rounded-lg px-3 py-2 text-slate-400 text-xs outline-none transition">
                    <p class="text-[11px] text-slate-600 mt-1">JPG, PNG ou WEBP (max 10 Mo). Sans nouveau fichier, l'image actuelle est conservée.</p>
                    @error('cover_image') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                </div>
                <div id="coverPreview" class="{{ isset($article) && !empty($article->cover_url) ? '' : 'hidden' }} rounded-lg overflow-hidden h-32 bg-slate-800">
                    <img id="coverImg" src="{{ $article->cover_url ?? '' }}" alt="" class="w-full h-full object-cover">
                </div>
                <div>
                    <label class="block text-xs text-slate-500 mb-1.5">Texte alternatif</label>
                    <input type="text" name="cover_alt" value="{{ old('cover_alt', $article->cover_alt ?? null) }}"
                        placeholder="Description de l'image…"
                        class="w-full bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-3 py-2.5 text-slate-300 text-sm outline-none transition placeholder-slate-600">
                </div>
            </div>
        </div>

        {{-- Gallery images --}}
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
            <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fas fa-images text-orange-500/60"></i> Galerie associée à l'article
            </h3>
            @if(($galleryImages ?? collect())->isNotEmpty())
            <div class="grid grid-cols-2 gap-3 mb-4">
                @foreach($galleryImages as $media)
                <label class="group relative rounded-lg overflow-hidden border border-slate-800 cursor-pointer">
                    <img src="{{ $media->url }}" alt="{{ $media->alt_text ?: ($article->title_fr ?? '') }}" class="w-full h-24 object-cover group-hover:opacity-80 transition">
                    <span class="absolute inset-x-0 bottom-0 bg-green-950/70 text-[10px] text-white px-2 py-1 truncate">{{ $media->original_name }}</span>
                    <span class="absolute top-1.5 right-1.5 inline-flex items-center gap-1 rounded-full bg-rose-500/90 px-2 py-0.5 text-[10px] font-semibold text-white">
                        <input type="checkbox" name="remove_media_ids[]" value="{{ $media->id }}" class="accent-rose-400 w-3 h-3">
                        Suppr.
                    </span>
                </label>
                @endforeach
            </div>
            <p class="text-[11px] text-slate-500 mb-3">Cochez “Suppr.” sur les images à retirer, puis enregistrez.</p>
            @endif
            <div>
                <label class="block text-xs text-slate-500 mb-1.5">Ajouter plusieurs images</label>
                <input type="file" name="article_images[]" id="article_images" multiple accept="image/jpeg,image/png,image/webp"
                    class="w-full bg-slate-800 border border-slate-700 file:border-0 file:bg-slate-700 file:text-slate-300 file:px-3 file:py-2 file:mr-3 rounded-lg px-3 py-2 text-slate-400 text-xs outline-none transition">
                <p class="text-[11px] text-slate-600 mt-1">Jusqu'à 20 images (JPG, PNG, WEBP), 10 Mo max par fichier.</p>
                @error('article_images') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                @error('article_images.*') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                @error('remove_media_ids') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
                @error('remove_media_ids.*') <p class="text-red-400 text-xs mt-1">{{ $message }}</p> @enderror
            </div>
            <div id="articleImagesPreview" class="hidden mt-3">
                <p class="text-[11px] text-slate-500 mb-2">Aperçu des nouvelles images</p>
                <div id="articleImagesPreviewGrid" class="grid grid-cols-2 gap-2"></div>
            </div>
        </div>

        {{-- Tags --}}
        @if($tags->isNotEmpty())
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
            <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fas fa-tags text-orange-500/60"></i> Tags
            </h3>
            @php $selectedTags = old('tags', $selectedTags ?? []); @endphp
            <div class="flex flex-wrap gap-2 max-h-48 overflow-y-auto pr-1">
                @foreach($tags as $tag)
                <label class="flex items-center gap-1.5 cursor-pointer group">
                    <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                        {{ in_array($tag->id, $selectedTags) ? 'checked' : '' }}
                        class="w-3.5 h-3.5 accent-orange-500 rounded">
                    <span class="text-slate-400 text-xs group-hover:text-white transition">{{ $tag->name_fr }}</span>
                </label>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Mise en une --}}
        @php $currentFeaturedPosition = (int) old('featured_position', $article->featured_position ?? 1); @endphp
        {{-- Styles propres à ces deux encadrés : couleurs explicites de la charte, pour ne pas
             dépendre de la conversion des classes sombres (slate / amber) du reste du formulaire. --}}
        <style>
            .apx-card { background:#fff; border:1px solid #E3ECE7; border-radius:14px; padding:18px; }
            .apx-head { display:flex; align-items:center; gap:12px; margin-bottom:16px; }
            .apx-ico { width:34px; height:34px; flex:none; border-radius:10px; background:#E8F4EE; color:#006B3F; display:grid; place-items:center; font-size:14px; }
            .apx-title { margin:0; font-size:14px; font-weight:700; color:#111111; line-height:1.2; }
            .apx-sub { margin:2px 0 0; font-size:12px; color:#6B7F75; line-height:1.3; }
            .apx-row { display:flex; align-items:center; justify-content:space-between; gap:14px; cursor:pointer; padding:12px 0; }
            .apx-row + .apx-row { border-top:1px solid #EEF3F0; }
            .apx-row:first-of-type { padding-top:0; }
            .apx-label { margin:0; font-size:13.5px; font-weight:600; color:#111111; }
            .apx-hint { margin:2px 0 0; font-size:12px; color:#6B7F75; line-height:1.35; }
            .apx-switch { position:relative; flex:none; width:42px; height:24px; }
            .apx-switch input { position:absolute; opacity:0; width:100%; height:100%; margin:0; cursor:pointer; }
            .apx-track { position:absolute; inset:0; border-radius:999px; background:#CFDAD4; transition:background .2s; pointer-events:none; }
            .apx-track::after { content:''; position:absolute; top:3px; left:3px; width:18px; height:18px; border-radius:50%; background:#fff; box-shadow:0 1px 3px rgba(14,59,42,.25); transition:transform .2s; }
            .apx-switch input:checked + .apx-track { background:#006B3F; }
            .apx-switch input:checked + .apx-track::after { transform:translateX(18px); }
            .apx-switch input:focus-visible + .apx-track { outline:2px solid #EB6E00; outline-offset:2px; }
            .apx-pos { margin-top:0; padding-top:14px; border-top:1px solid #EEF3F0; }
            .apx-pos-label { display:flex; align-items:baseline; justify-content:space-between; margin-bottom:8px; font-size:12px; font-weight:700; color:#111111; }
            .apx-pos-label span { font-weight:500; color:#6B7F75; }
            .apx-pos-grid { display:grid; grid-template-columns:repeat(5,1fr); gap:6px; }
            .apx-pos-grid label { cursor:pointer; }
            .apx-pos-grid input { position:absolute; opacity:0; pointer-events:none; }
            .apx-pos-btn { height:40px; display:flex; flex-direction:column; align-items:center; justify-content:center; border:1.5px solid #D5E2DB; border-radius:10px; background:#fff; color:#111111; font-size:14px; font-weight:700; transition:all .15s; }
            .apx-pos-btn small { font-size:9px; font-weight:600; line-height:1; margin-top:2px; color:#6B7F75; }
            .apx-pos-grid label:hover .apx-pos-btn { border-color:#006B3F; }
            .apx-pos-grid input:checked + .apx-pos-btn { background:#006B3F; border-color:#006B3F; color:#fff; }
            .apx-pos-grid input:checked + .apx-pos-btn small { color:#fff; }
            .apx-pos-grid input:focus-visible + .apx-pos-btn { outline:2px solid #EB6E00; outline-offset:2px; }
            .apx-field { margin-top:12px; }
            .apx-field label { display:block; margin-bottom:6px; font-size:12px; font-weight:700; color:#111111; }
            .apx-field label span { color:#D93025; }
            .apx-select { width:100%; border:1.5px solid #D5E2DB; border-radius:10px; background:#fff; color:#111111; font-size:13.5px; padding:9px 12px; outline:none; }
            .apx-select:focus { border-color:#006B3F; }
            .apx-error { margin:6px 0 0; font-size:12px; color:#D93025; }
        </style>
        <div class="apx-card">
            <div class="apx-head">
                <span class="apx-ico"><i class="fas fa-star"></i></span>
                <div>
                    <p class="apx-title">Mise en une</p>
                    <p class="apx-sub">Section vedette de l'accueil</p>
                </div>
            </div>
            <label class="apx-row">
                <div>
                    <p class="apx-label">Article à la une</p>
                    <p class="apx-hint">Affiché dans la section vedette</p>
                </div>
                <span class="apx-switch">
                    <input type="hidden" name="is_featured" value="0">
                    <input type="checkbox" name="is_featured" value="1" id="is_featured_toggle" {{ old('is_featured', $article->is_featured ?? false) ? 'checked':'' }}>
                    <span class="apx-track"></span>
                </span>
            </label>

            <div id="featured_position_group" class="apx-pos {{ old('is_featured', $article->is_featured ?? false) ? '' : 'hidden' }}">
                <p class="apx-pos-label">Position <span>1 = article principal</span></p>
                <div class="apx-pos-grid">
                    @foreach(range(1, 5) as $pos)
                    <label>
                        <input type="radio" name="featured_position" value="{{ $pos }}" {{ $currentFeaturedPosition === $pos ? 'checked' : '' }}>
                        <span class="apx-pos-btn">
                            {{ $pos }}
                            @if($pos === 1)<small>principal</small>@endif
                        </span>
                    </label>
                    @endforeach
                </div>
                @error('featured_position') <p class="apx-error">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Badges --}}
        <div class="apx-card">
            <div class="apx-head">
                <span class="apx-ico"><i class="fas fa-certificate"></i></span>
                <div>
                    <p class="apx-title">Badges</p>
                    <p class="apx-sub">Étiquettes affichées sur l'article</p>
                </div>
            </div>
            <div>
                <label class="apx-row">
                    <div>
                        <p class="apx-label">Destination</p>
                        <p class="apx-hint">Article de type destination touristique</p>
                    </div>
                    <span class="apx-switch">
                        <input type="hidden" name="is_destination" value="0">
                        <input type="checkbox" name="is_destination" value="1" id="toggle-dest" {{ old('is_destination', $article->is_destination ?? false) ? 'checked':'' }}>
                        <span class="apx-track"></span>
                    </span>
                </label>
                <label class="apx-row">
                    <div>
                        <p class="apx-label">Sponsorisé</p>
                        <p class="apx-hint">Contenu partenaire</p>
                    </div>
                    <span class="apx-switch">
                        <input type="hidden" name="is_sponsored" value="0">
                        <input type="checkbox" name="is_sponsored" id="is_sponsored" value="1" {{ old('is_sponsored', $article->is_sponsored ?? false) ? 'checked':'' }}>
                        <span class="apx-track"></span>
                    </span>
                </label>
            </div>
            <div id="sponsor_group" class="apx-field {{ old('is_sponsored', $article->is_sponsored ?? false) ? '' : 'hidden' }}">
                <label>Sponsor <span>*</span></label>
                <select name="sponsor_id" class="apx-select">
                    <option value="">— Choisir un sponsor —</option>
                    @foreach(($sponsors ?? collect()) as $sponsor)
                    <option value="{{ $sponsor->id }}" {{ (string) old('sponsor_id', $article->sponsor_id ?? null) === (string) $sponsor->id ? 'selected' : '' }}>
                        {{ $sponsor->name }}
                    </option>
                    @endforeach
                </select>
                @error('sponsor_id') <p class="apx-error">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- Reading time --}}
        <div class="bg-green-900 border border-slate-800 rounded-xl p-5">
            <h3 class="text-xs text-slate-400 font-medium uppercase tracking-wider mb-4 flex items-center gap-2">
                <i class="fas fa-clock text-orange-500/60"></i> Temps de lecture
            </h3>
            <div class="flex items-center gap-2">
                <input type="number" name="reading_time" id="reading_time" value="{{ old('reading_time', $article->reading_time ?? null) }}"
                    min="1" max="120" placeholder="auto"
                    class="w-20 bg-slate-800 border border-slate-700 focus:border-orange-500/60 rounded-lg px-3 py-2.5 text-slate-300 text-sm outline-none transition text-center">
                <span class="text-slate-500 text-xs">minutes (laissez vide pour auto)</span>
            </div>
        </div>

    </div>{{-- /sidebar --}}

</div>{{-- /grid --}}

</form>

@push('scripts')
<script>
function switchLang(lang) {
    ['fr','en'].forEach(l => {
        document.getElementById('panel-'+l).classList.toggle('hidden', l !== lang);
        const tab = document.getElementById('tab-'+l);
        tab.classList.toggle('bg-slate-700', l === lang);
        tab.classList.toggle('text-white', l === lang);
        tab.classList.toggle('text-slate-400', l !== lang);
        tab.classList.toggle('hover:text-white', l !== lang);
        tab.classList.toggle('hover:bg-slate-800', l !== lang);
    });
}

function autoSlug(value, targetId) {
    const slug = value.toLowerCase()
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .replace(/[^a-z0-9\s-]/g, '')
        .trim().replace(/\s+/g, '-').replace(/-+/g, '-');
    document.getElementById(targetId).value = slug;
}

function countWords(el, countId) {
    const words = el.value.trim().split(/\s+/).filter(w => w.length > 0);
    document.getElementById(countId).textContent = words.length + ' mots';
}

function previewCover(url) {
    const preview = document.getElementById('coverPreview');
    const img = document.getElementById('coverImg');
    if (url && (url.startsWith('http') || url.startsWith('/'))) {
        img.src = url;
        preview.classList.remove('hidden');
    } else {
        preview.classList.add('hidden');
    }
}

function previewCoverFile(fileInputId) {
    const input = document.getElementById(fileInputId);
    const preview = document.getElementById('coverPreview');
    const img = document.getElementById('coverImg');
    if (!input || !input.files || !input.files[0]) return;

    const file = input.files[0];
    img.src = URL.createObjectURL(file);
    preview.classList.remove('hidden');
}

function toggleSponsoredFields() {
    const sponsorToggle = document.getElementById('is_sponsored');
    const sponsorGroup = document.getElementById('sponsor_group');
    if (!sponsorToggle || !sponsorGroup) return;
    sponsorGroup.classList.toggle('hidden', !sponsorToggle.checked);
}

function toggleFeaturedPositionFields() {
    const featuredToggle = document.getElementById('is_featured_toggle');
    const featuredGroup = document.getElementById('featured_position_group');
    if (!featuredToggle || !featuredGroup) return;
    featuredGroup.classList.toggle('hidden', !featuredToggle.checked);
}

function togglePublicationMode() {
    const publicationMode = document.getElementById('publication_mode');
    const scheduledGroup = document.getElementById('scheduled_at_group');
    if (!publicationMode || !scheduledGroup) return;
    scheduledGroup.classList.toggle('hidden', publicationMode.value !== 'schedule');
}

function previewArticleImages(fileInputId, previewWrapId, previewGridId) {
    const input = document.getElementById(fileInputId);
    const previewWrap = document.getElementById(previewWrapId);
    const previewGrid = document.getElementById(previewGridId);
    if (!input || !previewWrap || !previewGrid) return;

    previewGrid.innerHTML = '';
    const files = Array.from(input.files || []);
    if (files.length === 0) {
        previewWrap.classList.add('hidden');
        return;
    }

    files.forEach((file) => {
        if (!file.type.startsWith('image/')) return;
        const url = URL.createObjectURL(file);
        const card = document.createElement('figure');
        card.className = 'rounded-lg overflow-hidden border border-slate-800 bg-slate-800/30';
        card.innerHTML = `
            <img src="${url}" alt="" class="w-full h-20 object-cover">
            <figcaption class="px-2 py-1 text-[10px] text-slate-400 truncate">${file.name}</figcaption>
        `;
        previewGrid.appendChild(card);
    });

    previewWrap.classList.toggle('hidden', previewGrid.childElementCount === 0);
}

// Init word count if content already present
document.addEventListener('DOMContentLoaded', () => {
    const fr = document.getElementById('content_fr');
    if (fr && fr.value) countWords(fr, 'wordCount-fr');
    const en = document.getElementById('content_en');
    if (en && en.value) countWords(en, 'wordCount-en');
    const url = document.getElementById('cover_url');
    if (url && url.value) previewCover(url.value);
    const file = document.getElementById('cover_image');
    if (file) {
        file.addEventListener('change', () => previewCoverFile('cover_image'));
    }
    const sponsorToggle = document.getElementById('is_sponsored');
    if (sponsorToggle) {
        sponsorToggle.addEventListener('change', toggleSponsoredFields);
        toggleSponsoredFields();
    }
    const featuredToggle = document.getElementById('is_featured_toggle');
    if (featuredToggle) {
        featuredToggle.addEventListener('change', toggleFeaturedPositionFields);
        toggleFeaturedPositionFields();
    }
    const articleImagesInput = document.getElementById('article_images');
    if (articleImagesInput) {
        articleImagesInput.addEventListener('change', () =>
            previewArticleImages('article_images', 'articleImagesPreview', 'articleImagesPreviewGrid')
        );
    }
    togglePublicationMode();
});
</script>
@include('editor.partials.article-rich-tools', ['article' => $article ?? null, 'errorsPresent' => $errors->any()])
@endpush

@endsection
