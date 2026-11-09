<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Models\Provider;
use App\Services\ProviderStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ProviderAnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $period = ProviderStats::normalizePeriod($request->integer('period', 30));

        $provider = Provider::forUserQuery(Auth::id())->first();

        $totals      = ProviderStats::emptyTotals();
        $prevTotals  = ProviderStats::emptyTotals();
        $chartDates  = [];
        $chartViews  = [];
        $chartClicks = [];

        if ($provider) {
            ['totals' => $totals, 'previous' => $prevTotals, 'rows' => $rows] = app(ProviderStats::class)->summary($provider, $period);

            $chartDates  = $rows->pluck('date')->map(fn ($d) => $d->format('d/m'))->values()->all();
            $chartViews  = $rows->pluck('views_count')->values()->all();
            $chartClicks = $rows->map(fn ($r) => $r->clicks_phone + $r->clicks_website + $r->clicks_direction)->values()->all();
        }

        return view('provider.analytics.index', compact(
            'provider', 'totals', 'prevTotals', 'chartDates', 'chartViews', 'chartClicks', 'period'
        ));
    }
}
