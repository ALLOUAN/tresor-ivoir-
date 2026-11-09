<?php

namespace App\Services;

use App\Mail\BookingRequestMail;
use App\Models\BookingRequest;
use App\Models\ProviderPromoCode;
use App\Models\Provider;
use App\Models\User;
use App\Notifications\VisitorSystemNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/**
 * Étapes d'une demande de réservation partagées par le site et l'application : prestataire prévenu, annulation par
 * le client, réponse du prestataire, paiement CinetPay (lancement, vérification). La confirmation d'un paiement vient
 * toujours de CinetPay, jamais du client.
 */
class BookingRequestActions
{
    public function __construct(
        private readonly BookingPaymentService $payments,
        private readonly CinetPayService $cinetPay,
    ) {}

    /** Nouvelle demande : notification, e-mail et SMS au prestataire. */
    public function notifyReceived(BookingRequest $booking, Provider $provider, bool $autoConfirmed = false, ?string $itemName = null): void
    {
        $provider->user?->notify(new VisitorSystemNotification(
            $autoConfirmed ? 'Nouvelle table réservée (confirmée automatiquement)' : 'Nouvelle demande de réservation',
            $booking->full_name.' — '.$booking->party_size.' '.$booking->unitLabel().' le '.$booking->booking_date->format('d/m/Y').($itemName ? ' ('.$itemName.')' : '').'.',
            route('provider.booking-requests.index'),
        ));
        $providerEmail = $provider->email ?: $provider->user?->email;
        if ($providerEmail) {
            Mail::to($providerEmail)->queue(new BookingRequestMail($booking, 'received'));
        }
        app(\App\Services\Alerts\ProviderAlerts::class)->requestReceived($booking);
        app(TextMessenger::class)->sendLater($provider->phone, 'Trésors d\'Ivoire : demande '.$booking->reference.' — '.$booking->full_name.', '.$booking->party_size.' '.$booking->unitLabel().' le '.$booking->booking_date->format('d/m').($booking->booking_time ? ' à '.$booking->booking_time : '').'. Répondez depuis votre espace.');
    }

    /** Annulation par le client d'une demande ouverte ; retourne true si un paiement en ligne est à rembourser. */
    public function cancelByClient(BookingRequest $bookingRequest): bool
    {
        $paid = $bookingRequest->payment_status === BookingRequest::PAYMENT_PAID;
        $bookingRequest->update([
            'status' => BookingRequest::STATUS_CANCELLED,
            'cancelled_at' => now(),
            // Montant payé en ligne : dû au client, la part du prestataire reste en attente.
            'refund_due_xof' => $paid ? (int) $bookingRequest->amount_due_xof : null,
        ]);
        if ($paid) {
            Notification::send(
                User::query()->where('role', 'admin')->where('is_active', true)->get(),
                new VisitorSystemNotification('Remboursement à effectuer', 'Demande '.$bookingRequest->reference.' annulée par le client : '.number_format((int) $bookingRequest->amount_due_xof, 0, ',', ' ').' XOF payés en ligne à rembourser.', route('admin.booking-requests.index', ['statut' => 'cancelled']))
            );
        }

        $provider = $bookingRequest->provider;
        $provider?->user?->notify(new VisitorSystemNotification(
            'Demande de réservation annulée',
            $bookingRequest->full_name.' a annulé sa demande '.$bookingRequest->reference.' du '.$bookingRequest->booking_date->format('d/m/Y').'.',
            route('provider.booking-requests.index'),
        ));
        $providerEmail = $provider?->email ?: $provider?->user?->email;
        if ($providerEmail) {
            Mail::to($providerEmail)->queue(new BookingRequestMail($bookingRequest, 'cancelled'));
        }

        app(\App\Services\Alerts\ProviderAlerts::class)->requestCancelled($bookingRequest);

        return $paid;
    }

    /** Réponse du prestataire à une demande : montant fixé (code promo déduit) et client prévenu. */
    public function respond(BookingRequest $bookingRequest, bool $confirmed, ?string $note, int $gross): void
    {
        $bookingRequest->update([
            'status' => $confirmed ? BookingRequest::STATUS_CONFIRMED : BookingRequest::STATUS_DECLINED,
            'provider_note' => $note,
            'answered_at' => now(),
        ]);

        if ($confirmed) {
            $promo = $bookingRequest->promo_code && $gross > 0
                ? ProviderPromoCode::where('provider_id', $bookingRequest->provider_id)->where('code', $bookingRequest->promo_code)->first()
                : null;
            $discount = $promo ? $promo->discountFor($gross) : 0;
            $bookingRequest->update(['promo_discount_xof' => $discount ?: null]);
            $this->payments->priceBooking($bookingRequest, $gross - $discount);
            $bookingRequest->refresh();
        }

        Mail::to($bookingRequest->email)->queue(new BookingRequestMail($bookingRequest, $confirmed ? 'confirmed' : 'declined'));
        app(TextMessenger::class)->sendLater($bookingRequest->phone, 'Trésors d\'Ivoire : '.$bookingRequest->bookable_name.($confirmed ? ' confirme' : ' ne peut pas accepter').' votre demande du '.$bookingRequest->booking_date->format('d/m').($bookingRequest->booking_time ? ' à '.$bookingRequest->booking_time : '').'.');
        $bookingRequest->user?->notify(new VisitorSystemNotification(
            $confirmed ? 'Réservation confirmée' : 'Demande de réservation refusée',
            $bookingRequest->bookable_name.' — '.$bookingRequest->booking_date->format('d/m/Y').'.',
            route('visitor.booking-requests.index'),
        ));
    }

    /**
     * Lance le paiement CinetPay du montant confirmé.
     *
     * @return array{success: bool, payment_url?: string, message?: string}
     */
    public function startCinetPay(BookingRequest $bookingRequest, User $user): array
    {
        if (! $this->cinetPay->isConfigured()) {
            return ['success' => false, 'message' => __('Le paiement en ligne n\'est pas encore disponible. Réglez directement auprès de l\'établissement.')];
        }
        $result = $this->cinetPay->initPayment([
            'amount' => (int) $bookingRequest->amount_due_xof,
            'designation' => 'Réservation — '.$bookingRequest->bookable_name,
            'client_first_name' => $user->first_name,
            'client_last_name' => $user->last_name,
            'client_email' => $user->email,
            'success_url' => route('booking-requests.payment.return'),
            'failed_url' => route('booking-requests.payment.return'),
            'notify_url' => route('booking-requests.payment.webhook'),
        ]);
        if (! $result['success']) {
            return ['success' => false, 'message' => $result['message'] ?? __('Erreur lors de l\'initialisation du paiement.')];
        }
        $bookingRequest->update([
            'payment_status' => BookingRequest::PAYMENT_PENDING,
            'payment_method' => 'cinetpay',
            'gateway_txn_id' => $result['merchant_transaction_id'],
        ]);

        return ['success' => true, 'payment_url' => $result['payment_url']];
    }

    /** Demande à CinetPay l'état du dernier paiement et l'enregistre (idempotent) ; prestataire prévenu une seule fois. */
    public function verifyPayment(BookingRequest $booking): void
    {
        if ($booking->payment_status === BookingRequest::PAYMENT_PAID || ! $booking->gateway_txn_id) {
            return;
        }
        if (($this->cinetPay->checkPaymentStatus($booking->gateway_txn_id)['success'] ?? false) && $this->payments->markPaid($booking, 'cinetpay')) {
            $this->notifyPaid($booking->fresh());
        }
    }

    public function notifyPaid(BookingRequest $booking): void
    {
        app(\App\Services\Alerts\ProviderAlerts::class)->requestPaid($booking);
        $booking->provider?->user?->notify(new VisitorSystemNotification(
            'Réservation payée en ligne',
            $booking->full_name.' a réglé '.number_format((int) $booking->amount_due_xof, 0, ',', ' ').' FCFA pour '.$booking->reference.' ('.$booking->booking_date->format('d/m/Y').').',
            route('provider.booking-requests.index'),
        ));
    }
}
