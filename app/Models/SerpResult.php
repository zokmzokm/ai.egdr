<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerpResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'serp_snapshot_id',
        'position',
        'url',
        'domain',
        'title',
        'headings',
        'terms',
        'faq',
        'word_count',
    ];

    protected $casts = [
        'position' => 'integer',
        'headings' => 'array',
        'terms' => 'array',
        'faq' => 'array',
        'word_count' => 'integer',
    ];

    public function snapshot(): BelongsTo
    {
        return $this->belongsTo(SerpSnapshot::class, 'serp_snapshot_id');
    }
}
