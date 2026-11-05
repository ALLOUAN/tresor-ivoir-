<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Http\Resources\Api\V1\EstablishmentResource;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Article;
use App\Models\Event;
use App\Models\ProviderCategory;
use App\Support\GlobalSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Recherche globale de l'application (GlobalSearch) : suggestions pendant la saisie, puis résultats regroupés par
 * type (établissements, événements, articles) ou d'un seul type, page par page. Les résultats ont la forme des
 * listes de l'application (EstablishmentResource, EventResource, ArticleResource) : mêmes cartes, mêmes liens.
 */
class SearchController extends Controller
{
    use FormatsValues;

    /** Suggestions affichées au plus. */
    public const SUGGESTIONS = 8;

    /** Part de chaque type dans les suggestions, complétée par les autres types s'il en manque. */
    private const QUOTAS = ['establishment' => 4, 'event' => 2, 'article' => 2];

    /** @var Collection<string, string>|null noms des secteurs, chargés à la première suggestion */
    private ?Collection $sectorNames = null;

    /** Résultats par type dans la vue regroupée. */
    public const PER_SECTION = 4;

    /**
     * GET /api/v1/search/suggestions?q= — au plus 8 suggestions (titre, sous-titre, image, lien) ; liste vide sous
     * 2 caractères.
     */
    public function suggestions(Request $request): JsonResponse
    {
        $q = $this->query($request);
        if ($q === null) {
            return response()->json(['data' => []]);
        }

        $pools = [
            'establishment' => GlobalSearch::establishments($q)->take(self::SUGGESTIONS)->map(fn ($e) => $this->establishmentSuggestion($e, $request)),
            'event' => GlobalSearch::events($q)->limit(self::SUGGESTIONS)->get()->map(fn (Event $e) => $this->eventSuggestion($e)),
            'article' => GlobalSearch::articles($q)->limit(self::SUGGESTIONS)->get()->map(fn (Article $a) => $this->articleSuggestion($a)),
        ];

        // Chaque type a sa part ; les places laissées libres vont aux suivants, dans l'ordre des types.
        $picked = collect(self::QUOTAS)->map(fn (int $n, string $type) => $pools[$type]->take($n));
        foreach (array_keys(self::QUOTAS) as $type) {
            $free = self::SUGGESTIONS - $picked->sum(fn (Collection $c) => $c->count());
            if ($free <= 0) {
                break;
            }
            $picked[$type] = $pools[$type]->take($picked[$type]->count() + $free);
        }

        return response()->json(['data' => $picked->flatten(1)->values()]);
    }

    /**
     * GET /api/v1/search?q=&type=&page=&per_page=
     * Sans type : une section par type (nombre trouvé et premiers résultats). Avec type : ce type, page par page.
     * `search` : texte cherché, type choisi, nombre de résultats en tout et par type (`counts`).
     */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'max:100'],
            'type' => ['nullable', 'in:'.implode(',', GlobalSearch::TYPES)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $q = $this->query($request);
        if ($q === null) {
            throw ValidationException::withMessages(['q' => __('Saisissez au moins 2 caractères pour lancer la recherche.')]);
        }

        $establishments = GlobalSearch::establishments($q);
        $counts = [
            'establishment' => $establishments->count(),
            'event' => GlobalSearch::events($q)->count(),
            'article' => GlobalSearch::articles($q)->count(),
        ];
        $search = ['query' => $q, 'total' => array_sum($counts), 'counts' => $counts];

        if (! ($type = $data['type'] ?? null)) {
            $sections = [
                ['type' => 'establishment', 'total' => $counts['establishment'], 'items' => EstablishmentResource::collection($establishments->take(self::PER_SECTION))->resolve($request)],
                ['type' => 'event', 'total' => $counts['event'], 'items' => EventResource::collection(GlobalSearch::events($q)->limit(self::PER_SECTION)->get())->resolve($request)],
                ['type' => 'article', 'total' => $counts['article'], 'items' => ArticleResource::collection(GlobalSearch::articles($q)->limit(self::PER_SECTION)->get())->resolve($request)],
            ];

            return response()->json(['data' => $sections, 'search' => $search + ['type' => null]]);
        }

        $perPage = (int) ($data['per_page'] ?? 20);
        $page = $type === 'establishment'
            ? new LengthAwarePaginator(
                $establishments->forPage(LengthAwarePaginator::resolveCurrentPage(), $perPage)->values(),
                $establishments->count(), $perPage, null, ['path' => $request->url()])
            : ($type === 'event' ? GlobalSearch::events($q) : GlobalSearch::articles($q))->paginate($perPage);
        $page->withQueryString();
        $resource = match ($type) {
            'establishment' => EstablishmentResource::class,
            'event' => EventResource::class,
            'article' => ArticleResource::class,
        };

        return $resource::collection($page)->additional(['search' => $search + ['type' => $type]])->response();
    }

    /** Texte cherché, espaces superflus retirés ; null s'il est trop court. */
    private function query(Request $request): ?string
    {
        $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $q = preg_replace('/\s+/u', ' ', trim((string) $request->query('q', '')));

        return mb_strlen($q) >= GlobalSearch::MIN_LENGTH ? $q : null;
    }

    /** @return array<string, mixed> */
    private function establishmentSuggestion($e, Request $request): array
    {
        $card = (new EstablishmentResource($e))->resolve($request);

        return [
            'type' => 'establishment',
            'id' => $card['id'],
            'title' => $card['name'],
            'subtitle' => collect([$this->sectorName($card['sector']), $card['city']])->filter()->implode(' · ') ?: null,
            'image' => $card['image'],
            'sector' => $card['sector'],
            'path' => $card['path'],
            'web_url' => $card['web_url'],
        ];
    }

    /** @return array<string, mixed> */
    private function eventSuggestion(Event $e): array
    {
        $web = route('events.show', $e->slug);

        return [
            'type' => 'event',
            'id' => $e->id,
            'title' => $e->localized('title'),
            'subtitle' => collect([$e->starts_at?->translatedFormat('j F Y'), $e->city])->filter()->implode(' · ') ?: null,
            'image' => $this->absoluteUrl($e->cover_url),
            'sector' => null,
            'path' => parse_url($web, PHP_URL_PATH),
            'web_url' => $web,
        ];
    }

    /** @return array<string, mixed> */
    private function articleSuggestion(Article $a): array
    {
        $web = route('articles.show', $a->slug_fr);

        return [
            'type' => 'article',
            'id' => $a->id,
            'title' => $a->localized('title'),
            'subtitle' => $a->category?->localized('name'),
            'image' => $this->absoluteUrl($a->cover_url),
            'sector' => null,
            'path' => parse_url($web, PHP_URL_PATH),
            'web_url' => $web,
        ];
    }

    /** Nom du secteur dans la langue de la requête (une requête pour toutes les suggestions). */
    private function sectorName(?string $slug): ?string
    {
        $this->sectorNames ??= ProviderCategory::whereNull('parent_id')->get(['slug', 'name_fr', 'name_en'])
            ->mapWithKeys(fn ($c) => [$c->slug => app()->getLocale() === 'en' && $c->name_en ? $c->name_en : $c->name_fr]);

        return $slug ? ($this->sectorNames[$slug] ?? null) : null;
    }
}
