<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PrivacyPolicy extends Model
{
    protected $fillable = [
        'type',
        'title',
        'content',
        'version',
        'is_active',
        'effective_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'effective_date' => 'datetime',
    ];

    /**
     * Get active policy by type
     */
    public static function getActiveByType(string $type): ?self
    {
        return Cache::remember(
            "privacy_policy_{$type}",
            now()->addHours(24),
            fn() => self::where('type', $type)
                ->where('is_active', true)
                ->latest('effective_date')
                ->first()
        );
    }

    /**
     * Clear cache
     */
    public static function clearCache(?string $type = null): void
    {
        if ($type) {
            Cache::forget("privacy_policy_{$type}");
        } else {
            Cache::forget('privacy_policy_privacy');
            Cache::forget('privacy_policy_terms');
            Cache::forget('privacy_policy_cgu');
            Cache::forget('privacy_policy_cookies');
        }
    }

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function ($policy) {
            self::clearCache($policy->type);
        });

        static::deleted(function ($policy) {
            self::clearCache($policy->type);
        });
    }
}
