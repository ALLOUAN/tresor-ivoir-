<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pouls du planificateur : l'administration est alertée si le cron `schedule:run` ne tourne plus
// (sans lui : réservations jamais expirées, fonds jamais libérés, sauvegardes absentes).
Schedule::call(fn () => \Illuminate\Support\Facades\Cache::forever('scheduler:last_run', now()->toIso8601String()))
    ->everyMinute()->name('scheduler-heartbeat')->withoutOverlapping();

Schedule::command('subscriptions:notify-expiring')->dailyAt('08:00');
Schedule::command('articles:publish-scheduled')->everyFiveMinutes();
Schedule::command('wallet:release-pending')->dailyAt('06:00');
Schedule::command('reservations:expire-stale')->hourly();
Schedule::command('ical:sync')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('reviews:request')->dailyAt('10:00')->withoutOverlapping();
Schedule::command('providers:response-stats')->dailyAt('04:30')->withoutOverlapping();
Schedule::command('payouts:auto-transfer')->everyTenMinutes()->withoutOverlapping();
Schedule::command('art:release-pending')->dailyAt('06:30');
Schedule::command('tours:process')->dailyAt('07:00')->withoutOverlapping();
// Alertes des membres de l'application (notifications push et espace du site).
Schedule::command('alerts:send nearby-events')->dailyAt('09:00')->withoutOverlapping();
Schedule::command('alerts:send suggestions')->weeklyOn(6, '10:00')->withoutOverlapping();
Schedule::command('leisure:waitlist')->everyTenMinutes()->withoutOverlapping();
// Comptes clients / prestataires jamais confirmés par e-mail : supprimés 30 jours après leur création (sans activité).
// Audience du site : lignes journalières anonymes conservées 400 jours.
Schedule::call(fn () => app(\App\Services\SiteAudience::class)->prune())->dailyAt('03:15')->name('site-audience-prune')->onOneServer();
Schedule::command('accounts:purge-unverified')->dailyAt('02:30')->withoutOverlapping()->onOneServer();

// Sauvegarde (audit DB-06) : dump base de données + fichiers uploadés (storage/app/public)
// + .env, purge des sauvegardes selon la stratégie de rétention configurée, puis contrôle
// de santé (âge/poids) qui notifie par e-mail uniquement en cas d'anomalie. Stockée sur le
// disque local par défaut faute de stockage distant configuré (cf. audit ARCH-05) — à
// pointer vers un disque S3-compatible dès qu'un tel stockage sera disponible, sans quoi
// une panne serveur emporte à la fois les données et leur sauvegarde.
Schedule::command('backup:run')->dailyAt('03:00')->onOneServer();
Schedule::command('backup:clean')->dailyAt('03:45')->onOneServer();
Schedule::command('backup:monitor')->dailyAt('04:00')->onOneServer();
