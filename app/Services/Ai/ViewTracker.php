<?php

namespace App\Services\Ai;

use App\Services\Ai\Analytics\ProviderAnalyticsCollector;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Consultation d'une fiche, commune au site (middleware TrackInteractions) et à l'application (POST /api/v1/interactions) :
 * signal du filtrage collaboratif et statistiques du prestataire (une vue par visiteur et par demi-heure).
 */
class ViewTracker
{
    /** Type de fiche => table. */
    public const TABLES = [
        'provider' => 'providers',
        'accommodation' => 'accommodations',
        'restaurant' => 'restaurants',
        'site' => 'tourist_sites',
        'event' => 'events',
        'leisure' => 'leisure_venues',
        'experience' => 'tourist_experiences',
        'agency' => 'travel_agencies',
        'transport' => 'transport_companies',
    ];

    public function __construct(private readonly InteractionStore $store) {}

    /** Suivi activé (IA ou statistiques des prestataires). */
    public static function enabled(): bool
    {
        return (config('ai.enabled', true) && config('ai.tracking', true)) || (bool) config('ai.analytics.collect', true);
    }

    public function record(string $actor, string $type, int $id): void
    {
        if (config('ai.enabled', true) && config('ai.tracking', true)) {
            $this->store->record($actor, $type.':'.$id, 'view');
        }

        if (config('ai.analytics.collect', true) && Cache::add('pv.'.sha1($actor.'|'.$type.':'.$id), 1, 1800)) {
            $collector = app(ProviderAnalyticsCollector::class);
            $providerId = $collector->providerIdFor($type, $id);
            if ($providerId) {
                $collector->recordView($providerId);
            }
        }
    }

    /** La fiche existe-t-elle ? (une consultation inventée ne doit pas fausser le moteur). */
    public static function exists(string $type, int $id): bool
    {
        return isset(self::TABLES[$type]) && DB::table(self::TABLES[$type])->where('id', $id)->exists();
    }
}
