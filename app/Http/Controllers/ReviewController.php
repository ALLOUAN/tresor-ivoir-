<?php

namespace App\Http\Controllers;

use App\Models\Provider;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReviewController extends Controller
{
    /** Règles d'un avis — partagées avec l'application (Api\V1\ReviewController). */
    public static function rules(): array
    {
        return [
            'rating' => 'required|integer|between:1,5',
            'rating_quality' => 'nullable|integer|between:1,5',
            'rating_price' => 'nullable|integer|between:1,5',
            'rating_welcome' => 'nullable|integer|between:1,5',
            'rating_clean' => 'nullable|integer|between:1,5',
            'title' => 'nullable|string|max:200',
            'comment' => 'required|string|min:20|max:2000',
            'author_name' => 'nullable|string|max:150',
            'visit_date' => 'nullable|date|before_or_equal:today',
        ];
    }

    /** Avis déjà laissé par ce membre pour ce prestataire (un seul par établissement). */
    public static function existing(User $user, Provider $provider): ?Review
    {
        return Review::where('provider_id', $provider->id)->where('user_id', $user->id)->latest()->first();
    }

    /**
     * Enregistre l'avis, en attente de modération ; [$user] connecté : rattaché au compte, « vérifié » s'il a séjourné
     * ou réservé chez ce prestataire, nom du compte par défaut. Même traitement pour le site et l'application.
     */
    public static function submit(Provider $provider, array $data, ?User $user, ?string $ip): Review
    {
        if ($user) {
            $data['user_id'] = $user->id;
            [$data['reservation_id'], $data['is_verified']] = Review::verifiedStayFor($user, $provider);
            $data['author_name'] = ($data['author_name'] ?? null) ?: $user->full_name;
        }

        $data['provider_id'] = $provider->id;
        $data['ip_address'] = $ip;
        $data['status'] = 'pending';

        return Review::create($data);
    }

    public function store(Request $request, Provider $provider)
    {
        $data = $request->validate(self::rules());

        if (Auth::check() && self::existing(Auth::user(), $provider)) {
            return back()->with('error', __('Vous avez déjà laissé un avis pour cet établissement.'));
        }

        self::submit($provider, $data, Auth::user(), $request->ip());

        return back()->with('success', __('Votre avis a été soumis et sera publié après modération. Merci !'));
    }
}
