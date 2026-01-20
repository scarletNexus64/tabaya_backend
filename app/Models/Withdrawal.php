<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Withdrawal extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'campaign_id',
        'user_id',
        'amount',
        'fees',
        'net_amount',
        'phone_number',
        'payment_method',
        'status',
        'reference',
        'provider_reference',
        'rejection_reason',
        'notes',
        'provider_response',
        'approved_at',
        'processed_at',
        'completed_at',
        'approved_by',
    ];

    protected $casts = [
        'provider_response' => 'array',
        'approved_at' => 'datetime',
        'processed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    // Relations
    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    // Helpers
    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function isProcessing()
    {
        return $this->status === 'processing';
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function isRejected()
    {
        return $this->status === 'rejected';
    }

    public function isFailed()
    {
        return $this->status === 'failed';
    }

    /**
     * Generate unique reference for withdrawal
     */
    public static function generateReference(): string
    {
        $prefix = 'WTH';
        $timestamp = now()->format('YmdHis');
        $random = substr(uniqid(), -4);
        return "{$prefix}-{$timestamp}-{$random}";
    }

    /**
     * Calculate fees based on amount and payment method
     */
    public static function calculateFees(float $amount, string $paymentMethod): float
    {
        // Exemple: 2% de frais pour Mobile Money, gratuit pour virement bancaire
        return match($paymentMethod) {
            'mobile_money' => $amount * 0.02, // 2%
            'bank_transfer' => 0,
            'cash' => 0,
            default => 0,
        };
    }
}
