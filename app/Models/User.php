<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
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

    /**
     * Check if user has enough AI credits.
     */
    public function hasAiCredits(int $amount = 1): bool
    {
        return $this->is_admin || $this->ai_credits_balance >= $amount;
    }

    /**
     * Deduct AI credits from user balance.
     */
    public function deductAiCredits(int $amount = 1): bool
    {
        if ($this->is_admin) {
            return true;
        }

        if ($this->ai_credits_balance < $amount) {
            return false;
        }

        $this->decrement('ai_credits_balance', $amount);

        return true;
    }
}
