<?php

namespace App\Services\Alerts;

use App\Models\ArtworkOrder;
use App\Models\BookingRequest;
use App\Models\Provider;
use App\Models\ProviderMember;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\ProviderPushNotification;
use Illuminate\Support\Collection;

/**
 * Notifications push du prestataire (propriétaire de la fiche et membres de son équipe), dans la langue de chacun,
 * ouvrant la bonne fiche de l'espace prestataire de l'application. N'interrompt jamais le parcours qui les déclenche.
 */
class ProviderAlerts
{
    /** Demande reçue. */
    public function requestReceived(BookingRequest $b): void
    {
        $this->send($b->provider, fn (string $l) => [
            __('Nouvelle demande de réservation', [], $l),
            __(':name — :title, :date', ['name' => $b->full_name, 'title' => $b->bookable_name, 'date' => $b->booking_date->format('d/m/Y')], $l),
        ], '/espace-pro/demandes/'.$b->id);
    }

    /** Demande réglée en ligne. */
    public function requestPaid(BookingRequest $b): void
    {
        $this->send($b->provider, fn (string $l) => [
            __('Réservation payée en ligne', [], $l),
            __(':name a réglé :amount FCFA (:ref).', ['name' => $b->full_name, 'amount' => number_format((int) $b->amount_due_xof, 0, ',', ' '), 'ref' => $b->reference], $l),
        ], '/espace-pro/demandes/'.$b->id);
    }

    /** Demande annulée par le client. */
    public function requestCancelled(BookingRequest $b): void
    {
        $this->send($b->provider, fn (string $l) => [
            __('Demande de réservation annulée', [], $l),
            __(':name a annulé sa demande :ref.', ['name' => $b->full_name, 'ref' => $b->reference], $l),
        ], '/espace-pro/demandes/'.$b->id);
    }

    /** Réservation d'hébergement dont l'acompte vient d'être payé. */
    public function reservationPaid(Reservation $r): void
    {
        $this->send($r->provider, fn (string $l) => [
            __('Nouvelle réservation', [], $l),
            __(':name — :place, du :from au :to', ['name' => $r->full_name, 'place' => $r->accommodation_name, 'from' => $r->check_in?->format('d/m'), 'to' => $r->check_out?->format('d/m')], $l),
        ], '/espace-pro/reservations/'.$r->id);
    }

    /** Œuvre vendue (les commandes d'œuvres se suivent dans l'espace du site). */
    public function artworkSold(ArtworkOrder $o): void
    {
        $this->send($o->provider, fn (string $l) => [
            __('Nouvelle vente', [], $l),
            __('Vous avez vendu « :title ».', ['title' => $o->artwork?->title], $l),
        ], null);
    }

    /** @param callable(string): array{0: string, 1: string} $text */
    private function send(?Provider $provider, callable $text, ?string $path): void
    {
        try {
            foreach ($provider ? $this->recipients($provider) : [] as $user) {
                [$title, $body] = $text(in_array($user->locale, ['fr', 'en'], true) ? $user->locale : 'fr');
                $user->notify(new ProviderPushNotification($title, $body, $path));
            }
        } catch (\Throwable $e) {
            report($e); // une alerte ne doit jamais bloquer une réservation ou un paiement
        }
    }

    /** @return Collection<int, User> */
    private function recipients(Provider $provider): Collection
    {
        return User::whereIn('id', ProviderMember::where('provider_id', $provider->id)->pluck('user_id')->push($provider->user_id))->get();
    }
}
