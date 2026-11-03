<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use Illuminate\Http\Request;

/**
 * Points d'accès publics qui s'enrichissent quand l'appareil est connecté (jeton Sanctum facultatif) :
 * $request->user() renvoie l'utilisateur du jeton s'il est valide, null sinon — sans jamais refuser l'accès.
 */
trait ResolvesOptionalUser
{
    protected function withOptionalUser(Request $request): Request
    {
        $request->setUserResolver(fn () => auth('sanctum')->user());

        return $request;
    }
}
