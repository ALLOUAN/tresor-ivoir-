<?php

namespace App\Support;

use App\Models\Article;
use App\Models\CulturalElement;
use App\Models\Event;
use App\Models\QrLink;

/**
 * Contenus qu'un QR code de l'administration peut viser, et la page où il mène. La page est retrouvée à chaque lecture
 * (un contenu renommé garde son QR) ; un contenu retiré du site ne mène nulle part (null).
 */
final class QrTargets
{
    /** type => libellé (formulaire de l'administration). */
    public const TYPES = [
        'cultural_element' => 'Élément culturel',
        'establishment' => 'Établissement de l\'annuaire',
        'event' => 'Événement',
        'article' => 'Article du magazine',
        'page' => 'Autre page du site',
    ];

    /**
     * Page visée : titre du contenu, page du site, chemin (navigation dans l'application) ; null si le contenu n'est
     * plus publié.
     *
     * @return array{title: string, web_url: string, path: string}|null
     */
    public static function resolve(QrLink $q): ?array
    {
        [$title, $url] = match ($q->target_type) {
            'cultural_element' => (function () use ($q) {
                $e = CulturalElement::active()->find($q->target_id);

                return $e ? [$e->name, route('cultural.element', $e->slug)] : [null, null];
            })(),
            'establishment' => (function () use ($q) {
                $e = $q->target_sector ? HomeSectorShowcase::query($q->target_sector)?->whereKey($q->target_id)->first() : null;

                return $e ? [$e->name, HomeSectorShowcase::showUrl($e, $q->target_sector)] : [null, null];
            })(),
            'event' => (function () use ($q) {
                $e = Event::where('status', 'published')->find($q->target_id);

                return $e ? [$e->localized('title'), route('events.show', $e->slug)] : [null, null];
            })(),
            'article' => (function () use ($q) {
                $a = Article::where('status', 'published')->where('published_at', '<=', now())->find($q->target_id);

                return $a ? [$a->localized('title'), route('articles.show', $a->slug_fr)] : [null, null];
            })(),
            'page' => $q->target_path ? [$q->label, url($q->target_path)] : [null, null],
            default => [null, null],
        };

        return $url ? ['title' => (string) $title, 'web_url' => $url, 'path' => (string) parse_url($url, PHP_URL_PATH)] : null;
    }

    /**
     * Contenus d'un type dont le nom contient [$q] (choix dans le formulaire de l'administration), 20 au plus.
     *
     * @return list<array{id: int, sector: ?string, name: string}>
     */
    public static function search(string $type, string $q): array
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim($q)).'%';

        return match ($type) {
            'cultural_element' => CulturalElement::active()->where('name', 'like', $like)->orderBy('name')->limit(20)->get()
                ->map(fn ($e) => ['id' => $e->id, 'sector' => null, 'name' => $e->name])->all(),
            'event' => Event::where('status', 'published')->where('title_fr', 'like', $like)->orderByDesc('starts_at')->limit(20)->get()
                ->map(fn ($e) => ['id' => $e->id, 'sector' => null, 'name' => $e->title_fr.' ('.$e->starts_at?->format('d/m/Y').')'])->all(),
            'article' => Article::where('status', 'published')->where('title_fr', 'like', $like)->latest('published_at')->limit(20)->get()
                ->map(fn ($a) => ['id' => $a->id, 'sector' => null, 'name' => $a->title_fr])->all(),
            'establishment' => collect(HomeSectorShowcase::sectorSlugs())
                ->flatMap(fn (string $s) => HomeSectorShowcase::query($s)->where('name', 'like', $like)->limit(20)->get()
                    ->map(fn ($e) => ['id' => $e->id, 'sector' => $s, 'name' => $e->name.' — '.($e->city?->name ?? $s)]))
                ->sortBy('name')->take(20)->values()->all(),
            default => [],
        };
    }
}
