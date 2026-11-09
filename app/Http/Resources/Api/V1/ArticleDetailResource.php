<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Article complet (/articles/{slug} du site) : la carte, plus le contenu HTML (nettoyé à l'écriture), l'auteur, le
 * sponsor, les étiquettes, les photos de la galerie et les articles de la même catégorie.
 */
class ArticleDetailResource extends ArticleResource
{
    /** @param  Collection<int, Article>  $related */
    public function __construct(Article $article, private readonly Collection $related)
    {
        parent::__construct($article);
    }

    public function toArray(Request $request): array
    {
        // Comme le site : le compte « Super Admin » n'est jamais affiché ; l'application écrit alors « Rédaction ».
        $author = trim((string) $this->author?->full_name);

        return [
            ...parent::toArray($request),
            'content_html' => $this->absoluteLinks((string) $this->localized('content')),
            'author' => $author === '' || strcasecmp($author, 'Super Admin') === 0 ? null : $author,
            'sponsor' => $this->is_sponsored && $this->sponsor ? $this->sponsor->name : null,
            'tags' => $this->tags->map(fn ($t) => ['slug' => $t->slug, 'name' => $t->localized('name')])->values(),
            'photos' => MediaResource::collection(
                $this->media->where('type', 'image')->filter(fn ($m) => ! empty($m->url) && $m->url !== $this->cover_url)->sortBy('sort_order')->values()
            ),
            'related' => ArticleResource::collection($this->related),
        ];
    }

    /** Images et liens du contenu écrits « /storage/… » : adresse complète, le téléphone ne connaît pas le site. */
    private function absoluteLinks(string $html): string
    {
        return preg_replace_callback('#\b(src|href)=(["\'])/(?!/)#i', fn ($m) => $m[1].'='.$m[2].url('/').'/', $html) ?? $html;
    }
}
