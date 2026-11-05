<?php

namespace App\Notifications\Channels;

use App\Models\DeviceToken;
use App\Services\Push\FcmClient;
use Illuminate\Notifications\Notification;

/**
 * Canal « push » des notifications Laravel : envoie toPush($notifiable) — ['title', 'body', 'data' => [...]] — à
 * chaque appareil du membre (DeviceToken). Les jetons que Firebase déclare invalides sont oubliés.
 * Usage : via() renvoie [..., PushChannel::class] ; sans appareil ni configuration Firebase, rien n'est envoyé.
 */
class PushChannel
{
    public function __construct(private FcmClient $fcm) {}

    /** @return array<string, string> résultat par appareil (identifiant => sent|invalid|failed|disabled) */
    public function send(object $notifiable, Notification $notification): array
    {
        if (! method_exists($notification, 'toPush') || ! method_exists($notifiable, 'deviceTokens')) {
            return [];
        }
        $message = $notification->toPush($notifiable);
        if (! is_array($message) || empty($message['title'])) {
            return [];
        }

        $results = [];
        foreach ($notifiable->deviceTokens()->get() as $device) {
            /** @var DeviceToken $device */
            $result = $this->fcm->send($device->token, (string) $message['title'], (string) ($message['body'] ?? ''), (array) ($message['data'] ?? []));
            if ($result === FcmClient::INVALID_TOKEN) {
                $device->delete();
            }
            $results[$device->id] = $result;
        }

        return $results;
    }
}
