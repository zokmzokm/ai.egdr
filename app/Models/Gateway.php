<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gateway extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
        'name',
        'driver',
        'credentials',
        'settings',
        'is_active',
        'is_default',
        'sort',
    ];

    protected $casts = [
        'credentials' => 'encrypted:array',
        'settings' => 'array',
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'sort' => 'integer',
    ];

    /**
     * Scope query to active gateways of specific type.
     */
    public function scopeActive($query, ?string $type = null)
    {
        $q = $query->where('is_active', true);
        if ($type) {
            $q->where('type', $type);
        }

        return $q->orderBy('sort');
    }

    /**
     * Get default gateway for a type.
     */
    public static function getDefault(string $type): ?self
    {
        return static::where('type', $type)
            ->where('is_active', true)
            ->where('is_default', true)
            ->first() ?? static::where('type', $type)->where('is_active', true)->orderBy('sort')->first();
    }
}
