<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeSectionBanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Bandeaux des sections de la page d'accueil : photo, filigrane et textes. */
class HomeSectionBannerController extends Controller
{
    public function index(): View
    {
        $banners = collect(array_keys(HomeSectionBanner::SECTIONS))
            ->mapWithKeys(fn (string $key) => [$key => HomeSectionBanner::forSection($key)]);

        return view('admin.system.section-banners', compact('banners'));
    }

    public function update(Request $request, string $section): RedirectResponse
    {
        $banner = HomeSectionBanner::forSection($section);
        $this->sanitizeEmptyUploads($request, ['image_file']);

        if ($this->hasUsableUploadedFile($request, 'image_file')) {
            $this->assertValidImage($request->file('image_file'), 'image_file', 5120);
            $this->deleteStoredFile($banner->image_url);
            $banner->image_url = $this->storeUploadedFile($request->file('image_file'), 'home-banners', $section);
        }

        $banner->is_active = $request->boolean('is_active', true);
        $banner->save();

        return back()->with('success', 'Bannière « '.HomeSectionBanner::SECTIONS[$section]['label'].' » enregistrée.');
    }

    /** Textes (français / anglais) et filigrane du bandeau. Un champ vide reprend le texte par défaut du site. */
    public function updateTexts(Request $request, string $section): RedirectResponse
    {
        $banner = HomeSectionBanner::forSection($section);
        $fields = HomeSectionBanner::textFieldsFor($section);

        $rules = [];
        foreach ($fields as $field => [$label, $max]) {
            $rules["texts.$field.fr"] = ['nullable', 'string', 'max:'.$max];
            $rules["texts.$field.en"] = ['nullable', 'string', 'max:'.$max];
        }
        $data = $request->validate($rules);

        $texts = [];
        foreach (array_keys($fields) as $field) {
            foreach (['fr', 'en'] as $lang) {
                $value = trim((string) ($data['texts'][$field][$lang] ?? ''));
                if ($value !== '') {
                    $texts[$field][$lang] = $value;
                }
            }
        }
        $banner->texts = $texts ?: null;

        $this->sanitizeEmptyUploads($request, ['watermark_file']);
        if ($this->hasUsableUploadedFile($request, 'watermark_file')) {
            $this->assertValidImage($request->file('watermark_file'), 'watermark_file', 2048);
            $this->deleteStoredFile($banner->watermark_url);
            $banner->watermark_url = $this->storeUploadedFile($request->file('watermark_file'), 'home-banners', $section.'-filigrane');
        } elseif ($request->boolean('watermark_reset')) {
            $this->deleteStoredFile($banner->watermark_url);
            $banner->watermark_url = null;
        }

        $banner->save();

        return back()->with('success', 'Textes de la section « '.HomeSectionBanner::SECTIONS[$section]['label'].' » enregistrés.');
    }

    public function toggle(string $section): RedirectResponse
    {
        $banner = HomeSectionBanner::forSection($section);
        $banner->update(['is_active' => ! $banner->is_active]);

        return back()->with('success', $banner->is_active ? 'Bannière activée.' : 'Bannière désactivée : la photo par défaut est affichée.');
    }

    public function destroy(string $section): RedirectResponse
    {
        $banner = HomeSectionBanner::forSection($section);
        $this->deleteStoredFile($banner->image_url);
        $banner->update(['image_url' => null]);

        return back()->with('success', 'Bannière supprimée : la photo par défaut est affichée.');
    }

    // ── HELPERS UPLOAD (mêmes garde-fous que ArtSectionImageController) ──────

    private function sanitizeEmptyUploads(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            $file = $request->file($field);
            if (! $file instanceof UploadedFile) {
                continue;
            }
            try {
                $pathname = (string) $file->getPathname();
            } catch (\ValueError) {
                $pathname = '';
            }
            if ($file->getError() === \UPLOAD_ERR_NO_FILE || $pathname === '') {
                $request->files->remove($field);
            }
        }
    }

    private function hasUsableUploadedFile(Request $request, string $field): bool
    {
        $file = $request->file($field);
        if (! $file instanceof UploadedFile) {
            return false;
        }
        try {
            return $file->isValid() && $file->getError() === \UPLOAD_ERR_OK;
        } catch (\ValueError) {
            return false;
        }
    }

    private function assertValidImage(UploadedFile $file, string $field, int $maxKb): void
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($extension, ['jpeg', 'jpg', 'png', 'webp'], true)) {
            abort(422, "Format image non autorisé pour {$field} (jpeg, jpg, png, webp).");
        }
        $size = (int) ($file->getSize() ?? 0);
        if ($size <= 0 || $size > ($maxKb * 1024)) {
            abort(422, "Le fichier {$field} dépasse la taille autorisée.");
        }
        \App\Support\ImageUploadGuard::assert($file, $field);
    }

    /** Stockage via fopen() (cf. ArtSectionImageController : realpath() peut échouer sous Windows). */
    private function storeUploadedFile(UploadedFile $file, string $folder, string $prefix): string
    {
        $pathname = $file->getPathname();
        $handle = (is_string($pathname) && $pathname !== '') ? @fopen($pathname, 'r') : false;

        if (! is_resource($handle)) {
            abort(422, 'Le fichier téléversé est invalide. Veuillez le sélectionner à nouveau.');
        }

        $extension = strtolower($file->getClientOriginalExtension()) ?: 'bin';
        $relativePath = $folder.'/'.$prefix.'_'.Str::random(40).'.'.$extension;

        try {
            $stored = Storage::disk('public')->put($relativePath, $handle);
        } finally {
            is_resource($handle) && fclose($handle);
        }

        if (! $stored) {
            abort(422, 'Le fichier téléversé est invalide. Veuillez le sélectionner à nouveau.');
        }

        return '/storage/'.$relativePath;
    }

    private function deleteStoredFile(?string $url): void
    {
        if (! $url || ! str_starts_with($url, '/storage/')) {
            return;
        }
        $relative = ltrim(substr($url, strlen('/storage/')), '/');
        if ($relative !== '') {
            Storage::disk('public')->delete($relative);
        }
    }
}
