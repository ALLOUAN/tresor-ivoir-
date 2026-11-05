<?php

namespace App\Services\Alerts;

use App\Http\Controllers\Api\V1\RecommendationController;
use App\Models\Event;
use App\Models\NotificationPreference;
use App\Models\Reservation;
use App\Models\TripPlan;
use App\Models\User;
use App\Notifications\MemberAlertNotification;
use App\Services\Ai\Recommendations;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Alertes des membres (espace du site + notification push) :
 *  - réservation confirmée : dès que l'acompte est payé ;
 *  - événement à proximité : dans la ville du membre (préférences « Pour vous ») dans les 7 jours, ou dans une ville
 *    d'un séjour enregistré, pendant ce séjour ;
 *  - nouvelles suggestions « Pour vous » : au plus une fois par semaine, s'il y en a au moins deux jamais annoncées.
 * Chaque alerte n'est envoyée qu'une fois (table member_alerts). Les deux dernières ne concernent que les membres qui
 * utilisent l'application (au moins un appareil enregistré), pour ne pas encombrer l'espace des autres.
 */
class MemberAlerts
{
    public const BOOKING = 'booking';

    public const NEARBY_EVENT = 'nearby_event';

    public const SUGGESTIONS = 'suggestions';

    /** Types d'alertes, dans l'ordre des réglages. */
    public const TYPES = [self::BOOKING, self::NEARBY_EVENT, self::SUGGESTIONS];

    /** Événements annoncés au plus, par membre et par passage. */
    public const EVENTS_PER_RUN = 2;

    /** Fenêtre « ville du membre » : événements des 7 prochains jours. */
    public const HOME_DAYS = 7;

    /** Séjours enregistrés qui commencent dans les 30 prochains jours. */
    public const TRIP_AHEAD_DAYS = 30;

    public function __construct(private readonly Recommendations $reco) {}

    /** Acompte payé : alerte du membre qui a réservé (sans compte, il a déjà reçu e-mail et SMS). */
    public function bookingConfirmed(Reservation $r): bool
    {
        $user = $r->user_id ? User::find($r->user_id) : null;
        if (! $user || ! $this->record($user, self::BOOKING, 'reservation:'.$r->id)) {
            return false;
        }
        $l = self::locale($user);
        $user->notify(new MemberAlertNotification(
            self::BOOKING,
            __('Réservation confirmée', [], $l),
            __(':place, du :from au :to : votre acompte est bien reçu.', [
                'place' => $r->accommodation_name,
                'from' => $r->check_in ? self::day($r->check_in, $l) : '',
                'to' => $r->check_out ? self::day($r->check_out, $l) : '',
            ], $l),
            $r->confirmationUrl(),
            '/reservations/'.$r->id,
        ));

        return true;
    }

    /** @return int alertes envoyées */
    public function nearbyEvents(?Carbon $now = null): int
    {
        $now ??= now();
        $events = Event::where('status', 'published')->whereNotNull('city')
            ->whereBetween('starts_at', [$now, $now->copy()->addDays(self::TRIP_AHEAD_DAYS + 30)])
            ->orderBy('starts_at')->get();
        if ($events->isEmpty()) {
            return 0;
        }
        $byCity = $events->groupBy(fn (Event $e) => self::fold($e->city));
        $sent = 0;

        foreach ($this->appMembers(self::NEARBY_EVENT) as $user) {
            $count = 0;
            foreach ($this->placesOf($user, $now) as $place) {
                foreach ($byCity->get(self::fold($place['city']), collect()) as $event) {
                    /** @var Event $event */
                    if ($count >= self::EVENTS_PER_RUN || $event->starts_at->lt($place['from']) || $event->starts_at->gt($place['to'])) {
                        continue;
                    }
                    if (! $this->record($user, self::NEARBY_EVENT, 'event:'.$event->id)) {
                        continue;
                    }
                    $l = self::locale($user);
                    $user->notify(new MemberAlertNotification(
                        self::NEARBY_EVENT,
                        $place['trip'] ? __('Pendant votre séjour à :city', ['city' => $event->city], $l) : __('Près de chez vous, à :city', ['city' => $event->city], $l),
                        __(':title — :date.', ['title' => $event->localized('title'), 'date' => self::day($event->starts_at, $l, weekday: true)], $l),
                        route('events.show', $event->slug),
                        '/evenements/'.$event->slug,
                    ));
                    $count++;
                    $sent++;
                }
            }
        }

        return $sent;
    }

    /** @return int alertes envoyées */
    public function newSuggestions(?Carbon $now = null): int
    {
        if (! Recommendations::enabled()) {
            return 0;
        }
        $now ??= now();
        $sent = 0;

        foreach ($this->appMembers(self::SUGGESTIONS) as $user) {
            $previous = DB::table('member_alerts')->where('user_id', $user->id)->where('kind', self::SUGGESTIONS)->orderByDesc('id')->limit(6)->get();
            if ($previous->isNotEmpty() && Carbon::parse($previous->first()->created_at)->gt($now->copy()->subDays(7))) {
                continue; // au plus une alerte par semaine
            }
            $request = Request::create('/');
            $request->setUserResolver(fn () => $user);
            $payload = RecommendationController::payload($this->reco, $request, 8);
            if (! $payload['personalized']) {
                continue; // profil vide : rien de choisi « selon vos goûts »
            }
            $announced = $previous->flatMap(fn ($row) => json_decode((string) $row->data, true) ?: [])->all();
            $fresh = collect($payload['items'])->reject(fn (array $i) => in_array($i['key'], $announced, true))->values();
            if ($fresh->count() < 2 || ! $this->record($user, self::SUGGESTIONS, 'week:'.$now->format('o-\WW'), $fresh->pluck('key')->all())) {
                continue;
            }
            $l = self::locale($user);
            $user->notify(new MemberAlertNotification(
                self::SUGGESTIONS,
                __('De nouvelles idées pour vous', [], $l),
                // Deux phrases plutôt que trans_choice, qui prendrait l'anglais pour une clé absente de fr.json.
                $fresh->count() === 2
                    ? __(':title et 1 autre suggestion choisie selon vos goûts.', ['title' => $fresh->first()['title']], $l)
                    : __(':title et :count autres suggestions choisies selon vos goûts.', ['title' => $fresh->first()['title'], 'count' => $fresh->count() - 1], $l),
                route('ai.for-you'),
                '/pour-vous',
            ));
            $sent++;
        }

        return $sent;
    }

    /**
     * Lieux du membre, avec la période où un événement l'intéresse : sa ville (7 prochains jours) et les villes de ses
     * séjours enregistrés qui commencent bientôt (pendant le séjour).
     *
     * @return list<array{city: string, from: Carbon, to: Carbon, trip: bool}>
     */
    private function placesOf(User $user, Carbon $now): array
    {
        $places = [];
        $home = DB::table('ai_profiles')->join('tourist_cities', 'tourist_cities.id', '=', 'ai_profiles.home_city_id')
            ->where('ai_profiles.user_id', $user->id)->value('tourist_cities.name');
        if ($home) {
            $places[] = ['city' => $home, 'from' => $now->copy(), 'to' => $now->copy()->addDays(self::HOME_DAYS), 'trip' => false];
        }
        foreach (TripPlan::where('user_id', $user->id)->latest('id')->limit(10)->get() as $trip) {
            $start = $trip->plan['params']['start_date'] ?? null;
            $days = (int) ($trip->plan['summary']['days'] ?? 0);
            if (! $start || $days < 1) {
                continue;
            }
            $from = Carbon::parse($start)->startOfDay();
            if ($from->lt($now->copy()->startOfDay()) || $from->gt($now->copy()->addDays(self::TRIP_AHEAD_DAYS))) {
                continue;
            }
            foreach (array_unique((array) ($trip->plan['summary']['cities'] ?? [])) as $city) {
                $places[] = ['city' => (string) $city, 'from' => $from, 'to' => $from->copy()->addDays($days)->endOfDay(), 'trip' => true];
            }
        }

        return $places;
    }

    /** Membres qui utilisent l'application (au moins un appareil) et n'ont pas coupé ce type d'alerte. @return Collection<int, User> */
    private function appMembers(string $type): Collection
    {
        return User::whereHas('deviceTokens')->orderBy('id')->get()->filter(fn (User $u) => NotificationPreference::allows($u, $type))->values();
    }

    /** Note l'alerte ; false si elle a déjà été envoyée (même membre, même sujet). */
    private function record(User $user, string $kind, string $ref, ?array $data = null): bool
    {
        return DB::table('member_alerts')->insertOrIgnore([
            'user_id' => $user->id, 'kind' => $kind, 'ref' => $ref,
            'data' => $data === null ? null : json_encode($data), 'created_at' => now(),
        ]) === 1;
    }

    /** Date dans l'ordre de la langue : « 20 décembre », « December 20 » (avec le jour de la semaine si demandé). */
    private static function day(\DateTimeInterface $d, string $l, bool $weekday = false): string
    {
        $format = $l === 'en' ? 'F j' : 'j F';

        return Carbon::instance($d)->locale($l)->translatedFormat(($weekday ? ($l === 'en' ? 'l, ' : 'l ') : '').$format);
    }

    private static function locale(User $user): string
    {
        return in_array($user->locale, ['fr', 'en'], true) ? $user->locale : 'fr';
    }

    private static function fold(?string $city): string
    {
        return Str::lower(Str::ascii(trim((string) $city)));
    }
}
