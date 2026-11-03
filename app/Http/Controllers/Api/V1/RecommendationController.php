<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\ResolvesOptionalUser;
use App\Http\Controllers\Controller;
use App\Services\Ai\Recommendations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GET /api/v1/recommendations?k=8 — sélection « Pour vous » : même moteur hybride que la page /pour-vous du site
 * (contenu + règles + filtrage collaboratif). Connecté : profil et historique du compte ; visiteur : démarrage à froid.
 */
class RecommendationController extends Controller
{
    use ResolvesOptionalUser;

    public function __construct(private readonly Recommendations $reco) {}

    public function index(Request $request): JsonResponse
    {
        $k = max(1, min(24, (int) $request->query('k', 8)));

        return response()->json(['data' => self::payload($this->reco, $this->withOptionalUser($request), $k)]);
    }

    /**
     * @return array{personalized: bool, collaborative_share: float, items: array<int, array<string, mixed>>}
     */
    public static function payload(Recommendations $reco, Request $request, int $k): array
    {
        if (! Recommendations::enabled()) {
            return ['personalized' => false, 'collaborative_share' => 0.0, 'items' => []];
        }

        try {
            $data = $reco->forRequest($request, $k);
        } catch (\Throwable $e) {
            // Le moteur ne doit jamais faire tomber l'accueil : section vide, erreur journalisée.
            report($e);

            return ['personalized' => false, 'collaborative_share' => 0.0, 'items' => []];
        }

        return [
            'personalized' => ! $data['cold'],
            'collaborative_share' => round((float) $data['alpha'], 2),
            'items' => array_map(fn (array $r) => self::item($r), self::unique($data['recommendations'])),
        ];
    }

    /**
     * Un même lieu peut figurer deux fois au catalogue (fiche prestataire + fiche hébergement) :
     * une seule carte par lieu, la mieux classée (les suggestions arrivent déjà triées par score).
     */
    private static function unique(array $recommendations): array
    {
        $seen = [];
        $out = [];
        foreach ($recommendations as $r) {
            $id = mb_strtolower(trim($r['item']->title)).'|'.mb_strtolower(trim((string) $r['item']->city));
            if (! isset($seen[$id])) {
                $seen[$id] = true;
                $out[] = $r;
            }
        }

        return $out;
    }

    /**
     * Libellé du type dans la langue demandée : types fixes du catalogue (lang/en.json), ou catégorie de l'annuaire
     * (nom anglais de provider_categories). Repris par « Mon séjour » (TripController).
     */
    public static function typeLabel(string $label): string
    {
        if (app()->getLocale() !== 'en') {
            return $label;
        }
        static $categories = null;
        $categories ??= \Illuminate\Support\Facades\DB::table('provider_categories')->whereNotNull('name_en')->pluck('name_en', 'name_fr')->all();

        return $categories[$label] ?? __($label);
    }

    /** @param array{item: \App\Services\Ai\CatalogItem, score: float, reasons: string[]} $r */
    private static function item(array $r): array
    {
        $i = $r['item'];
        $image = $i->image === null || trim($i->image) === '' ? null : (preg_match('#^https?://#i', $i->image) ? $i->image : url($i->image));

        return [
            'key' => $i->key,
            'type' => $i->type,
            'type_label' => self::typeLabel($i->typeLabel),
            'title' => $i->title,
            'city' => $i->city,
            'image' => $image,
            'price' => $i->price,
            'currency' => 'XOF',
            'rating' => $i->ratingCount > 0 ? round($i->rating, 1) : null,
            'rating_count' => $i->ratingCount,
            'verified' => $i->verified,
            'score' => round((float) $r['score'], 3),
            'reasons' => array_values($r['reasons']),
            'web_url' => $i->url,
            // Chemin de la fiche sur le site : l'application ouvre en interne les fiches qu'elle sait afficher.
            'path' => parse_url($i->url, PHP_URL_PATH) ?: '/',
        ];
    }
}
