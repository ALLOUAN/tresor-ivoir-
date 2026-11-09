<?php

namespace App\Http\Resources\Api\V1;

use App\Models\BookingRequest;
use Illuminate\Http\Request;

/** Demande reçue, vue par le prestataire : en plus du suivi, l'e-mail du client, la commission et la réponse possible. */
class ProviderBookingRequestResource extends BookingRequestResource
{
    public function toArray(Request $request): array
    {
        return [
            ...parent::toArray($request),
            'email' => $this->email,
            'pickup_location' => $this->cleanText($this->pickup_location),
            'dropoff_location' => $this->cleanText($this->dropoff_location),
            'commission_xof' => $this->commission_amount_xof ? (int) $this->commission_amount_xof : null,
            'can_respond' => $this->status === BookingRequest::STATUS_NEW,
            // Vue prestataire : ces deux actions sont celles du client.
            'can_pay' => false,
            'can_cancel' => false,
        ];
    }
}
