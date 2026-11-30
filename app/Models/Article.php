<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'project_id',
        'keyword_id',
        'title',
        'slug',
        'content',
        'content_html',
        'status',
        'score',
        'score_breakdown',
        'schema_json',
        'wp_post_id',
        'scheduled_at',
        'published_at',
    ];

    protected $casts = [
        'score' => 'integer',
        'score_breakdown' => 'array',
        'schema_json' => 'array',
        'wp_post_id' => 'integer',
        'scheduled_at' => 'datetime',
        'published_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function keyword(): BelongsTo
    {
        return $this->belongsTo(Keyword::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ArticleVersion::class)->latest();
    }

    public function getSeoScoreAttribute(): int
    {
        return $this->score ?? 0;
    }
}
