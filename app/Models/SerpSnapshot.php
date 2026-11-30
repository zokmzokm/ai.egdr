<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SerpSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'keyword_id',
        'provider',
        'raw',
        'ai_overview',
        'fetched_at',
    ];

    protected $casts = [
        'raw' => 'array',
        'ai_overview' => 'array',
        'fetched_at' => 'datetime',
    ];

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(SerpResult::class)->orderBy('position');
    }
}
