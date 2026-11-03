<?php

namespace App\Http\Middleware;

use App\Services\Ai\InteractionStore;
use App\Services\Ai\ViewTracker;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enregistre la consultation d'une fiche publique (signal du filtrage collaboratif).
 * Sans effet si AI_TRACKING=false, si le navigateur envoie « Do Not Track », pour les robots,
 * le back-office et les pages qui ne sont pas des fiches. N'altère jamais la réponse.
 */
class TrackInteractions
{
    /** nom de route => [type de fiche, paramètre de route] (tables : ViewTracker::TABLES) */
    private const ROUTES = [
        'providers.show' => ['provider', 'slug'],
        'accommodations.show' => ['accommodation', 'accommodation'],
        'restaurant.show' => ['restaurant', 'slug'],
        'tourist.site' => ['site', 'slug'],
        'events.show' => ['event', 'slug'],
        'leisure.show' => ['leisure', 'slug'],
        'tourist-experience.show' => ['experience', 'slug'],
        'travel-agency.show' => ['agency', 'slug'],
        'transport-company.show' => ['transport', 'slug'],
    ];

    public function __construct(private readonly InteractionStore $store, private readonly ViewTracker $tracker) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->track($request, $response);
        } catch (\Throwable $e) {
            report($e);   // le suivi ne doit jamais casser une page
        }

        return $response;
    }

    private function track(Request $request, Response $response): void
    {
        if (! ViewTracker::enabled()
            || ! $request->isMethod('GET') || $request->ajax() || $request->header('DNT') === '1'
            || $response->getStatusCode() !== 200
            || preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|headless/i', (string) $request->userAgent())) {
            return;
        }
        $route = $request->route();
        $name = $route?->getName();
        if (! $name || ! isset(self::ROUTES[$name])) {
            return;
        }
        [$type, $param] = self::ROUTES[$name];
        $value = $route->parameter($param);
        $id = is_object($value) ? $value->getKey() : DB::table(ViewTracker::TABLES[$type])->where('slug', $value)->value('id');
        $actor = $this->store->actorKey($request);
        if (! $id || ! $actor) {
            return;
        }
        $this->tracker->record($actor, $type, (int) $id);
    }
}
