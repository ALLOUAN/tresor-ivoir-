<?php

namespace App\Http\Resources\Api\V1;

use App\Http\Resources\Api\V1\Concerns\FormatsValues;
use App\Models\ArtworkOrder;
use App\Services\ArtSalesService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Commande d'œuvre du membre : état, œuvre, version (original ou édition), détail du prix, versements, livraison,
 * suivi, certificat d'authenticité une fois payée.
 *
 * @mixin \App\Models\ArtworkOrder
 */
class ArtOrderResource extends JsonResource
{
    use FormatsValues;

    /** Payée (ou expédiée, livrée) : plus rien à régler. */
    private const SETTLED = [ArtworkOrder::STATUS_PAID, ArtworkOrder::STATUS_SHIPPED, ArtworkOrder::STATUS_DELIVERED];

    public function toArray(Request $request): array
    {
        $settled = in_array($this->status, self::SETTLED, true);
        $payable = in_array($this->status, [ArtworkOrder::STATUS_PENDING_PAYMENT, ArtworkOrder::STATUS_RESERVED], true);
        $artwork = $this->artwork;

        return [
            'id' => $this->id,
            'reference' => $this->reference,
            'status' => $this->status,
            'status_label' => $this->labelForStatus(),
            'artwork' => [
                'slug' => $artwork?->slug,
                'title' => $artwork?->title,
                'image' => $artwork ? ArtworkResource::firstImage($artwork) : null,
            ],
            'artist' => $this->provider?->name,
            'edition' => $this->edition_label ? ['label' => $this->edition_label, 'number' => $this->edition_number, 'size' => $this->edition_size] : null,
            'lines' => collect($this->metadata['lines'] ?? [])->map(fn ($l) => ['label' => (string) $l['label'], 'amount_xof' => (int) $l['amount_xof']])->values(),
            'total_xof' => (int) $this->amount_total_xof,
            'paid_xof' => $settled ? (int) $this->amount_total_xof : (int) $this->amount_paid_xof,
            'due_now_xof' => $payable ? app(ArtSalesService::class)->dueNow($this->resource) : 0,
            'payment_plan' => $this->payment_plan ?: 'full',
            'installments' => collect($this->installments ?? [])->map(fn ($i) => [
                'n' => (int) $i['n'], 'amount_xof' => (int) $i['amount_xof'], 'due_on' => $i['due_on'] ?? null, 'paid' => ! empty($i['paid_at']),
            ])->values(),
            'can_pay' => $payable,
            'delivery' => [
                'mode' => $this->delivery_mode,
                'label' => $this->deliveryLabel(),
                'address' => $this->cleanText($this->delivery_address),
                'city' => $this->cleanText($this->delivery_city),
                'carrier' => $this->cleanText($this->carrier),
                'tracking_number' => $this->cleanText($this->tracking_number),
            ],
            'certificate' => $this->hasCertificate() ? [
                'number' => $this->certificateNumber(),
                'verify_url' => $this->certificateVerifyUrl(),
                'pdf_url' => $this->certificatePdfUrl(),
            ] : null,
            'created_at' => $this->isoDate($this->created_at),
            'paid_at' => $this->isoDate($this->paid_at),
        ];
    }
}
