<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\AccommodationController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\ReviewController;
use App\Http\Resources\Api\V1\EstablishmentDetailResource;
use App\Http\Resources\Api\V1\EstablishmentResource;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Models\ArtistProfile;
use App\Models\Artwork;
use App\Models\Provider;
use App\Models\ProviderCategory;
use App\Models\Review;
use App\Models\TouristCity;
use App\Support\EstablishmentCatalog;
use App\Support\HomeSectorShowcase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Annuaire de l'application : les 7 secteurs (catégories racine de l'annuaire) et leurs établissements, dans
 * l'ordre et avec les données des pages de liste du site (HomeSectorShowcase). Le secteur « Art & Créations »
 * liste les artistes (profils des prestataires actifs).
 */
class DirectoryController extends Controller
{
    public const ART = 'art-creations';

    /** Pictogramme de chaque secteur (nom stable, l'application choisit l'icône). */
    private const ICONS = [
        'hotels' => 'stay', 'restaurants' => 'food', 'sites-touristiques' => 'site', 'agences-voyages' => 'agency',
        'loisirs-culture' => 'leisure', 'transports' => 'transport', self::ART => 'art',
    ];

    /** GET /api/v1/sectors — les secteurs, avec leur nombre d'établissements. */
    public function sectors(): JsonResponse
    {
        $en = app()->getLocale() === 'en';
        $sectors = ProviderCategory::where('is_active', true)->whereNull('parent_id')->orderBy('sort_order')->get()
            ->filter(fn (ProviderCategory $c) => self::listing($c->slug) !== null)
            ->map(fn (ProviderCategory $c) => [
                'slug' => $c->slug,
                'name' => $en && $c->name_en ? $c->name_en : $c->name_fr,
                'icon' => self::ICONS[$c->slug] ?? 'directory',
                'count' => self::listing($c->slug)->count(),
            ])
            ->values();

        return response()->json(['data' => $sectors]);
    }

    /** Seuils du filtre « note » (note moyenne des avis du prestataire, au moins). */
    public const RATINGS = [3.0, 4.0, 4.5];

    /** Secteur dont le prix de départ est connu (filtre de budget, tranches de la page /residences-hotels). */
    public const PRICED = 'hotels';

    /**
     * GET /api/v1/sectors/{slug}/establishments?page=&per_page=&city=&price=&rating=&verified=
     * Établissements du secteur, page par page, filtrés : ville, budget (hébergements), note minimale, vérifiés.
     */
    public function establishments(Request $request, string $slug): AnonymousResourceCollection
    {
        $query = $this->sectorListing($slug);
        $data = $this->validatedFilters($request, $slug, [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $this->filter($query, $slug, $data);

        return EstablishmentResource::collection($query->paginate($data['per_page'] ?? 20)->withQueryString())
            ->additional(['sector' => $slug]);
    }

    /**
     * GET /api/v1/sectors/{slug}/filters?city=&price=&rating=&verified= — choix des filtres du secteur, avec le nombre
     * d'établissements derrière chacun. Chaque nombre tient compte des AUTRES filtres choisis (« Grand-Bassam » choisi :
     * les budgets comptent les établissements de Grand-Bassam) ; `total` : résultats avec tous les filtres.
     */
    public function filters(Request $request, string $slug): JsonResponse
    {
        $this->sectorListing($slug);
        $data = $this->validatedFilters($request, $slug);
        $base = function (?string $except = null) use ($slug, $data): Builder {
            $q = $this->sectorListing($slug);
            $this->filter($q, $slug, $except ? array_diff_key($data, [$except => true]) : $data);

            return $q;
        };

        // Villes : toutes celles du secteur (la liste ne change pas d'un filtre à l'autre), comptées avec les autres
        // filtres — 0 possible, l'application grise alors le choix.
        $column = $slug === self::ART ? 'city' : 'city_id';
        $byCity = fn (Builder $q) => $q->reorder()->toBase()->select($column, DB::raw('count(*) as n'))->whereNotNull($column)->groupBy($column)->pluck('n', $column);
        $all = $byCity($this->sectorListing($slug));
        $counted = $data ? $byCity($base('city')) : $all;
        $cities = TouristCity::whereIn($slug === self::ART ? 'name' : 'id', $all->keys())->orderBy('name')->get()
            ->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'count' => (int) ($counted[$slug === self::ART ? $c->name : $c->id] ?? 0)]);

        $prices = [];
        if ($slug === self::PRICED) {
            $starting = $base('price')->get()->map(fn ($e) => $e->starting_price_xof)->filter();
            foreach (AccommodationController::BUDGET_BRACKETS as $key => [$min, $max]) {
                $prices[] = ['key' => $key, 'min' => $min, 'max' => $max, 'count' => $starting->filter(fn ($p) => self::inBracket($p, $min, $max))->count()];
            }
        }

        return response()->json(['data' => [
            'total' => $base()->count(),
            'cities' => $cities->values(),
            'prices' => $prices,
            'ratings' => array_map(fn (float $r) => ['min' => $r, 'count' => $base('rating')->whereHas('provider', fn ($q) => $q->where('rating_avg', '>=', $r))->count()], self::RATINGS),
            'verified' => $base('verified')->whereHas('provider', fn ($q) => $q->where('is_verified', true))->count(),
        ]]);
    }

    /**
     * GET /api/v1/sectors/{slug}/establishments/{establishment} — fiche : photos, présentation, équipements, adresse,
     * note détaillée, derniers avis. Consultation comptée comme sur le site (compteur de vues de la fiche).
     */
    public function show(string $slug, string $establishment): EstablishmentDetailResource
    {
        $e = $this->findEstablishment($slug, $establishment);
        if (method_exists($e, 'incrementViews')) {
            $e->incrementViews();
        }

        return new EstablishmentDetailResource($e);
    }

    /** GET /api/v1/sectors/{slug}/establishments/{establishment}/reviews?page= — avis approuvés, du plus récent au plus ancien. */
    public function reviews(Request $request, string $slug, string $establishment): AnonymousResourceCollection
    {
        $data = $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $provider = $this->findEstablishment($slug, $establishment)->provider;
        $query = $provider
            ? $provider->approvedReviews()->with(['user:id,first_name', 'reply'])->latest()->latest('id')
            : Review::query()->whereRaw('0 = 1');

        return ReviewResource::collection($query->paginate($data['per_page'] ?? 10)->withQueryString());
    }

    /**
     * GET /api/v1/sectors/{slug}/establishments/{establishment}/offers — ce que propose l'établissement selon son
     * secteur (chambres, carte, activités, circuits, offres, œuvres), regroupé par catégorie comme sur le site.
     */
    public function offers(string $slug, string $establishment): JsonResponse
    {
        return response()->json(['data' => EstablishmentCatalog::for($this->findEstablishment($slug, $establishment), $slug)]);
    }

    /**
     * POST /api/v1/sectors/{slug}/establishments/{establishment}/reviews — avis du membre connecté, publié après
     * modération ; mêmes règles et même traitement que le formulaire du site (un avis par établissement, « vérifié »
     * après un séjour ou une réservation chez ce prestataire).
     */
    public function storeReview(Request $request, string $slug, string $establishment): JsonResponse
    {
        $provider = $this->reviewedProvider($slug, $establishment);
        $data = $request->validate(ReviewController::rules());
        $user = $request->user();
        abort_if((bool) ReviewController::existing($user, $provider), 409, __('Vous avez déjà laissé un avis pour cet établissement.'));

        $review = ReviewController::submit($provider, $data, $user, $request->ip());

        return response()->json([
            'data' => self::ownReview($review->load('user:id,first_name'), $request),
            'message' => __('Votre avis a été soumis et sera publié après modération. Merci !'),
        ], 201);
    }

    /** GET /api/v1/sectors/{slug}/establishments/{establishment}/reviews/mine — avis du membre connecté (ou null). */
    public function myReview(Request $request, string $slug, string $establishment): JsonResponse
    {
        $review = ReviewController::existing($request->user(), $this->reviewedProvider($slug, $establishment));

        return response()->json(['data' => $review ? self::ownReview($review->load(['user:id,first_name', 'reply']), $request) : null]);
    }

    /** Prestataire qui reçoit les avis de cet établissement ; aucun : 422 expliqué. */
    private function reviewedProvider(string $slug, string $establishment): Provider
    {
        $provider = $this->findEstablishment($slug, $establishment)->provider;
        abort_unless($provider, 422, __('Cet établissement ne reçoit pas encore d\'avis.'));

        return $provider;
    }

    /** Avis du membre : forme publique, plus son état de modération (pending, approved, rejected). */
    private static function ownReview(Review $review, Request $request): array
    {
        return (new ReviewResource($review))->resolve($request) + ['status' => $review->status];
    }

    /** Établissement actif d'un secteur actif, par son slug (artiste : slug de sa page), ou 404. */
    private function findEstablishment(string $slug, string $establishment): Model
    {
        $column = $slug === self::ART ? 'artist_profiles.slug' : 'slug';

        return $this->sectorListing($slug)->where($column, $establishment)->firstOrFail();
    }

    /** Filtres de la requête (mêmes règles pour la liste et pour les choix), plus les règles [$extra]. */
    private function validatedFilters(Request $request, string $slug, array $extra = []): array
    {
        return $request->validate($extra + [
            'city' => ['nullable', 'integer', 'exists:tourist_cities,id'],
            'price' => ['nullable', Rule::in($slug === self::PRICED ? array_keys(AccommodationController::BUDGET_BRACKETS) : [])],
            'rating' => ['nullable', Rule::in(self::RATINGS)],
            'verified' => ['nullable', 'boolean'],
        ], $slug === self::PRICED ? [] : ['price.in' => __('Le filtre de budget ne concerne que les hébergements.')]);
    }

    /** Liste d'un secteur actif, ou 404. */
    private function sectorListing(string $slug): Builder
    {
        $active = ProviderCategory::where('is_active', true)->whereNull('parent_id')->where('slug', $slug)->exists();
        $query = $active ? self::listing($slug) : null;
        abort_if($query === null, 404);

        return $query;
    }

    private function filter(Builder $query, string $slug, array $data): void
    {
        if (! empty($data['city'])) {
            $slug === self::ART
                ? $query->where('artist_profiles.city', TouristCity::whereKey($data['city'])->value('name'))
                : $query->where('city_id', (int) $data['city']);
        }
        if (! empty($data['rating'])) {
            $query->whereHas('provider', fn ($q) => $q->where('rating_avg', '>=', (float) $data['rating']));
        }
        if (! empty($data['verified'])) {
            $query->whereHas('provider', fn ($q) => $q->where('is_verified', true));
        }
        if (! empty($data['price'])) {
            // Prix de départ calculé à partir des chambres (JSON) : même calcul que la page /residences-hotels.
            [$min, $max] = AccommodationController::BUDGET_BRACKETS[$data['price']];
            $ids = (clone $query)->reorder()->get()->filter(fn ($e) => self::inBracket($e->starting_price_xof, $min, $max))->modelKeys();
            $query->whereKey($ids);
        }
    }

    /** Même règle que le filtre de budget du site : min ≤ prix < max (bornes absentes : ouvertes). */
    private static function inBracket(?int $price, ?int $min, ?int $max): bool
    {
        return $price !== null && ($min === null || $price >= $min) && ($max === null || $price < $max);
    }

    /** Requête de la liste d'un secteur, ou null si le secteur n'a pas de liste dans l'application (partagée avec la recherche). */
    public static function listing(string $slug): ?Builder
    {
        if ($slug === self::ART) {
            return ArtistProfile::query()
                ->select('artist_profiles.*')
                ->whereHas('provider', fn ($q) => $q->where('status', 'active'))
                ->with('provider')
                ->addSelect(['works_count' => Artwork::selectRaw('count(*)')
                    ->whereColumn('artworks.provider_id', 'artist_profiles.provider_id')
                    ->whereIn('status', [Artwork::STATUS_PUBLISHED, Artwork::STATUS_SOLD])])
                ->orderByDesc('works_count')
                ->orderBy('id');
        }

        return HomeSectorShowcase::query($slug);
    }
}
