<?php

namespace App\Http\Controllers\Api\V1\Media;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\FilmDetailResource;
use App\Http\Resources\Api\V1\FilmResource;
use App\Http\Resources\Api\V1\VideoResource;
use App\Models\Film;
use App\Models\Video;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/**
 * Médiathèque : vidéos (/mediatheque/videos) et « Cinéma d'Ivoire » (/cinema-d-ivoire), mêmes règles que le site
 * (VideoController, FilmController) — contenus publiés seulement, même ordre.
 */
class MediaController extends Controller
{
    /** GET /api/v1/video-categories — rubriques du site, avec leur nombre de vidéos publiées. */
    public function videoCategories(): JsonResponse
    {
        $counts = Video::published()->select('category', DB::raw('count(*) as n'))->groupBy('category')->pluck('n', 'category');

        return response()->json([
            'data' => collect(Video::CATEGORIES)->map(fn (array $c, string $key) => [
                'key' => $key,
                'label' => __($c['label']),
                'count' => (int) ($counts[$key] ?? 0),
            ])->values(),
        ]);
    }

    /** GET /api/v1/videos?rubrique=&page=&per_page= — mises en avant d'abord, puis l'ordre choisi, puis les plus récentes. */
    public function videos(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'rubrique' => ['nullable', 'string', 'in:'.implode(',', array_keys(Video::CATEGORIES))],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        return VideoResource::collection(
            Video::published()->with('city')
                ->when($v['rubrique'] ?? null, fn ($q, $c) => $q->where('category', $c))
                ->orderByDesc('is_featured')->orderBy('sort_order')->orderByDesc('published_at')->orderByDesc('id')
                ->paginate($v['per_page'] ?? 20)->withQueryString()
        );
    }

    /** GET /api/v1/videos/{slug} — une vidéo publiée (lien partagé). */
    public function video(string $slug): VideoResource
    {
        return VideoResource::make(Video::published()->with('city')->where('slug', $slug)->firstOrFail());
    }

    /** POST /api/v1/videos/{slug}/vue — lecture lancée dans l'application : une vue de plus (comme sur le site). */
    public function videoView(string $slug): JsonResponse
    {
        $video = Video::published()->where('slug', $slug)->firstOrFail();
        $video->increment('views_count');

        return response()->json(['data' => ['views' => (int) $video->fresh()->views_count]]);
    }

    /** GET /api/v1/film-filters?type= — nombres par type, genres, années et pays présents (filtres de la liste). */
    public function filmFilters(Request $request): JsonResponse
    {
        $v = $request->validate(['type' => ['nullable', 'in:'.implode(',', array_keys(Film::KINDS))]]);
        $base = Film::published()->when($v['type'] ?? null, fn ($q, $k) => $q->where('kind', $k));
        $facet = fn (string $col) => (clone $base)->whereNotNull($col)->where($col, '!=', '')->distinct()->orderBy($col)->pluck($col)->values();

        return response()->json(['data' => [
            'counts' => ['all' => Film::published()->count()] + collect(Film::KINDS)->map(fn ($m, $k) => Film::published()->where('kind', $k)->count())->all(),
            'genres' => $facet('genre'),
            'years' => (clone $base)->whereNotNull('year')->distinct()->orderByDesc('year')->pluck('year')->map(fn ($y) => (int) $y)->values(),
            'countries' => $facet('country'),
        ]]);
    }

    /** GET /api/v1/films?type=&q=&genre=&annee=&pays=&tri=recents|populaires&page= */
    public function films(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'type' => ['nullable', 'in:'.implode(',', array_keys(Film::KINDS))],
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:60'],
            'annee' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'pays' => ['nullable', 'string', 'max:80'],
            'tri' => ['nullable', 'in:recents,populaires'],
            'a_la_une' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);
        $q = trim((string) ($v['q'] ?? ''));

        return FilmResource::collection(
            Film::published()
                ->when($v['type'] ?? null, fn ($w, $k) => $w->where('kind', $k))
                ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', "%{$q}%")
                    ->orWhere('director', 'like', "%{$q}%")->orWhere('synopsis', 'like', "%{$q}%")))
                ->when($v['genre'] ?? null, fn ($w, $g) => $w->where('genre', $g))
                ->when($v['annee'] ?? null, fn ($w, $y) => $w->where('year', $y))
                ->when($v['pays'] ?? null, fn ($w, $c) => $w->where('country', $c))
                ->when($request->boolean('a_la_une'), fn ($w) => $w->where('is_featured', true))
                ->when(($v['tri'] ?? null) === 'populaires',
                    fn ($w) => $w->orderByDesc('views_count')->orderByDesc('clicks_count')->orderByDesc('id'),
                    fn ($w) => $w->ordered())
                ->paginate($v['per_page'] ?? 24)->withQueryString()
        );
    }

    /** GET /api/v1/films/{slug} — fiche (consultation comptée) et 4 films voisins (même type d'abord, comme le site). */
    public function film(string $slug): FilmDetailResource
    {
        $film = Film::published()->where('slug', $slug)->firstOrFail();
        $film->increment('views_count');

        $related = Film::published()->whereKeyNot($film->id)->where('kind', $film->kind)->ordered()->take(4)->get();
        if ($related->count() < 4) {
            $related = $related->merge(Film::published()->whereKeyNot($film->id)->whereNotIn('id', $related->pluck('id'))->ordered()->take(4 - $related->count())->get());
        }

        return new FilmDetailResource($film, $related);
    }
}
