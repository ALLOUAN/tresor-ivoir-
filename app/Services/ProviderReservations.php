<?php

namespace App\Services;

use App\Mail\ReservationCancelledByProviderMail;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\VisitorSystemNotification;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

/** Décision de l'établissement sur une réservation, partagée par l'espace prestataire du site et l'application. */
class ProviderReservations
{
    /** Confirme ou annule ; retourne true si l'établissement vient d'annuler (client prévenu, acompte à rembourser). */
    public function updateStatus(Reservation $reservation, string $status): bool
    {
        $wasCancelled = $reservation->status === Reservation::STATUS_CANCELLED;
        $cancelling = ! $wasCancelled && $status === Reservation::STATUS_CANCELLED;
        $reservation->update(['status' => $status] + ($cancelling ? [
            'cancelled_by' => Reservation::CANCELLED_BY_PROVIDER,
            'cancelled_at' => now(),
            // Annulation par l'établissement : l'acompte payé est toujours rendu en totalité.
            'refund_due_xof' => $reservation->payment_status === Reservation::PAYMENT_DEPOSIT_PAID ? (int) $reservation->deposit_amount_xof : null,
        ] : []));

        // Annulation par l'établissement : le client est prévenu et, si un acompte a été payé,
        // l'administration est alertée pour le rembourser (la part du prestataire reste gelée).
        if ($cancelling) {
            if ($reservation->email) {
                Mail::to($reservation->email)->queue(new ReservationCancelledByProviderMail($reservation));
            }
            app(\App\Services\TextMessenger::class)->sendLater($reservation->phone, 'Trésors d\'Ivoire : '.$reservation->accommodation_name.' a annulé votre réservation '.$reservation->reference.'. Détails envoyés par e-mail.');

            if ($reservation->payment_status === Reservation::PAYMENT_DEPOSIT_PAID) {
                $admins = User::query()->where('role', 'admin')->where('is_active', true)->get();
                Notification::send($admins, new VisitorSystemNotification(
                    'Remboursement à effectuer',
                    'L\'établissement '.$reservation->accommodation_name.' a annulé la réservation '.$reservation->reference
                        .' dont l\'acompte ('.number_format((int) $reservation->deposit_amount_xof, 0, ',', ' ').' XOF) est payé.',
                    route('admin.reservations.show', $reservation),
                ));
            }
        }

        return $cancelling;
    }
}
