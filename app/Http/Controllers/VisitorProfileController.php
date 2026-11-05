<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class VisitorProfileController extends Controller
{
    public function edit(): View
    {
        return view('visitor.profile', ['user' => Auth::user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $this->sanitizeEmptyUploads($request, ['avatar']);

        $data = $request->validate(self::identityRules($user) + [
            'locale' => ['required', 'in:fr,en'],
        ] + self::passwordRules());

        if (! self::passwordMatches($user, $data)) {
            return back()->withErrors([
                'current_password' => 'Mot de passe actuel incorrect.',
            ])->withInput();
        }

        if ($this->hasUsableUploadedFile($request, 'avatar')) {
            $this->assertValidImage($request->file('avatar'), 'avatar', 3072);
            $this->deleteStoredFile($user->avatar_url);
            $user->avatar_url = $this->storeUploadedFile($request->file('avatar'), 'avatars', 'user-'.$user->id);
        }

        self::save($user, $data, $request);

        return back()->with('success', __('Profil mis à jour avec succès.'));
    }

    /** Identité modifiable par le visiteur — partagé avec l'application (Api\V1\Auth\ProfileController). */
    public static function identityRules(User $user): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }

    /** Changement de mot de passe : actuel exigé avec le nouveau (8 caractères au moins, confirmé). */
    public static function passwordRules(): array
    {
        return [
            'current_password' => ['nullable', 'required_with:new_password'],
            'new_password' => ['nullable', 'confirmed', Password::min(8)],
        ];
    }

    /** Pas de nouveau mot de passe demandé, ou mot de passe actuel exact. */
    public static function passwordMatches(User $user, array $data): bool
    {
        return empty($data['new_password']) || Hash::check((string) ($data['current_password'] ?? ''), (string) $user->password_hash);
    }

    /**
     * Enregistre l'identité (et la langue, le mot de passe s'ils sont fournis) et journalise les changements sensibles
     * (mot de passe, e-mail, téléphone). Le mot de passe actuel doit avoir été vérifié (passwordMatches).
     */
    public static function save(User $user, array $data, Request $request): void
    {
        $passwordChanged = false;
        if (! empty($data['new_password'])) {
            $user->password_hash = (string) $data['new_password'];
            $passwordChanged = true;
        }

        $emailChanged = array_key_exists('email', $data) && mb_strtolower((string) $data['email']) !== mb_strtolower((string) $user->email);
        $phoneChanged = array_key_exists('phone', $data) && ($data['phone'] ?: null) !== $user->phone;

        if (array_key_exists('first_name', $data)) {
            $user->first_name = $data['first_name'];
            $user->last_name = $data['last_name'];
            $user->email = mb_strtolower((string) $data['email']);
            $user->phone = $data['phone'] ?: null;
        }
        if (! empty($data['locale'])) {
            $user->locale = $data['locale'];
        }
        $user->save();

        if ($passwordChanged) {
            \App\Services\AccountSecurityEventLogger::log($user, \App\Models\AccountSecurityEvent::TYPE_PASSWORD_CHANGED, $request);
        }
        if ($emailChanged) {
            \App\Services\AccountSecurityEventLogger::log($user, \App\Models\AccountSecurityEvent::TYPE_EMAIL_CHANGED, $request);
        }
        if ($phoneChanged) {
            \App\Services\AccountSecurityEventLogger::log($user, \App\Models\AccountSecurityEvent::TYPE_PHONE_CHANGED, $request);
        }
    }

    // ── HELPERS UPLOAD (mêmes garde-fous que LoginBackgroundImageController) ──

    private function sanitizeEmptyUploads(Request $request, array $fields): void
    {
        foreach ($fields as $field) {
            $file = $request->file($field);
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $pathname = '';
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

        return $file instanceof UploadedFile && $this->isUsableUploadedFile($file);
    }

    private function isUsableUploadedFile(UploadedFile $file): bool
    {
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

    /**
     * Stockage via fopen() plutôt que UploadedFile::store() : sous Windows, store()
     * appelle realpath() en interne, qui peut échouer (ValueError) quand les noms
     * courts 8.3 sont désactivés sur le volume.
     */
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
