<?php

namespace App\Http\Controllers\Api\V1\Provider;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ProviderBookingRequestResource;
use App\Http\Resources\Api\V1\ProviderReservationResource;
use App\Models\BookingRequest;
use App\Models\Provider;
use App\Models\Reservation;
use App\Services\BookingRequestActions;
use App\Services\ProviderReservations;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Espace prestataire de l'application : réservations d'hébergement et demandes reçues (restaurant, loisir, circuit,
 * offre groupée…), confirmation ou refus. Mêmes règles que l'espace prestataire du site ; le propriétaire et les
 * membres de son équipe y ont accès.
 */
class ProviderInboxController extends Controller
{
    /** GET /api/v1/provider/reservations?status= — réservations de l'établissement, les plus récentes d'abord ; meta.counts. */
    public function reservations(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate(['status' => ['nullable', 'in:'.implode(',', array_keys(Reservation::statusOptions()))], 'per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $base = Reservation::where('provider_id', $this->provider($request)->id);

        return ProviderReservationResource::collection((clone $base)->statusFilter($v['status'] ?? null)->orderByDesc('id')->paginate($v['per_page'] ?? 15)->withQueryString())
            ->additional(['meta' => ['counts' => $this->counts($base)]]);
    }

    public function reservation(Request $request, int $id): ProviderReservationResource
    {
        return new ProviderReservationResource($this->ownReservation($request, $id));
    }

    /** POST /api/v1/provider/reservations/{id}/status — confirme ou annule (annulation : client prévenu, acompte rendu). */
    public function reservationStatus(Request $request, int $id, ProviderReservations $service): JsonResponse
    {
        $status = $request->validate(['status' => ['required', 'in:'.Reservation::STATUS_CONFIRMED.','.Reservation::STATUS_CANCELLED]])['status'];
        $r = $this->ownReservation($request, $id);
        abort_if($r->status === Reservation::STATUS_CANCELLED, 422, __('Cette réservation est déjà annulée.'));

        $cancelling = $service->updateStatus($r, $status);
        $paid = $r->payment_status === Reservation::PAYMENT_DEPOSIT_PAID;

        return (new ProviderReservationResource($r->refresh()))->additional(['message' => $cancelling
            ? ($paid ? __('Réservation annulée. Le client a été prévenu et son acompte lui sera remboursé.') : __('Réservation annulée. Le client a été prévenu.'))
            : __('Réservation confirmée.')])->response();
    }

    /** GET /api/v1/provider/booking-requests?statut= — demandes reçues : les nouvelles d'abord, puis par date ; meta.counts. */
    public function requests(Request $request): AnonymousResourceCollection
    {
        $v = $request->validate(['statut' => ['nullable', 'in:'.implode(',', array_keys(BookingRequest::STATUS_LABELS))], 'per_page' => ['nullable', 'integer', 'min:1', 'max:50']]);
        $base = BookingRequest::where('provider_id', $this->provider($request)->id);

        return ProviderBookingRequestResource::collection(
            (clone $base)->with('provider', 'bundle')->when($v['statut'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->orderByRaw("status = 'new' desc")->orderBy('booking_date')->paginate($v['per_page'] ?? 20)->withQueryString()
        )->additional(['meta' => ['counts' => $this->counts($base)]]);
    }

    public function request(Request $request, int $id): ProviderBookingRequestResource
    {
        return new ProviderBookingRequestResource($this->ownRequest($request, $id));
    }

    /** POST /api/v1/provider/booking-requests/{id}/respond — confirme (avec le montant à payer) ou refuse ; client prévenu. */
    public function respond(Request $request, int $id, BookingRequestActions $actions): JsonResponse
    {
        $v = $request->validate([
            'decision' => ['required', 'in:confirm,decline'],
            'provider_note' => ['nullable', 'string', 'max:500'],
            'amount_xof' => ['nullable', 'integer', 'min:0', 'max:50000000'],
        ]);
        $booking = $this->ownRequest($request, $id);
        abort_if($booking->status !== BookingRequest::STATUS_NEW, 422, __('Cette demande a déjà reçu une réponse.'));

        $confirmed = $v['decision'] === 'confirm';
        $actions->respond($booking, $confirmed, $v['provider_note'] ?? null, (int) ($v['amount_xof'] ?? 0));

        return (new ProviderBookingRequestResource($booking->refresh()->load('provider', 'bundle')))->additional([
            'message' => $confirmed ? __('Réservation confirmée, le client est prévenu.') : __('Demande refusée, le client est prévenu.'),
        ])->response();
    }

    private function provider(Request $request): Provider
    {
        $provider = Provider::forUser($request->user()->id);
        abort_unless($provider, 403, __('Aucune fiche prestataire trouvée.'));

        return $provider;
    }

    /** Une réservation de cet établissement, ou 404 : celle d'un autre n'est pas révélée. */
    private function ownReservation(Request $request, int $id): Reservation
    {
        return Reservation::where('provider_id', $this->provider($request)->id)->findOrFail($id);
    }

    private function ownRequest(Request $request, int $id): BookingRequest
    {
        return BookingRequest::where('provider_id', $this->provider($request)->id)->with('provider', 'bundle')->findOrFail($id);
    }

    /** @return array<string, int> nombre par statut, et total */
    private function counts($base): array
    {
        $counts = (clone $base)->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all();

        return $counts + ['total' => array_sum($counts)];
    }
}
