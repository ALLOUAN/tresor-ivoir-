<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Models\ProviderAnalytic;
use App\Services\Ai\Analytics\InsightsReport;
use App\Services\Ai\Analytics\PlanAccess;
use App\Services\ProviderStats;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Statistiques d'une fiche, mêmes règles que l'espace prestataire du site : fréquentation pour tous ; l'analyse
 * avancée (prévision, comparaison à la catégorie, suggestions) selon le forfait — Silver 30 jours et 3 suggestions,
 * Gold 90 jours, demande de réservation et toutes les suggestions — et pour le propriétaire de la fiche seulement.
 */
class ProviderStatsController extends Controller
{
    /** GET /api/v1/provider/stats?period=7|30|90 */
    public function show(Request $request, ProviderStats $stats, PlanAccess $plans, InsightsReport $reports): JsonResponse
    {
        $v = $request->validate(['period' => ['nullable', 'integer', 'in:'.implode(',', ProviderStats::PERIODS)]]);
        $provider = Provider::forUser($request->user()->id);
        abort_unless($provider, 403, __('Aucune fiche prestataire trouvée.'));

        $period = ProviderStats::normalizePeriod((int) ($v['period'] ?? 30));
        $summary = $stats->summary($provider, $period);
        $plan = $plans->for((int) $provider->id);
        $isOwner = (int) $provider->user_id === (int) $request->user()->id;
        $advanced = $isOwner && $plan['rank'] >= 2 && config('ai.enabled', true);
        $report = $advanced ? $reports->build(DB::table('providers')->where('id', $provider->id)->first()) : null;

        return response()->json(['data' => [
            'provider' => $provider->name,
            'plan' => ['name' => $plan['plan'], 'level' => $plan['level'], 'rank' => $plan['rank']],
            'period' => $period,
            'totals' => $summary['totals'],
            'previous' => $summary['previous'],
            'chart' => $summary['rows']->map(fn (ProviderAnalytic $r) => [
                'date' => $r->date->toDateString(),
                'views' => (int) $r->views_count,
                'clicks' => (int) $r->clicks_phone + (int) $r->clicks_website + (int) $r->clicks_direction,
            ])->values(),
            'insights' => $report ? $this->insights($report) : null,
        ]]);
    }

    /** @param array<string,mixed> $r */
    private function insights(array $r): array
    {
        $gold = $r['rank'] >= 3;
        $forecast = $r['forecast'] ?? [];
        $bookings = $r['bookings'] ?? null;
        $bench = $r['benchmark'] ?? [];

        return [
            'completeness' => (int) ($r['metrics']['completeness'] ?? 0),
            'forecast' => [
                'status' => $forecast['status'] ?? 'insufficient',
                'message' => $forecast['message'] ?? null,
                'confidence' => $forecast['confidence'] ?? null,
                'simulated' => ($forecast['simulated_share'] ?? 0) > 0,
                'points' => collect($forecast['forecast'] ?? [])->take($gold ? 90 : 30)
                    ->map(fn (array $f) => ['date' => (string) $f['date'], 'value' => (float) $f['yhat'], 'low' => (float) $f['lo'], 'high' => (float) $f['hi']])->values(),
            ],
            'bookings' => $bookings ? [
                'status' => $bookings['status'],
                'message' => $bookings['message'] ?? null,
                'weeks' => collect($bookings['forecast'] ?? [])
                    ->map(fn (array $w) => ['from' => (string) $w['from'], 'value' => (float) $w['yhat'], 'low' => (float) $w['lo'], 'high' => (float) $w['hi']])->values(),
            ] : null,
            'benchmark' => [
                'scope' => $bench['scope'] ?? 'none',
                'scope_label' => $bench['scope_label'] ?? '',
                'peers' => (int) ($bench['peers'] ?? 0),
                'rows' => collect($bench['rows'] ?? [])->map(fn (array $row) => [
                    'label' => $row['label'],
                    'unit' => (string) ($row['unit'] ?? ''),
                    'mine' => (float) $row['mine'],
                    'median' => (float) $row['median'],
                    'top_quartile' => $gold ? (float) $row['top_quartile'] : null,
                    'percentile' => isset($row['percentile']) ? (int) $row['percentile'] : null,
                ])->values(),
            ],
            'advice' => collect($r['advice'] ?? [])->map(fn (array $a) => [
                'impact' => $a['impact'], 'title' => $a['title'], 'evidence' => $a['evidence'], 'action' => $a['action'],
            ])->values(),
            'advice_total' => (int) ($r['advice_total'] ?? 0),
        ];
    }
}
