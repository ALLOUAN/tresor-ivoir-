<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Controllers\VisitorProfileController;
use App\Http\Resources\Api\V1\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Profil du membre depuis l'application : identité (prénom, nom, e-mail, téléphone, langue) et mot de passe. Mêmes
 * règles et même journal des changements sensibles que « Mon profil » du site (VisitorProfileController).
 */
class ProfileController extends Controller
{
    /** PUT /api/v1/auth/me — met à jour l'identité ; renvoie le profil. */
    public function update(Request $request): UserResource
    {
        $user = $request->user();
        $data = $request->validate(VisitorProfileController::identityRules($user) + [
            'locale' => ['nullable', 'in:fr,en'],
        ]);
        VisitorProfileController::save($user, $data, $request);

        return UserResource::make($user->refresh())->additional(['message' => __('Profil mis à jour avec succès.')]);
    }

    /** PUT /api/v1/auth/password — change le mot de passe (l'actuel est exigé). L'appareil reste connecté. */
    public function password(Request $request): JsonResponse
    {
        $user = $request->user();
        // Mêmes règles que le site, les deux champs étant ici obligatoires (écran dédié au mot de passe).
        $rules = VisitorProfileController::passwordRules();
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', ...array_filter($rules['new_password'], fn ($r) => $r !== 'nullable')],
        ]);
        if (! VisitorProfileController::passwordMatches($user, $data)) {
            throw ValidationException::withMessages(['current_password' => __('Mot de passe actuel incorrect.')]);
        }
        VisitorProfileController::save($user, ['new_password' => $data['new_password']], $request);

        return response()->json(['message' => __('Mot de passe modifié.')]);
    }
}
