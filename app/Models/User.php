<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Services\Access\CreditService;
use App\Services\Access\EntitlementService;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone', 'is_admin', 'ai_credits_balance', 'locale', 'google_id', 'avatar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'ai_credits_balance' => 'integer',
        ];
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function aiCalls(): HasMany
    {
        return $this->hasMany(AiCall::class);
    }

    public function isOwnerUnlimited(): bool
    {
        return app(EntitlementService::class)->isOwnerUnlimited($this);
    }

    public function isSimulatingCustomer(): bool
    {
        return app(EntitlementService::class)->isSimulating($this);
    }

    public function canAccessFeature(string $feature): bool
    {
        return app(EntitlementService::class)->canAccessFeature($this, $feature);
    }

    /**
     * Check if user has enough AI credits.
     */
    public function hasAiCredits(int $amount = 1): bool
    {
        return app(CreditService::class)->hasCredits($this, $amount);
    }

    /**
     * Deduct AI credits from user balance.
     */
    public function deductAiCredits(int $amount = 1): bool
    {
        return app(CreditService::class)->deductCredits($this, $amount);
    }
}
