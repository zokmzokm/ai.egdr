<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RankSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'keyword_id',
        'position',
        'previous_position',
        'delta',
        'ranking_url',
        'ai_overview_cited',
        'serp_features',
        'source',
        'checked_at',
    ];

    protected $casts = [
        'position' => 'integer',
        'previous_position' => 'integer',
        'delta' => 'integer',
        'ai_overview_cited' => 'boolean',
        'serp_features' => 'array',
        'checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }
}
