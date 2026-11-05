<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Traits\HasPermissions;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, HasPermissions, Notifiable, SoftDeletes;

    protected $fillable = [
        'uuid', 'email', 'password_hash', 'first_name', 'last_name',
        'phone', 'avatar_url', 'role', 'granted_permissions', 'is_active', 'is_verified',
        'locale', 'last_login_at', 'email_verified_at', 'terms_accepted_at',
        'payout_method', 'payout_account_number', 'payout_account_name',
    ];

    protected $hidden = ['password_hash'];

    protected $authPasswordName = 'password_hash';

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'password_hash' => 'hashed',
            'granted_permissions' => 'array',
            'is_active' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    public function sendPasswordResetNotification(mixed $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    protected static function booted(): void
    {
        static::creating(fn (User $user) => $user->uuid ??= (string) Str::uuid());
    }

    public function providers()
    {
        return $this->hasMany(Provider::class);
    }

    public function articles()
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function uploadedArticles()
    {
        return $this->belongsToMany(Article::class, 'article_uploader')
            ->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function sessions()
    {
        return $this->hasMany(UserSession::class);
    }

    public function passwordResets()
    {
        return $this->hasMany(PasswordReset::class);
    }

    public function newsletterSubscription()
    {
        return $this->hasOne(NewsletterSubscriber::class);
    }

    public function mediaPurchases(): HasMany
    {
        return $this->hasMany(MediaPurchase::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(VisitorFavorite::class);
    }

    /** Appareils (application mobile) qui reçoivent les notifications push du membre. */
    public function deviceTokens(): HasMany
    {
        return $this->hasMany(DeviceToken::class);
    }

    public function sentProviderConversationMessages(): HasMany
    {
        return $this->hasMany(ProviderConversationMessage::class, 'sender_id');
    }

    public function conversations(): HasMany
    {
        return $this->hasMany(Conversation::class, 'client_id');
    }

    public function sentConversationMessages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'sender_id');
    }

    public function wallet()
    {
        return $this->hasOne(Wallet::class);
    }

    public function payoutRequests(): HasMany
    {
        return $this->hasMany(PayoutRequest::class);
    }

    public function getFullNameAttribute(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function getInitialsAttribute(): string
    {
        return strtoupper(substr($this->first_name, 0, 1).substr($this->last_name, 0, 1));
    }
}
