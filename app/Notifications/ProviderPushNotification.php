<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Services\Alerts\MemberAlerts;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Prévient un prestataire sur son téléphone. Push seulement : l'espace du site reçoit déjà sa notification et son
 * e-mail, un second enregistrement ferait doublon. Suit le réglage « réservations » du membre.
 */
class ProviderPushNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $title,
        public readonly string $message,
        public readonly ?string $path = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ! $notifiable instanceof User || NotificationPreference::allows($notifiable, MemberAlerts::BOOKING) ? [PushChannel::class] : [];
    }

    /** @return array{title: string, body: string, data: array<string, string|null>} */
    public function toPush(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->message, 'data' => ['type' => MemberAlerts::BOOKING, 'path' => $this->path]];
    }
}
