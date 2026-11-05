<?php

namespace App\Notifications;

use App\Models\NotificationPreference;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Alerte d'un membre : dans son espace du site (notifications, même format que VisitorSystemNotification) et en
 * notification push sur ses appareils. Envoyée après la validation de la transaction en cours, hors requête.
 *
 * $type : booking | nearby_event | suggestions ; $path : écran à ouvrir dans l'application ; $url : page du site.
 */
class MemberAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly string $message,
        public readonly ?string $url = null,
        public readonly ?string $path = null,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        // L'alerte reste dans l'espace du membre ; la notification push suit ses réglages (type coupé : pas de push).
        $push = ! $notifiable instanceof User || NotificationPreference::allows($notifiable, $this->type);

        return $push ? ['database', PushChannel::class] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['title' => $this->title, 'message' => $this->message, 'url' => $this->url, 'type' => $this->type, 'path' => $this->path];
    }

    /** @return array{title: string, body: string, data: array<string, string|null>} */
    public function toPush(object $notifiable): array
    {
        return ['title' => $this->title, 'body' => $this->message, 'data' => ['type' => $this->type, 'path' => $this->path]];
    }
}
