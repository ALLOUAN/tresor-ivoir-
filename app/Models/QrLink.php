<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * QR code imprimé par l'administration : code court et stable (/q/{code}) vers un contenu du site (QrTargets).
 *
 * @property string $code
 * @property string $label
 * @property string $target_type
 */
class QrLink extends Model
{
    protected $fillable = ['code', 'label', 'target_type', 'target_id', 'target_sector', 'target_path', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'last_scanned_at' => 'datetime'];
    }

    /** Code de 8 caractères sans ambiguïté à l'œil (ni 0/O ni 1/I/l), unique. */
    public static function newCode(): string
    {
        do {
            $code = collect(range(1, 8))->map(fn () => '23456789ABCDEFGHJKMNPQRSTUVWXYZ'[random_int(0, 30)])->implode('');
        } while (self::where('code', $code)->exists());

        return $code;
    }

    /** Adresse imprimée dans le QR : courte et stable (la page visée peut changer d'adresse). */
    public function shortUrl(): string
    {
        return route('qr.open', $this->code);
    }

    /** Compte une lecture (site ou application). */
    public function recordScan(bool $fromApp): void
    {
        $this->increment($fromApp ? 'scans_app' : 'scans_web', 1, ['last_scanned_at' => now()]);
    }

    public function scans(): int
    {
        return (int) $this->scans_web + (int) $this->scans_app;
    }

    public static function normalize(string $code): string
    {
        return Str::upper(trim($code));
    }
}
