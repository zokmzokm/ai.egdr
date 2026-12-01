<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Keyword extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'keyword',
        'location_code',
        'language_code',
        'last_checked_at',
    ];

    protected $casts = [
        'location_code' => 'integer',
        'last_checked_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(SerpSnapshot::class);
    }

    public function latestSnapshot(): HasOne
    {
        return $this->hasOne(SerpSnapshot::class)->latestOfMany('fetched_at');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function rankSnapshots(): HasMany
    {
        return $this->hasMany(RankSnapshot::class)->latest('checked_at');
    }

    public function latestRankSnapshot(): HasOne
    {
        return $this->hasOne(RankSnapshot::class)->latestOfMany('checked_at');
    }
}
