<?php

namespace App\Support;

use App\Http\Controllers\Api\V1\DirectoryController;
use App\Models\Article;
use App\Models\Event;
use App\Models\ProviderCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Recherche globale de l'application : établissements de tous les secteurs de l'annuaire (mêmes listes que
 * l'annuaire, artistes compris), événements à venir ou en cours, articles publiés. Insensible aux accents et à la
 * casse (collation de la base). Les établissements dont le NOM commence par le texte cherché passent en tête.
 */
class GlobalSearch
{
    public const TYPES = ['establishment', 'event', 'article'];

    /** Longueur minimale du texte cherché (comme la recherche du site). */
    public const MIN_LENGTH = 2;

    /** Résultats retenus au plus par secteur (l'annuaire compte quelques dizaines d'adresses par secteur). */
    private const PER_SECTOR = 100;

    /** Motif LIKE du texte cherché, jokers SQL neutralisés. */
    public static function like(string $q): string
    {
        return '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
    }

    /**
     * Établissements trouvés (secteurs actifs de l'annuaire), les plus pertinents d'abord : nom qui commence par le
     * texte, puis nom qui le contient, puis ville, région ou description ; à égalité, la meilleure note.
     *
     * @return Collection<int, Model>
     */
    public static function establishments(string $q): Collection
    {
        $like = self::like($q);
        $sectors = ProviderCategory::where('is_active', true)->whereNull('parent_id')->pluck('slug');
        $found = collect();

        foreach ($sectors as $slug) {
            $query = DirectoryController::listing($slug);
            if ($query === null) {
                continue;
            }
            $slug === DirectoryController::ART
                ? $query->where(fn (Builder $w) => $w
                    ->where('artist_profiles.display_name', 'like', $like)
                    ->orWhere('artist_profiles.city', 'like', $like)
                    ->orWhere('artist_profiles.tagline', 'like', $like)
                    ->orWhereHas('provider', fn (Builder $p) => $p->where('name', 'like', $like)))
                : $query->where(fn (Builder $w) => $w
                    ->where('name', 'like', $like)
                    ->orWhere('short_description', 'like', $like)
                    ->orWhereHas('city', fn (Builder $c) => $c->where('name', 'like', $like)->orWhere('region_administrative', 'like', $like)));
            $found = $found->concat($query->limit(self::PER_SECTOR)->get());
        }

        $needle = self::fold($q);

        return $found
            ->map(fn (Model $e, int $i) => [$e, self::rank(self::fold((string) ($e->display_name ?? $e->name ?? $e->provider?->name)), $needle), -(float) ($e->provider?->rating_avg ?? 0), $i])
            ->sort(fn ($a, $b) => [$a[1], $a[2], $a[3]] <=> [$b[1], $b[2], $b[3]])
            ->map(fn ($row) => $row[0])
            ->values();
    }

    /**
     * Événements publiés (recherche des listes d'événements) : à venir ou en cours d'abord, du plus proche au plus
     * lointain, puis les passés, du plus récent au plus ancien (on cherche souvent un festival par son nom).
     */
    public static function events(string $q): Builder
    {
        // Même règle que Event::scopeFinished.
        $finished = '((ends_at is not null and ends_at < ?) or (ends_at is null and starts_at < ?))';
        $at = [now(), now()->startOfDay()];

        return Event::query()->with('category')->where('status', 'published')
            ->search(str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q))
            ->orderByRaw("case when {$finished} then 1 else 0 end", $at)
            ->orderByRaw("case when {$finished} then null else starts_at end asc", $at)
            ->orderByDesc('starts_at')
            ->orderBy('id');
    }

    /** Articles publiés dont le titre ou le chapô contient le texte, les titres d'abord puis les plus récents. */
    public static function articles(string $q): Builder
    {
        $like = self::like($q);

        return Article::query()->with('category')
            ->where('status', 'published')->where('published_at', '<=', now())
            ->where(fn (Builder $w) => $w
                ->where('title_fr', 'like', $like)->orWhere('title_en', 'like', $like)
                ->orWhere('excerpt_fr', 'like', $like)->orWhere('excerpt_en', 'like', $like))
            ->orderByRaw('(title_fr like ? or title_en like ?) desc', [$like, $like])
            ->latest('published_at');
    }

    /** 0 : le nom commence par le texte ; 1 : le contient ; 2 : trouvé ailleurs (ville, description). */
    private static function rank(string $name, string $needle): int
    {
        $pos = mb_strpos($name, $needle);

        return match (true) {
            $pos === 0 => 0,
            $pos !== false => 1,
            default => 2,
        };
    }

    /** Minuscules sans accents, pour classer comme la base compare. */
    private static function fold(string $s): string
    {
        return Str::lower(Str::ascii($s));
    }
}
