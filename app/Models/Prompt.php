<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Prompt extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'question',
        'engines',
        'frequency',
        'is_active',
    ];

    protected $casts = [
        'engines' => 'array',
        'is_active' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function runs(): HasMany
    {
        return $this->hasMany(PromptRun::class)->latest('run_at');
    }

    public function latestRun(): HasOne
    {
        return $this->hasOne(PromptRun::class)->latestOfMany('run_at');
    }
}
