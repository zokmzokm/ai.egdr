<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutopilotTask extends Model
{
    protected $fillable = [
        'project_id',
        'user_id',
        'cadence',
        'task_type',
        'priority_score',
        'title',
        'recommendation',
        'status',
        'approved_by',
        'approved_at',
        'executed_at',
        'result',
    ];

    protected $casts = [
        'priority_score' => 'integer',
        'approved_at' => 'datetime',
        'executed_at' => 'datetime',
        'result' => 'array',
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
