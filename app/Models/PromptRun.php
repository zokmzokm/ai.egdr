<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PromptRun extends Model
{
    use HasFactory;

    protected $fillable = [
        'prompt_id',
        'engine',
        'answer',
        'brand_mentioned',
        'url_cited',
        'citation_url',
        'competitors',
        'ai_call_id',
        'run_at',
    ];

    protected $casts = [
        'brand_mentioned' => 'boolean',
        'url_cited' => 'boolean',
        'competitors' => 'array',
        'run_at' => 'datetime',
    ];

    public function prompt(): BelongsTo
    {
        return $this->belongsTo(Prompt::class);
    }

    public function aiCall(): BelongsTo
    {
        return $this->belongsTo(AiCall::class);
    }

    public function geoFix(): HasOne
    {
        return $this->hasOne(GeoFix::class);
    }
}
