<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    private const BRAND_CACHE_KEY = 'site_settings.brand';

    protected $fillable = [
        'site_name',
        'site_slogan',
        'site_description',
        'logo_url',
        'favicon_url',
        'primary_color',
        'secondary_color',
        'timezone',
        'default_language',
        'maintenance_mode',
        'maintenance_message',
        'maintenance_allowed_ips',
        'maintenance_progress',
        'maintenance_eta',
        'home_destination_article_id',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_mode' => 'boolean',
            'maintenance_progress' => 'integer',
            'home_destination_article_id' => 'integer',
        ];
    }

    public static function singleton(): self
    {
        $model = static::query()->find(1);
        if ($model) {
            return $model;
        }

        // `id` n'est pas mass-assignable (absent de $fillable) : firstOrCreate()
        // l'ignorerait silencieusement et laisserait l'auto-incrément attribuer
        // un id quelconque, cassant tous les `find(1)` de l'application (middleware
        // de maintenance, branding()...). On force donc l'id via affectation directe.
        $model = new static([
            'site_name' => config('app.name'),
            'timezone' => config('app.timezone', 'UTC'),
            'default_language' => 'fr',
            'primary_color' => '#7c3aed',
            'secondary_color' => '#0ea5e9',
            'maintenance_mode' => false,
            'maintenance_message' => null,
            'maintenance_allowed_ips' => null,
            'maintenance_progress' => null,
            'maintenance_eta' => null,
        ]);
        $model->id = 1;
        $model->save();

        static::forgetBrandCache();

        return $model;
    }

    /**
     * @return array{
     *     site_name: string,
     *     site_slogan: ?string,
     *     site_description: ?string,
     *     logo_url: ?string,
     *     favicon_url: ?string,
     *     contact: array<string, ?string>,
     *     social: array<string, ?string>
     * }
     */
    public static function branding(): array
    {
        if (! \App\Support\SchemaCache::hasTable('site_settings')) {
            return static::defaultBranding();
        }

        $brand = Cache::remember(self::BRAND_CACHE_KEY, 3600, function (): array {
            $s = static::query()->find(1);

            return array_merge([
                'site_name' => $s?->site_name ?: config('app.name'),
                'site_slogan' => $s?->site_slogan,
                'site_description' => $s?->site_description,
                'logo_url' => $s?->logo_url,
                'favicon_url' => $s?->favicon_url,
                'maintenance_mode' => (bool) ($s?->maintenance_mode ?? false),
            ], static::contactAndSocialPayload());
        });

        return array_merge($brand, static::charterLogos());
    }

    public static function forgetBrandCache(): void
    {
        Cache::forget(self::BRAND_CACHE_KEY);
    }

    /**
     * @return array{
     *     site_name: string,
     *     site_slogan: ?string,
     *     site_description: ?string,
     *     logo_url: ?string,
     *     favicon_url: ?string,
     *     contact: array<string, ?string>,
     *     social: array<string, ?string>
     * }
     */
    private static function defaultBranding(): array
    {
        return array_merge([
            'site_name' => config('app.name'),
            'site_slogan' => null,
            'site_description' => null,
            'logo_url' => null,
            'favicon_url' => null,
            'maintenance_mode' => false,
        ], static::contactAndSocialPayload(), static::charterLogos());
    }

    /**
     * Charte graphique « Le Joyau » (V1, octobre 2026) : fichiers maîtres du logo, déclinés pour le web
     * dans public/images/brand (fond transparent). Ils priment sur l'ancien logo enregistré en base.
     *
     * @return array<string, string>
     */
    public static function charterLogos(): array
    {
        $v = '?v=2026-10';

        return [
            // Les emplacements historiques du logo sont carrés ou ronds : l'emblème seul y est utilisé ;
            // la version horizontale complète est placée explicitement (en-tête, pied de page, connexion).
            'logo_url' => '/images/brand/emblem.png'.$v,
            'logo_horizontal_url' => '/images/brand/logo-horizontal.png'.$v, // version principale horizontale
            'logo_compact_url' => '/images/brand/logo-horizontal-compact.png'.$v, // sans signature (< 200 px de large)
            'logo_vertical_url' => '/images/brand/logo-vertical.png'.$v, // couvertures, pages d'accueil de compte
            'emblem_url' => '/images/brand/emblem.png'.$v,                // emblème seul (petits formats)
            'favicon_url' => '/images/brand/favicon-32.png'.$v,
            'apple_icon_url' => '/images/brand/apple-touch-icon.png'.$v,
        ];
    }

    /**
     * @return array{contact: array<string, ?string>, social: array<string, ?string>}
     */
    private static function contactAndSocialPayload(): array
    {
        $c = \App\Support\SchemaCache::hasTable('site_contact_settings')
            ? SiteContactSetting::query()->find(1)
            : null;
        $o = \App\Support\SchemaCache::hasTable('site_social_settings')
            ? SiteSocialSetting::query()->find(1)
            : null;

        return [
            'contact' => [
                'phone_1' => $c?->phone_1,
                'phone_2' => $c?->phone_2,
                'email_primary' => $c?->email_primary,
                'email_secondary' => $c?->email_secondary,
                'contact_form_email' => $c?->contact_form_email,
                'opening_hours' => $c?->opening_hours,
                'address' => $c?->address,
                'latitude' => $c?->latitude,
                'longitude' => $c?->longitude,
            ],
            'social' => [
                'facebook_url' => $o?->facebook_url,
                'twitter_url' => $o?->twitter_url,
                'linkedin_url' => $o?->linkedin_url,
                'instagram_url' => $o?->instagram_url,
                'youtube_url' => $o?->youtube_url,
                'tiktok_url' => $o?->tiktok_url,
                'whatsapp_phone' => $o?->whatsapp_phone,
            ],
        ];
    }

    public static function whatsappHref(?string $phone): ?string
    {
        if (! $phone) {
            return null;
        }
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (strlen($digits) < 8) {
            return null;
        }

        return 'https://wa.me/'.$digits;
    }

    /**
     * @return string[]
     */
    public function allowedIpsList(): array
    {
        $raw = (string) ($this->maintenance_allowed_ips ?? '');
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[\s,;]+/', $raw) ?: [];

        return array_values(array_filter(array_map(static fn ($ip) => trim($ip), $parts), static fn ($ip) => $ip !== ''));
    }
}
