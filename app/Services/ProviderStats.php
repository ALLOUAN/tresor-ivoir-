<?php

namespace App\Services;

use App\Models\Provider;
use App\Models\ProviderAnalytic;
use Illuminate\Support\Collection;

/** Fréquentation d'une fiche sur une période et la période précédente : partagé par l'espace du site et l'application. */
class ProviderStats
{
    public const PERIODS = [7, 30, 90];

    public static function normalizePeriod(int $period): int
    {
        return in_array($period, self::PERIODS, true) ? $period : 30;
    }

    /** @return array{views:int,clicks_phone:int,clicks_website:int,clicks_direction:int,new_reviews:int,search_appearances:int} */
    public static function emptyTotals(): array
    {
        return ['views' => 0, 'clicks_phone' => 0, 'clicks_website' => 0, 'clicks_direction' => 0, 'new_reviews' => 0, 'search_appearances' => 0];
    }

    /** @return array{totals: array<string,int>, previous: array<string,int>, rows: Collection<int,ProviderAnalytic>} */
    public function summary(Provider $provider, int $period): array
    {
        $rows = ProviderAnalytic::where('provider_id', $provider->id)
            ->where('date', '>=', now()->subDays($period - 1)->toDateString())
            ->orderBy('date')
            ->get();

        $prev = ProviderAnalytic::where('provider_id', $provider->id)
            ->where('date', '>=', now()->subDays($period * 2 - 1)->toDateString())
            ->where('date', '<', now()->subDays($period - 1)->toDateString())
            ->get();

        return [
            'totals' => [
                'views' => (int) $rows->sum('views_count'),
                'clicks_phone' => (int) $rows->sum('clicks_phone'),
                'clicks_website' => (int) $rows->sum('clicks_website'),
                'clicks_direction' => (int) $rows->sum('clicks_direction'),
                'new_reviews' => (int) $rows->sum('new_reviews'),
                'search_appearances' => (int) $rows->sum('search_appearances'),
            ],
            'previous' => [
                'views' => (int) $prev->sum('views_count'),
                'clicks_phone' => (int) $prev->sum('clicks_phone'),
                'clicks_website' => (int) $prev->sum('clicks_website'),
            ],
            'rows' => $rows,
        ];
    }
}
