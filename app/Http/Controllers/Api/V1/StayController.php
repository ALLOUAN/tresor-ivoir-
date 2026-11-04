<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ReservationController;
use App\Models\Accommodation;
use App\Models\Reservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Réservation d'un hébergement depuis l'application, étape « dates, voyageurs, chambre, disponibilité » : mêmes
 * données et mêmes calculs que le module de réservation de la page de l'hébergement (ReservationController).
 */
class StayController extends Controller
{
    /**
     * GET /api/v1/stays/{slug}/availability?room= — chambre choisie (tarif, capacité) et périodes indisponibles
     * (complet ou fermé à la vente) pour griser le calendrier.
     */
    public function availability(Request $request, string $slug): JsonResponse
    {
        $request->validate(['room' => ['required', 'string', 'max:255']]);
        [$a, $room] = $this->room($slug, (string) $request->query('room'));

        return response()->json(['data' => [
            'room' => self::roomSummary($room),
            'unavailable' => ReservationController::unavailableRanges($a, $room),
        ]]);
    }

    /**
     * GET /api/v1/stays/{slug}/quote?room=&check_in=&check_out=&rooms=&guests=&promo_code= — devis du séjour (tarifs
     * saisonniers, remises, code promo, acompte) et disponibilité de la chambre sur ces dates.
     */
    public function quote(Request $request, string $slug): JsonResponse
    {
        $v = $request->validate([
            'room' => ['required', 'string', 'max:255'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in', 'before:+2 years'],
            'rooms' => ['nullable', 'integer', 'min:1', 'max:20'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:50'],
            'promo_code' => ['nullable', 'string', 'max:30'],
        ]);
        [$a, $room] = $this->room($slug, $v['room']);
        $rooms = (int) ($v['rooms'] ?? 1);

        $closed = Reservation::roomClosedDuring($room, $v['check_in'], $v['check_out']);
        $full = ! $closed && Reservation::hasConflict($a->id, (string) $room['name'], $v['check_in'], $v['check_out'], null, $room['id'] ?? null, Reservation::roomUnits($room), $rooms);
        $q = ReservationController::quoteFor($a, $room, $v['check_in'], $v['check_out'], $rooms, $v['promo_code'] ?? null);

        return response()->json(['data' => [
            'room' => self::roomSummary($room),
            'check_in' => $v['check_in'],
            'check_out' => $v['check_out'],
            'rooms' => $rooms,
            'guests' => (int) ($v['guests'] ?? 1),
            'available' => ! $closed && ! $full,
            'unavailable_reason' => $closed
                ? __("L'établissement a fermé cette chambre à la vente sur une partie de ces dates. Merci de choisir d'autres dates.")
                : ($full ? __('Ces dates ne sont plus disponibles pour cette chambre. Merci de choisir d\'autres dates.') : null),
            'nights' => (int) $q['nights'],
            'subtotal' => (int) $q['subtotal'],
            'discount' => (int) $q['discount_xof'],
            'discount_label' => $q['discount_label'],
            'promo_discount' => (int) $q['promo_discount_xof'],
            'promo_label' => $q['promo_label'],
            'promo_error' => $q['promo_error'],
            'total' => (int) $q['total'],
            'deposit' => (int) $q['deposit'],
            'currency' => 'XOF',
            'per_night' => collect($q['per_night'])->map(fn ($p, $d) => ['date' => $d, 'price' => (int) $p])->values()->all(),
            'cancellation' => self::cancellation($a, $v['check_in']),
        ]]);
    }

    /**
     * Conditions d'annulation affichées sur la page de l'hébergement : acompte remboursé en totalité jusqu'à N jours
     * avant l'arrivée (réglage de l'hébergement, sinon de la plateforme), non remboursable ensuite ; texte libre de
     * l'établissement. `free_until` : dernier jour d'annulation gratuite pour ces dates (null : déjà dépassé).
     */
    public static function cancellation(Accommodation $a, string $checkIn): array
    {
        $probe = (new Reservation(['accommodation_id' => $a->id, 'check_in' => $checkIn]))->setRelation('accommodation', $a);
        $deadline = $probe->freeCancellationDeadline();

        return [
            'free_days' => $probe->freeCancellationDays(),
            'free_until' => $deadline->isBefore(now()->startOfDay()) ? null : $deadline->toDateString(),
            'policy' => filled($a->cancellation_policy) ? trim($a->cancellation_policy) : null,
        ];
    }

    /** Hébergement actif et sa chambre réservable en ligne (tarif défini), ou 404. */
    private function room(string $slug, string $key): array
    {
        $a = Accommodation::active()->where('slug', $slug)->firstOrFail();
        // Identifiant stable de la chambre, sinon son nom (chambres anciennes sans identifiant).
        $room = ReservationController::findRoom($a, $key, null) ?? ReservationController::findRoom($a, null, $key);
        abort_unless($room && (int) ($room['price_xof'] ?? 0) > 0, 404, __('Cette chambre n\'est pas réservable en ligne.'));

        return [$a, $room];
    }

    /** Chambre : clé de réservation, nom, tarif de base, capacité affichée par le site. */
    public static function roomSummary(array $room): array
    {
        $adults = (int) ($room['max_adults'] ?? 2) ?: 2;

        return [
            'key' => (string) ($room['id'] ?? $room['name']),
            'name' => (string) $room['name'],
            'price' => (int) $room['price_xof'],
            'max_adults' => $adults,
            'max_children' => (int) ($room['max_children'] ?? 0),
            'units' => Reservation::roomUnits($room),
        ];
    }
}
