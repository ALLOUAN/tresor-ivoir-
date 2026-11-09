<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Réservation d'hébergement vue par l'établissement : client, séjour, montants, actions possibles. @mixin \App\Models\Reservation */
class ProviderReservationResource extends JsonResource
{
    use FormatsValues;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'status_label' => $this->labelForStatus(),
            'payment_status' => $this->payment_status,
            'payment_label' => $this->labelForPaymentStatus(),
            'stay' => $this->accommodation_name,
            'room' => $this->room_name,
            'check_in' => $this->check_in?->toDateString(),
            'check_out' => $this->check_out?->toDateString(),
            'nights' => (int) $this->nights,
            'rooms' => (int) $this->rooms_count,
            'guests' => (int) $this->guests_count,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'message' => $this->cleanText($this->message),
            'total_xof' => (int) $this->total_xof,
            'deposit_xof' => (int) $this->deposit_amount_xof,
            'refund_due_xof' => $this->refund_due_xof ? (int) $this->refund_due_xof : null,
            'can_confirm' => $this->status === Reservation::STATUS_NEW,
            'can_cancel' => in_array($this->status, [Reservation::STATUS_NEW, Reservation::STATUS_CONFIRMED], true),
            'created_at' => $this->isoDate($this->created_at),
        ];
    }
}
