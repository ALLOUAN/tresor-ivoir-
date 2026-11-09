<?php

namespace App\Http\Controllers\Api\V1\Media;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ComicResource;
use App\Models\Comic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** « Les Astuces de Mian » : mêmes règles que ComicController du site — BD publiées, même ordre. */
class ComicController extends Controller
{
    /**
     * GET /api/v1/comics?rubrique= — toutes les BD publiées (quelques dizaines : pas de pages) ; meta.categories : les
     * rubriques du site avec leur nombre de BD.
     */
    public function index(Request $request): JsonResponse
    {
        $v = $request->validate(['rubrique' => ['nullable', 'in:'.implode(',', array_keys(Comic::CATEGORIES))]]);
        $all = Comic::published()->ordered()->get();
        $counts = $all->countBy('category');
        $comics = ! empty($v['rubrique']) ? $all->where('category', $v['rubrique'])->values() : $all;

        return response()->json([
            'data' => ComicResource::collection($comics)->resolve($request),
            'meta' => [
                'total' => $all->count(),
                'categories' => collect(Comic::CATEGORIES)->map(fn (array $c, string $key) => [
                    'key' => $key, 'label' => __($c['label']), 'count' => (int) ($counts[$key] ?? 0),
                ])->values(),
            ],
        ]);
    }

    /**
     * GET /api/v1/comics/{slug} — planches dans l'ordre de lecture (lecture comptée comme sur le site), BD suivante
     * (même rubrique d'abord) et 4 autres BD.
     */
    public function show(Request $request, string $slug): JsonResponse
    {
        $comic = Comic::published()->where('slug', $slug)->firstOrFail();
        $comic->increment('views_count');

        $others = Comic::published()->whereKeyNot($comic->id)->ordered()->get();
        $next = $others->firstWhere('category', $comic->category) ?? $others->first();
        $absolute = fn (?string $u) => $u === null ? null : (preg_match('#^https?://#i', $u) ? $u : url($u));

        return response()->json(['data' => [
            ...ComicResource::make($comic)->resolve($request),
            'pages' => array_map($absolute, $comic->pageUrls()),
            'next' => $next ? ComicResource::make($next)->resolve($request) : null,
            'others' => ComicResource::collection($others->take(4))->resolve($request),
        ]]);
    }
}
