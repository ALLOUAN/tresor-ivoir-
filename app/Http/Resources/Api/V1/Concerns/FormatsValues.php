<?php

namespace App\Http\Resources\Api\V1\Concerns;

use DateTimeInterface;

/** Mises en forme communes des ressources de l'API (URL absolues, dates ISO 8601, nombres). */
trait FormatsValues
{
    /** « /storage/… » → « https://site/storage/… » : l'application n'a pas à connaître l'adresse du site. */
    protected function absoluteUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        return preg_match('#^https?://#i', $url) ? $url : url($url);
    }

    protected function isoDate(?DateTimeInterface $date): ?string
    {
        return $date?->format(DATE_ATOM);
    }

    /** Texte saisi : espaces de bord retirés ; vide → null (l'application n'affiche pas de bloc vide). */
    protected function cleanText(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    protected function decimal(mixed $value): ?float
    {
        return $value === null || $value === '' ? null : (float) $value;
    }

    /**
     * Numéro de contact affichable : tel qu'écrit, au format international (+225 ajouté à un numéro ivoirien à
     * 10 chiffres) pour l'appel, et lien WhatsApp pour un mobile (Côte d'Ivoire : 01, 05, 07 ; fixes 21, 25, 27
     * exclus ; autres pays : proposé). Numéro illisible : tout à null.
     *
     * @return array{phone: ?string, phone_e164: ?string, whatsapp_url: ?string}
     */
    protected function phoneContact(?string $phone): array
    {
        $phone = filled($phone) ? trim($phone) : null;
        $e164 = app(\App\Services\TextMessenger::class)->normalize($phone);

        return [
            'phone' => $e164 ? $phone : null,
            'phone_e164' => $e164,
            'whatsapp_url' => $e164 && (! str_starts_with($e164, '+225') || preg_match('/^\+2250[157]\d{8}$/', $e164)) ? 'https://wa.me/'.ltrim($e164, '+') : null,
        ];
    }
}
