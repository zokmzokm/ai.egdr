<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GscMetric extends Model
{
    protected $fillable = [
        'project_id',
        'query',
        'page_url',
        'device',
        'country',
        'clicks',
        'impressions',
        'ctr',
        'position',
        'date',
    ];

    protected $casts = [
        'clicks' => 'integer',
        'impressions' => 'integer',
        'ctr' => 'float',
        'position' => 'float',
        'date' => 'date',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
