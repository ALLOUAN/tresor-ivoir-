<?php

namespace App\Models;

use App\Services\Alerts\MemberAlerts;
use Illuminate\Database\Eloquent\Model;

/**
 * Réglages des notifications d'un membre, par type d'alerte (MemberAlerts::TYPES). Un type absent est activé.
 *
 * @property array<string, bool> $settings
 */
class NotificationPreference extends Model
{
    protected $fillable = ['user_id', 'settings'];

    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    /** Réglages complets du membre (tous les types, activés par défaut). @return array<string, bool> */
    public static function of(User $user): array
    {
        $saved = self::where('user_id', $user->id)->value('settings');
        $saved = is_string($saved) ? (json_decode($saved, true) ?: []) : ((array) $saved);

        return collect(MemberAlerts::TYPES)->mapWithKeys(fn (string $t) => [$t => (bool) ($saved[$t] ?? true)])->all();
    }

    public static function allows(User $user, string $type): bool
    {
        return self::of($user)[$type] ?? true;
    }

    /** @param array<string, bool> $changes types connus seulement */
    public static function change(User $user, array $changes): array
    {
        $settings = array_merge(self::of($user), array_intersect_key($changes, array_flip(MemberAlerts::TYPES)));
        self::updateOrCreate(['user_id' => $user->id], ['settings' => $settings]);

        return $settings;
    }
}
