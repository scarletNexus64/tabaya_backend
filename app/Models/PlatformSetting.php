<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class PlatformSetting extends Model
{
    protected $fillable = [
        'key',
        'type',
        'value',
        'group',
        'description',
    ];

    /**
     * Get a setting value by key
     */
    public static function get(string $key, $default = null)
    {
        return Cache::remember("setting.{$key}", 3600, function () use ($key, $default) {
            $setting = static::where('key', $key)->first();

            if (!$setting) {
                return $default;
            }

            return static::castValue($setting->value, $setting->type);
        });
    }

    /**
     * Set a setting value by key
     */
    public static function set(string $key, $value): void
    {
        $setting = static::where('key', $key)->first();

        if ($setting) {
            $setting->update(['value' => $value]);
        } else {
            static::create([
                'key' => $key,
                'value' => $value,
            ]);
        }

        Cache::forget("setting.{$key}");
    }

    /**
     * Cast value to the appropriate type
     */
    protected static function castValue($value, string $type)
    {
        return match ($type) {
            'boolean' => (bool) $value,
            'integer' => (int) $value,
            'decimal', 'float' => (float) $value,
            'array', 'json' => json_decode($value, true),
            default => $value,
        };
    }

    /**
     * Get deposit commission percentage
     */
    public static function getDepositCommission(): float
    {
        return (float) static::get('deposit_commission_percentage', 2.00);
    }

    /**
     * Get withdrawal commission percentage
     */
    public static function getWithdrawalCommission(): float
    {
        return (float) static::get('withdrawal_commission_percentage', 0.00);
    }

    /**
     * Get minimum deposit amount
     */
    public static function getMinimumDeposit(): float
    {
        return (float) static::get('minimum_deposit_amount', 100.00);
    }

    /**
     * Get minimum withdrawal amount
     */
    public static function getMinimumWithdrawal(): float
    {
        return (float) static::get('minimum_withdrawal_amount', 500.00);
    }

    /**
     * Get FCFA to USD exchange rate
     */
    public static function getExchangeRate(): float
    {
        return (float) static::get('fcfa_to_usd_exchange_rate', 655.00);
    }

    /**
     * Get minimum PayPal amount in USD
     */
    public static function getPayPalMinAmountUSD(): float
    {
        return (float) static::get('paypal_min_amount_usd', 1.00);
    }

    /**
     * Clear all settings cache
     */
    public static function clearCache(): void
    {
        Cache::tags(['settings'])->flush();
    }

    /**
     * Boot the model
     */
    protected static function boot()
    {
        parent::boot();

        static::saved(function ($setting) {
            Cache::forget("setting.{$setting->key}");
        });

        static::deleted(function ($setting) {
            Cache::forget("setting.{$setting->key}");
        });
    }
}
