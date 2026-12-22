<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Bandeau d'une section de la page d'accueil : photo, filigrane et textes (français / anglais).
 * Ce qui n'est pas renseigné garde la valeur par défaut du site (fichier dans public/images, texte traduit).
 */
class HomeSectionBanner extends Model
{
    /**
     * Sections gérables : clé => [libellé, photo par défaut, id de la section sur l'accueil,
     * textes propres à la section (clé => libellé dans l'administration)].
     */
    public const SECTIONS = [
        'annuaire' => ['label' => 'Annuaire des prestataires', 'default' => 'images/nearby/annuaire-hero.jpg', 'anchor' => 'annuaire', 'extras' => [
            'stat_label' => 'Repère « Adresses vérifiées »',
            'all_label' => 'Tuile « Toutes les adresses »',
            'featured_title' => 'Titre « Nos adresses à la une »',
        ]],
        'regions' => ['label' => 'Régions touristiques', 'default' => 'images/nearby/regions-hero.jpg', 'anchor' => 'regions-touristiques'],
        'cultures' => ['label' => 'Cultures ivoiriennes', 'default' => 'images/cultures/hero.jpg', 'anchor' => 'cultures-ivoiriennes'],
        'evenements' => ['label' => 'Événements', 'default' => 'images/evenements/hero.jpg', 'anchor' => 'evenements'],
        'art' => ['label' => 'Art & Créations', 'default' => 'images/art/hero.jpg', 'anchor' => 'art-creations'],
    ];

    /** Textes communs à tous les bandeaux : clé => [libellé dans l'administration, longueur maximale]. */
    public const TEXT_FIELDS = [
        'badge' => ['Badge (au-dessus du titre)', 120],
        'title_a' => ['Titre — première partie', 120],
        'title_b' => ['Titre — seconde partie', 120],
        'lead_1' => ['Texte — 1re ligne', 220],
        'lead_2' => ['Texte — 2e ligne', 220],
        'button' => ['Bouton', 60],
    ];

    /**
     * Textes affichés par défaut (repris de welcome.blade.php), montrés en exemple dans l'administration.
     * « null » : texte calculé automatiquement par la page (titre des régions, des événements).
     */
    public const DEFAULT_TEXTS = [
        'annuaire' => ['badge' => 'Annuaire des prestataires', 'title_a' => 'Les meilleures adresses', 'title_b' => 'de Côte d\'Ivoire', 'lead_1' => 'Hôtels, restaurants, guides touristiques, artisans…', 'lead_2' => 'Découvrez notre sélection d\'adresses de qualité, vérifiées et notées.', 'button' => 'Explorer l\'annuaire', 'stat_label' => 'Adresses vérifiées', 'all_label' => 'Toutes les adresses', 'featured_title' => 'Nos adresses à la une'],
        'regions' => ['badge' => 'Voyage en Côte d\'Ivoire', 'title_a' => null, 'title_b' => null, 'lead_1' => 'Plages, parcs nationaux, monuments historiques…', 'lead_2' => 'Explorez les régions de Côte d\'Ivoire et leurs merveilles.', 'button' => 'Explorer les régions'],
        'cultures' => ['badge' => 'Patrimoine vivant', 'title_a' => 'Cultures', 'title_b' => 'Ivoiriennes', 'lead_1' => 'Peuples, traditions, masques, gastronomie…', 'lead_2' => 'Plongez dans la richesse des 60 ethnies de Côte d\'Ivoire.', 'button' => 'Explorer les cultures'],
        'evenements' => ['badge' => 'Agenda culturel & touristique', 'title_a' => null, 'title_b' => null, 'lead_1' => 'Festivals, expositions, spectacles, salons, rencontres…', 'lead_2' => 'Vivez les temps forts de la culture en Côte d\'Ivoire.', 'button' => 'Voir l\'agenda'],
        'art' => ['badge' => 'Galerie d\'artistes', 'title_a' => 'Art &', 'title_b' => 'Créations', 'lead_1' => 'Peintures, sculptures, mode, artisanat, design…', 'lead_2' => 'Découvrez les talents ivoiriens et leurs créations uniques.', 'button' => 'Explorer la galerie'],
    ];

    public const DEFAULT_WATERMARK = 'images/brand/filigrane-ci.webp';

    protected $fillable = [
        'section_key', 'image_url', 'is_active', 'texts', 'watermark_url',
    ];

    private static ?Collection $cache = null;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'texts' => 'array',
        ];
    }

    /** Ligne de la section (créée à la volée). */
    public static function forSection(string $key): self
    {
        abort_unless(isset(self::SECTIONS[$key]), 404);

        return static::query()->firstOrCreate(['section_key' => $key], ['is_active' => true]);
    }

    /** Champs de texte modifiables d'une section : communs + propres à la section. */
    public static function textFieldsFor(string $key): array
    {
        $fields = self::TEXT_FIELDS;
        foreach (self::SECTIONS[$key]['extras'] ?? [] as $field => $label) {
            $fields[$field] = [$label, 120];
        }

        return $fields;
    }

    public function isVisible(): bool
    {
        return $this->is_active && (bool) $this->image_url;
    }

    public function defaultUrl(): string
    {
        return asset(self::SECTIONS[$this->section_key]['default']);
    }

    /** Lignes de toutes les sections, lues une seule fois par requête. */
    private static function rows(): Collection
    {
        if (self::$cache === null) {
            self::$cache = Schema::hasTable('home_section_banners')
                ? static::query()->get()->keyBy('section_key')
                : new Collection();
        }

        return self::$cache;
    }

    /** Image à afficher sur l'accueil : la bannière choisie si elle est active, sinon la photo par défaut. */
    public static function urlFor(string $key): string
    {
        $row = self::rows()->get($key);

        return $row && $row->isVisible() ? $row->image_url : asset(self::SECTIONS[$key]['default']);
    }

    /** Filigrane du bandeau : celui choisi dans l'administration, sinon la carte de la Côte d'Ivoire. */
    public static function watermarkFor(?string $key): string
    {
        $row = $key ? self::rows()->get($key) : null;

        return $row && $row->watermark_url ? $row->watermark_url : asset(self::DEFAULT_WATERMARK);
    }

    /**
     * Texte d'un bandeau dans la langue courante. Sans texte saisi dans cette langue,
     * le texte par défaut du site ($default, déjà traduit) est affiché.
     */
    public static function text(?string $key, string $field, ?string $default): ?string
    {
        $texts = $key ? (self::rows()->get($key)?->texts ?? []) : [];
        $value = $texts[$field][app()->getLocale() === 'en' ? 'en' : 'fr'] ?? null;

        return is_string($value) && trim($value) !== '' ? $value : $default;
    }
}
