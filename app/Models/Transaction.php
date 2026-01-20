<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'contribution_id',
        'transaction_id',
        'payment_gateway',
        'amount',
        'fees',
        'status',
        'payment_method',
        'gateway_response',
        'error_message',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fees' => 'decimal:2',
            'gateway_response' => 'array',
            'completed_at' => 'datetime',
        ];
    }

    // Relations
    public function contribution()
    {
        return $this->belongsTo(Contribution::class);
    }

    // Helpers
    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function isFailed()
    {
        return $this->status === 'failed';
    }
}
