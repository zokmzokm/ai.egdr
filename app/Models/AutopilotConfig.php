<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutopilotConfig extends Model
{
    protected $fillable = [
        'project_id',
        'user_id',
        'is_enabled',
        'emergency_paused',
        'auto_publish_approved',
        'monthly_budget_usd',
        'spent_this_month_usd',
        'rules',
        'last_run_at',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'emergency_paused' => 'boolean',
        'auto_publish_approved' => 'boolean',
        'monthly_budget_usd' => 'float',
        'spent_this_month_usd' => 'float',
        'rules' => 'array',
        'last_run_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
