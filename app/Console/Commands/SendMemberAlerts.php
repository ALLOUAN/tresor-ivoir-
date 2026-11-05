<?php

namespace App\Console\Commands;

use App\Services\Alerts\MemberAlerts;
use Illuminate\Console\Command;

/** Alertes planifiées des membres : événements à proximité (chaque jour), nouvelles suggestions (chaque semaine). */
class SendMemberAlerts extends Command
{
    protected $signature = 'alerts:send {kind : nearby-events | suggestions}';

    protected $description = 'Envoie les alertes « événement à proximité » ou « nouvelles suggestions » aux membres de l\'application';

    public function handle(MemberAlerts $alerts): int
    {
        $sent = match ($this->argument('kind')) {
            'nearby-events' => $alerts->nearbyEvents(),
            'suggestions' => $alerts->newSuggestions(),
            default => null,
        };
        if ($sent === null) {
            $this->error('Type inconnu : nearby-events ou suggestions.');

            return self::INVALID;
        }
        $this->info("{$sent} alerte(s) envoyée(s).");

        return self::SUCCESS;
    }
}
