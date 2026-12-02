<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminAuditLog extends Model
{
    protected $fillable = [
        'user_id',
        'action',
        'mode',
        'details',
        'ip_address',
    ];

    protected $casts = [
        'details' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(User $user, string $action, string $mode = 'owner_unlimited', array $details = []): self
    {
        return self::create([
            'user_id' => $user->id,
            'action' => $action,
            'mode' => $mode,
            'details' => $details,
            'ip_address' => request()?->ip(),
        ]);
    }
}
