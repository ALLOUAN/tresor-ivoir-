<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Fichiers « .well-known » de l'application mobile : déclarent que les liens du site peuvent s'ouvrir dans
 * l'application (Android App Links). Android les télécharge à l'installation pour vérifier le domaine.
 */
class WellKnownController extends Controller
{
    /** GET /.well-known/assetlinks.json — paquet Android et empreintes SHA-256 des certificats qui signent l'application. */
    public function assetLinks(): JsonResponse
    {
        $fingerprints = collect(explode(',', (string) config('services.android.sha256_fingerprints')))
            ->map(fn (string $f) => strtoupper(trim($f)))
            ->filter(fn (string $f) => preg_match('/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/', $f))
            ->values()->all();

        return response()->json($fingerprints === [] ? [] : [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => (string) config('services.android.package'),
                'sha256_cert_fingerprints' => $fingerprints,
            ],
        ]])->header('Cache-Control', 'public, max-age=3600');
    }
}
