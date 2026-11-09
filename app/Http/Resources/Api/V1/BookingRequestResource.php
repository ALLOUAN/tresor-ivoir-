<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\BookingRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Demande de réservation (offre groupée, restaurant, loisir, circuit, transport…) : état, date, nombre de personnes,
 * montant fixé à la confirmation, réponse du prestataire, paiement.
 *
 * @mixin \App\Models\BookingRequest
 */
class BookingRequestResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        $bundle = $this->bookable_type === BookingRequest::TYPE_BUNDLE ? $this->bundle : null;

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'type' => $this->bookable_type,
            'type_label' => $this->typeLabel(),
            'title' => $bundle?->localized('title') ?? $this->bookable_name,
            'item_name' => $this->cleanText($this->item_name),
            'bundle_slug' => $bundle?->slug,
            'image' => $bundle ? $this->absoluteUrl($bundle->cover_url) : null,
            'organizer' => $this->provider?->name,
            'status' => $this->status,
            'status_label' => $this->statusLabel(),
            'payment_status' => $this->payment_status,
            'payment_label' => $this->paymentLabel(),
            'booking_date' => $this->booking_date?->toDateString(),
            'booking_time' => $this->booking_time ? substr((string) $this->booking_time, 0, 5) : null,
            'party_size' => (int) $this->party_size,
            'unit_label' => $this->unitLabel(),
            'full_name' => $this->full_name,
            'phone' => $this->phone,
            'message' => $this->cleanText($this->message),
            'provider_note' => $this->cleanText($this->provider_note),
            'amount_due_xof' => $this->amount_due_xof ? (int) $this->amount_due_xof : null,
            'promo_code' => $this->promo_code,
            'promo_discount_xof' => $this->promo_discount_xof ? (int) $this->promo_discount_xof : null,
            'refund_due_xof' => $this->refund_due_xof ? (int) $this->refund_due_xof : null,
            'can_pay' => $this->canBePaidOnline(),
            'can_cancel' => $this->isOpen(),
            'paid_at' => $this->isoDate($this->paid_at),
            'created_at' => $this->isoDate($this->created_at),
        ];
    }
}
