<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jeton Firebase Cloud Messaging d'une installation de l'application (notifications push).
 *
 * @property string $token
 * @property string $platform
 * @property ?int $user_id
 */
class DeviceToken extends Model
{
    public const PLATFORMS = ['android', 'ios'];

    protected $fillable = ['user_id', 'token', 'token_hash', 'platform', 'locale', 'app_version', 'last_seen_at'];

    protected $hidden = ['token', 'token_hash'];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public static function hashOf(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Jeton enregistré, par sa valeur. */
    public function scopeForToken(Builder $q, string $token): Builder
    {
        return $q->where('token_hash', self::hashOf($token));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
