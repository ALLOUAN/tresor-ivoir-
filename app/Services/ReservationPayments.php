<?php

namespace App\Services;

use App\Mail\ReservationResumeMail;
use App\Models\Accommodation;
use App\Models\Reservation;
use App\Models\ReservationPayment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Réservation d'une chambre avec acompte en ligne — création de la réservation en attente de paiement, puis
 * confirmation du paiement par CinetPay. Partagé par la page de l'hébergement (ReservationPaymentController) et
 * l'application (Api\V1\StayBookingController) : même prix (toujours celui du serveur), même contrôle de
 * disponibilité sous verrou, même traitement du paiement confirmé.
 */
class ReservationPayments
{
    public function __construct(private ReservationPricingService $pricing) {}

    /**
     * Crée la réservation en attente de paiement de l'acompte, ou renvoie le message expliquant pourquoi c'est
     * impossible (chambre sans tarif, fermée, plus disponible, code promo refusé…). $v : champs validés du formulaire.
     */
    public function createPending(Accommodation $accommodation, array $room, array $v, ?int $userId, string $paymentMethod = 'cinetpay'): Reservation|string
    {
        // Le prix vient toujours de la donnée serveur, jamais de celui soumis par le client : une chambre sans tarif
        // n'est pas réservable en ligne.
        if ((int) ($room['price_xof'] ?? 0) <= 0) {
            return "Cette chambre n'est pas réservable en ligne : son tarif n'est pas défini.";
        }
        $roomName = (string) $room['name'];
        $roomId = $room['id'] ?? null;
        $units = Reservation::roomUnits($room);
        if (Reservation::roomClosedDuring($room, $v['check_in'], $v['check_out'])) {
            return "L'établissement a fermé cette chambre à la vente sur une partie de ces dates. Merci de choisir d'autres dates.";
        }
        $price = (int) $room['price_xof'];

        $quote = app(RoomRates::class)->quote($room, $v['check_in'], $v['check_out'], (int) $v['rooms_count']);
        $promoCheck = app(ProviderPromoService::class)->check($accommodation->provider_id, $v['promo_code'] ?? null, (int) $quote['total']);
        if ($promoCheck['error']) {
            return $promoCheck['error'];
        }
        $promo = $promoCheck['promo'];
        $discount = $promoCheck['discount'];

        $calc = $this->pricing->compute($v['check_in'], $v['check_out'], $v['rooms_count'], $price, $quote['total'] - $discount);
        if (! $calc['deposit_xof']) {
            return 'Impossible de calculer le montant de l\'acompte pour cette chambre.';
        }

        // Verrou + vérification + création dans la même transaction : une requête concurrente sur la même chambre ne
        // peut pas passer le contrôle de chevauchement avant que celle-ci n'ait committé.
        $reservation = DB::transaction(function () use ($accommodation, $roomName, $roomId, $units, $v, $price, $calc, $paymentMethod, $promo, $discount, $userId) {
            Accommodation::whereKey($accommodation->id)->lockForUpdate()->first();

            if (Reservation::hasConflict($accommodation->id, $roomName, $v['check_in'], $v['check_out'], null, $roomId, $units, (int) $v['rooms_count'])) {
                return null;
            }

            if ($promo && ! app(ProviderPromoService::class)->consume($promo)) {
                throw ValidationException::withMessages(['promo_code' => __('Ce code promo vient d\'atteindre son nombre maximal d\'utilisations.')]);
            }

            return Reservation::create([
                'user_id' => $userId,
                'accommodation_id' => $accommodation->id,
                'accommodation_name' => $accommodation->name,
                'provider_id' => $accommodation->provider_id,
                'room_name' => $roomName,
                'room_id' => $roomId,
                'room_price_xof' => $price,
                'check_in' => $v['check_in'],
                'check_out' => $v['check_out'],
                'nights' => $calc['nights'],
                'rooms_count' => $v['rooms_count'],
                'guests_count' => $v['guests_count'],
                'total_xof' => $calc['total_xof'],
                'promo_code' => $promo?->code,
                'promo_discount_xof' => $discount ?: null,
                'full_name' => $v['full_name'],
                'email' => $v['email'],
                'phone' => $v['phone'] ?? null,
                'message' => $v['message'] ?? null,
                'status' => Reservation::STATUS_NEW,
                'payment_status' => Reservation::PAYMENT_PENDING,
                'payment_method' => $paymentMethod,
                'deposit_amount_xof' => $calc['deposit_xof'],
                'commission_rate_percent' => $calc['commission_rate_percent'],
                'commission_amount_xof' => $calc['commission_xof'],
            ]);
        });

        if (! $reservation) {
            return 'Ces dates ne sont plus disponibles pour cette chambre. Merci de choisir d\'autres dates.';
        }

        if ($reservation->email) {
            Mail::to($reservation->email)->queue(new ReservationResumeMail($reservation));
        }

        return $reservation;
    }

    /**
     * Paiement confirmé — verrouillé et transactionnel : le webhook, le retour du navigateur et la vérification de
     * l'application peuvent appeler ceci quasi simultanément ; sans verrou, le portefeuille serait crédité deux fois.
     */
    public function markCompleted(ReservationPayment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $payment = ReservationPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($payment->status === 'completed') {
                return;
            }

            $payment->update(['status' => 'completed', 'paid_at' => now()]);

            $reservation = Reservation::whereKey($payment->reservation_id)->lockForUpdate()->firstOrFail();
            $reservation->update(['payment_status' => Reservation::PAYMENT_DEPOSIT_PAID]);

            app(WalletService::class)->creditDepositForReservation($reservation);
            app(WalletService::class)->notifyReservationConfirmed($reservation);
        });
    }

    public function markFailed(ReservationPayment $payment, ?string $reason = null): void
    {
        $payment->update([
            'status' => 'failed',
            'failed_at' => now(),
            'failure_reason' => $reason,
        ]);
        $payment->reservation()->update(['payment_status' => Reservation::PAYMENT_FAILED]);
    }

    /**
     * Demande l'état du paiement à CinetPay (jamais déduit de ce que dit le client) et l'enregistre :
     * « completed », « pending » (en cours, rien ne change) ou « failed ».
     */
    public function verify(ReservationPayment $payment, string $source): string
    {
        if ($payment->status === 'completed') {
            return 'completed';
        }
        $status = app(CinetPayService::class)->checkPaymentStatus($payment->gateway_txn_id);
        if ($status['success']) {
            $this->markCompleted($payment);

            return 'completed';
        }
        if (($status['status'] ?? '') === 'PENDING') {
            return 'pending';
        }
        $this->markFailed($payment, $source.' : statut '.($status['status'] ?? '?'));

        return 'failed';
    }
}
