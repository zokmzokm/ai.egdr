<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TechnicalAudit extends Model
{
    protected $fillable = [
        'project_id',
        'user_id',
        'target_url',
        'score',
        'summary',
        'issues',
        'status',
        'audited_at',
    ];

    protected $casts = [
        'score' => 'integer',
        'summary' => 'array',
        'issues' => 'array',
        'audited_at' => 'datetime',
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
