<?php

namespace App\Http\Controllers\Api\V1\Art;

use App\Http\Controllers\ArtworkPublicController;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ArtworkDetailResource;
use App\Http\Resources\Api\V1\ArtworkResource;
use App\Models\Artwork;
use App\Models\ArtworkCategory;
use App\Models\ArtworkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Art & Créations : mêmes règles que ArtworkPublicController du site (œuvres publiées, filtres, tris, fiche d'une
 * œuvre publiée ou vendue) et que ArtCertificateController (vérification d'un certificat par son code).
 */
class ArtController extends Controller
{
    private const SORTS = ['pertinence', 'prix_asc', 'prix_desc', 'populaire'];

    /**
     * GET /api/v1/artwork-filters — catégories actives et tranches de budget, chacune avec son nombre d'œuvres
     * publiées.
     */
    public function filters(): JsonResponse
    {
        $published = Artwork::published()->get(['id', 'category_id', 'price_xof']);
        $byCategory = $published->countBy('category_id');
        $budgets = [
            'low' => __('Moins de 50 000 FCFA'),
            'mid' => __('50 000 – 200 000 FCFA'),
            'high' => __('200 000 – 500 000 FCFA'),
            'luxury' => __('Plus de 500 000 FCFA'),
        ];

        return response()->json(['data' => [
            'total' => $published->count(),
            'categories' => ArtworkCategory::where('is_active', true)->orderBy('sort_order')->get()
                ->map(fn (ArtworkCategory $c) => [
                    'id' => $c->id, 'slug' => $c->slug, 'name' => $c->localized('name'), 'count' => (int) ($byCategory[$c->id] ?? 0),
                ])->values(),
            'budgets' => collect($budgets)->map(function (string $label, string $key) use ($published) {
                [$min, $max] = ArtworkPublicController::BUDGET_BRACKETS[$key];

                return [
                    'key' => $key,
                    'label' => $label,
                    'count' => $published->filter(fn ($a) => ($min === null || $a->price_xof >= $min) && ($max === null || $a->price_xof < $max))->count(),
                ];
            })->values(),
            'sorts' => self::SORTS,
        ]]);
    }

    /** GET /api/v1/artworks?q=&categorie=&budget=&tri= — œuvres publiées, 12 par page comme sur le site. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'categorie' => ['nullable', 'integer'],
            'budget' => ['nullable', 'in:'.implode(',', array_keys(ArtworkPublicController::BUDGET_BRACKETS))],
            'tri' => ['nullable', 'in:'.implode(',', self::SORTS)],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return ArtworkResource::collection(
            ArtworkPublicController::filtered(trim((string) ($v['q'] ?? '')), isset($v['categorie']) ? (int) $v['categorie'] : null, (string) ($v['budget'] ?? ''), $v['tri'] ?? null)
                ->with(['provider', 'category', 'editions'])
                ->paginate($v['per_page'] ?? 12)->withQueryString()
        );
    }

    /**
     * GET /api/v1/artworks/{slug} — fiche d'une œuvre publiée ou vendue (consultation comptée comme sur le site) :
     * technique, dimensions, prix, éditions limitées, certificat, livraison et retours, artiste, autres œuvres.
     */
    public function show(string $slug): ArtworkDetailResource
    {
        $artwork = Artwork::whereIn('status', [Artwork::STATUS_PUBLISHED, Artwork::STATUS_SOLD])
            ->with(['provider', 'category', 'editions'])->where('slug', $slug)->firstOrFail();
        $artwork->increment('views_count');

        return ArtworkDetailResource::make($artwork);
    }

    /**
     * GET /api/v1/art-certificates/{order}/{code} — certificat d'authenticité (QR imprimé sur le certificat) : 404 si
     * le code ne correspond pas ou si la commande n'est pas payée.
     */
    public function certificate(int $order, string $code): JsonResponse
    {
        $o = ArtworkOrder::with(['artwork', 'provider'])->find($order);
        abort_unless($o && preg_match('/^[A-Fa-f0-9]{12}$/', $code) && hash_equals($o->certificateCode(), strtoupper($code)) && $o->hasCertificate(), 404);

        return response()->json(['data' => [
            'number' => $o->certificateNumber(),
            'artwork' => [
                'title' => $o->artwork?->title,
                'slug' => $o->artwork?->slug,
                'medium' => $o->artwork?->medium,
                'image' => $o->artwork ? ArtworkResource::firstImage($o->artwork) : null,
            ],
            'edition' => $o->edition_label ? ['label' => $o->edition_label, 'number' => $o->edition_number, 'size' => $o->edition_size] : null,
            'artist' => $o->provider?->name,
            'sold_at' => ($o->paid_at ?? $o->created_at)?->format('Y-m-d'),
            'web_url' => $o->certificateVerifyUrl(),
        ]]);
    }
}
