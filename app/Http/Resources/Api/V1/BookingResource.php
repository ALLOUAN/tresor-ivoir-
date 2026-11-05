<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Réservation d'un hébergement, pour le membre qui l'a faite : séjour, montants, état de la réservation et du paiement,
 * conditions d'annulation, et la prochaine étape sur le site (fiche d'enregistrement puis paiement de l'acompte).
 *
 * @property Reservation $resource
 */
class BookingResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        $r = $this->resource;
        $a = $r->accommodation;
        $paid = $r->payment_status === Reservation::PAYMENT_DEPOSIT_PAID;
        $cancelled = $r->status === Reservation::STATUS_CANCELLED;
        $deadline = $r->freeCancellationDeadline();

        return [
            'id' => $r->id,
            'reference' => $r->reference,
            'status' => $r->status,
            // À venir, en cours, terminée, annulée (onglets de « Mes réservations »).
            'stage' => $r->computed_status,
            'payment_status' => $r->payment_status,
            'stay' => [
                'name' => $r->accommodation_name,
                'slug' => $a?->slug,
                'path' => $a?->slug ? parse_url(route('accommodations.show', $a->slug), PHP_URL_PATH) : null,
                'city' => $a?->city?->name,
                'image' => $this->absoluteUrl($a ? ($a->cover_image ?: $a->thumbnail) : null),
            ],
            'room' => $r->room_name,
            'check_in' => $r->check_in?->toDateString(),
            'check_out' => $r->check_out?->toDateString(),
            'nights' => (int) $r->nights,
            'rooms' => (int) $r->rooms_count,
            'guests' => (int) $r->guests_count,
            'total' => (int) $r->total_xof,
            'deposit' => (int) $r->deposit_amount_xof,
            'balance' => max(0, (int) $r->total_xof - (int) $r->deposit_amount_xof),
            'promo_discount' => (int) $r->promo_discount_xof,
            'currency' => 'XOF',
            'cancellation' => [
                'free_days' => $r->freeCancellationDays(),
                'free_until' => $deadline->isBefore(now()->startOfDay()) ? null : $deadline->toDateString(),
                'can_cancel' => $r->clientCanCancel(),
                'refund_if_cancelled_now' => $r->clientRefundIfCancelledNow(),
            ],
            // Paiement à faire ou à reprendre : fiche d'enregistrement d'abord (obligatoire avant le paiement, comme
            // sur le site), puis le paiement de l'acompte.
            'next_url' => ! $paid && ! $cancelled && in_array($r->payment_status, [Reservation::PAYMENT_PENDING, Reservation::PAYMENT_FAILED], true)
                ? ($r->guestRegistration ? $r->paymentUrl() : $r->guestRegistrationUrl())
                : null,
            'confirmation_url' => $paid ? $r->confirmationUrl() : null,
            'created_at' => $this->isoDate($r->created_at),
        ];
    }
}
