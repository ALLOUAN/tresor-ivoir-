<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ReservationController;
use App\Http\Resources\Api\V1\BookingResource;
use App\Models\Accommodation;
use App\Models\Reservation;
use App\Services\ReservationPayments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Réservation d'une chambre depuis l'application, avec acompte payé par CinetPay (Mobile Money ou carte) : création
 * de la réservation (mêmes règles que la page de l'hébergement), puis fiche d'enregistrement et paiement sur les pages
 * signées du site ; la confirmation du paiement vient toujours du serveur (webhook CinetPay, ou vérification demandée
 * par l'application auprès de CinetPay), jamais de l'application.
 */
class StayBookingController extends Controller
{
    /** POST /api/v1/stays/{slug}/bookings — réservation en attente de paiement de l'acompte. */
    public function store(Request $request, string $slug, ReservationPayments $payments): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->hasVerifiedEmail(), 403, __('Confirmez d\'abord votre adresse e-mail pour réserver.'));
        $v = $request->validate([
            'room' => ['required', 'string', 'max:255'],
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
            'rooms' => ['required', 'integer', 'min:1', 'max:20'],
            'guests' => ['required', 'integer', 'min:1', 'max:50'],
            'full_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'message' => ['nullable', 'string', 'max:2000'],
            'promo_code' => ['nullable', 'string', 'max:30'],
        ]);
        $a = Accommodation::active()->where('slug', $slug)->firstOrFail();
        $room = ReservationController::findRoom($a, $v['room'], null) ?? ReservationController::findRoom($a, null, $v['room']);
        abort_unless($room, 404);

        $reservation = $payments->createPending($a, $room, $v + ['rooms_count' => $v['rooms'], 'guests_count' => $v['guests']], $user->id);
        abort_if(is_string($reservation), 422, is_string($reservation) ? __($reservation) : '');

        return (new BookingResource($reservation->load('accommodation.city', 'guestRegistration')))->response()->setStatusCode(201);
    }

    /** GET /api/v1/bookings/{id} — réservation du membre (état, montants, prochaine étape). */
    public function show(Request $request, int $id): BookingResource
    {
        return new BookingResource($this->own($request, $id));
    }

    /**
     * POST /api/v1/bookings/{id}/payment/verify — au retour du paiement, demande à CinetPay l'état du dernier
     * paiement de l'acompte et l'enregistre (même traitement que le webhook) ; renvoie la réservation à jour.
     */
    public function verify(Request $request, int $id, ReservationPayments $payments): BookingResource
    {
        $r = $this->own($request, $id);
        $payment = $r->payments()->where('gateway', 'cinetpay')->latest('id')->first();
        if ($payment && $payment->status === 'pending' && $r->payment_status !== Reservation::PAYMENT_DEPOSIT_PAID) {
            $payments->verify($payment, 'Vérification application');
        }

        return new BookingResource($r->refresh()->load('accommodation.city', 'guestRegistration'));
    }

    /** Réservation du membre connecté, ou 404 (celle d'un autre membre n'est pas révélée). */
    private function own(Request $request, int $id): Reservation
    {
        return Reservation::where('user_id', $request->user()->id)->with('accommodation.city', 'guestRegistration')->findOrFail($id);
    }
}
