<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Invoice extends Model
{
    protected $fillable = [
        'user_id',
        'payment_id',
        'invoice_number',
        'amount_egp',
        'discount_egp',
        'total_egp',
        'billing_cycle',
        'status',
        'issued_at',
    ];

    protected $casts = [
        'amount_egp' => 'float',
        'discount_egp' => 'float',
        'total_egp' => 'float',
        'issued_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
