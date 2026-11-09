<?php

namespace App\Http\Controllers\Api\V1\Magazine;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ArticleDetailResource;
use App\Http\Resources\Api\V1\ArticleResource;
use App\Models\Article;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Magazine : mêmes règles que la page /articles du site — articles publiés, les plus récents d'abord. */
class ArticleController extends Controller
{
    /** Articles visibles : publiés et dont la date de publication est passée (une parution programmée reste cachée). */
    private function published(): Builder
    {
        return Article::query()->where('status', 'published')->where('published_at', '<=', now());
    }

    /** GET /api/v1/article-categories — catégories actives, avec leur nombre d'articles visibles. */
    public function categories(): JsonResponse
    {
        $counts = $this->published()->selectRaw('category_id, count(*) as total')->groupBy('category_id')->pluck('total', 'category_id');

        return response()->json([
            'data' => ArticleCategory::where('is_active', true)->orderBy('sort_order')->get()->map(fn (ArticleCategory $c) => [
                'slug' => $c->slug,
                'name' => $c->localized('name'),
                'articles_count' => (int) ($counts[$c->id] ?? 0),
            ])->values(),
        ]);
    }

    /** GET /api/v1/articles?categorie=slug&q=texte&a_la_une=1&page=&per_page= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate([
            'categorie' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
            'a_la_une' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = $this->published()->with('category')->latest('published_at')->orderByDesc('id');

        if (! empty($v['categorie'])) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $v['categorie']));
        }
        if (! empty($v['q'])) {
            $term = $v['q'];
            $query->where(fn ($w) => $w->where('title_fr', 'like', "%{$term}%")->orWhere('excerpt_fr', 'like', "%{$term}%"));
        }
        if ($request->boolean('a_la_une')) {
            $query->where('is_featured', true);
        }

        return ArticleResource::collection($query->paginate($v['per_page'] ?? 12)->withQueryString());
    }

    /** GET /api/v1/articles/{slug} — article complet (consultation comptée comme sur le site) et 3 articles voisins. */
    public function show(string $slug): ArticleDetailResource
    {
        $article = $this->published()->with(['category', 'author', 'tags', 'media', 'sponsor'])->where('slug_fr', $slug)->firstOrFail();
        $article->increment('views_count');

        $related = $this->published()->with('category')->where('category_id', $article->category_id)
            ->where('id', '!=', $article->id)->latest('published_at')->take(3)->get();

        return new ArticleDetailResource($article, $related);
    }
}
