<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Bannière (photo d'en-tête) d'une section de la page d'accueil.
 * Sans image active, la section garde sa photo par défaut (fichier dans public/images).
 */
class HomeSectionBanner extends Model
{
    /** Sections gérables : clé => [libellé, photo par défaut, id de la section sur l'accueil]. */
    public const SECTIONS = [
        'annuaire' => ['label' => 'Annuaire des prestataires', 'default' => 'images/nearby/annuaire-hero.jpg', 'anchor' => 'annuaire'],
        'regions' => ['label' => 'Régions touristiques', 'default' => 'images/nearby/regions-hero.jpg', 'anchor' => 'regions-touristiques'],
        'cultures' => ['label' => 'Cultures ivoiriennes', 'default' => 'images/cultures/hero.jpg', 'anchor' => 'cultures-ivoiriennes'],
        'evenements' => ['label' => 'Événements', 'default' => 'images/evenements/hero.jpg', 'anchor' => 'evenements'],
        'art' => ['label' => 'Art & Créations', 'default' => 'images/art/hero.jpg', 'anchor' => 'art-creations'],
    ];

    protected $fillable = [
        'section_key', 'image_url', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /** Ligne de la section (créée à la volée). */
    public static function forSection(string $key): self
    {
        abort_unless(isset(self::SECTIONS[$key]), 404);

        return static::query()->firstOrCreate(['section_key' => $key], ['is_active' => true]);
    }

    public function isVisible(): bool
    {
        return $this->is_active && (bool) $this->image_url;
    }

    public function defaultUrl(): string
    {
        return asset(self::SECTIONS[$this->section_key]['default']);
    }

    /** Image à afficher sur l'accueil : la bannière choisie si elle est active, sinon la photo par défaut. */
    public static function urlFor(string $key): string
    {
        static $rows = null;

        if ($rows === null) {
            $rows = Schema::hasTable('home_section_banners')
                ? static::query()->get()->keyBy('section_key')
                : new Collection();
        }

        $row = $rows->get($key);

        return $row && $row->isVisible() ? $row->image_url : asset(self::SECTIONS[$key]['default']);
    }
}
