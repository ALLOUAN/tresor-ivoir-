<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Push\FcmClient;
use Illuminate\Console\Command;

/** Envoie une notification push d'essai aux appareils d'un membre (vérifie la configuration Firebase). */
class SendTestPush extends Command
{
    protected $signature = 'push:test {email : adresse du membre} {--title=Trésors d\'Ivoire} {--body=Notification d\'essai} {--path= : écran à ouvrir au toucher, ex. /reservations}';

    protected $description = 'Envoie une notification push d\'essai aux appareils d\'un membre';

    public function handle(FcmClient $fcm): int
    {
        if (! $fcm->enabled()) {
            $this->error('Firebase n\'est pas configuré : renseignez FCM_CREDENTIALS (fichier JSON du compte de service).');

            return self::FAILURE;
        }
        $user = User::where('email', $this->argument('email'))->first();
        if (! $user) {
            $this->error('Membre introuvable.');

            return self::FAILURE;
        }
        $devices = $user->deviceTokens()->get();
        if ($devices->isEmpty()) {
            $this->warn('Aucun appareil enregistré pour ce membre (ouvrir l\'application connecté).');

            return self::FAILURE;
        }
        foreach ($devices as $device) {
            $result = $fcm->send($device->token, (string) $this->option('title'), (string) $this->option('body'), ['path' => $this->option('path')]);
            if ($result === FcmClient::INVALID_TOKEN) {
                $device->delete();
            }
            $this->line("appareil {$device->id} ({$device->platform}) : {$result}");
        }

        return self::SUCCESS;
    }
}
