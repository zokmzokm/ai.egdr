<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeoFix extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'prompt_run_id',
        'article_id',
        'status',
        'before',
        'fix_content',
        'after',
        'published_at',
        'retested_at',
    ];

    protected $casts = [
        'before' => 'array',
        'fix_content' => 'array',
        'after' => 'array',
        'published_at' => 'datetime',
        'retested_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function promptRun(): BelongsTo
    {
        return $this->belongsTo(PromptRun::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
