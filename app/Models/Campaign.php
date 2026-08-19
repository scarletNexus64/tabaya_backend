<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Campaign extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'description',
        'goal_amount',
        'current_amount',
        'contributors_count',
        'image',
        'latitude',
        'longitude',
        'country_code',
        'region_id',
        'city',
        'media',
        'status',
        'start_date',
        'end_date',
        'admin_notes',
    ];

    protected function casts(): array
    {
        return [
            'goal_amount' => 'decimal:2',
            'current_amount' => 'decimal:2',
            'contributors_count' => 'integer',
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'media' => 'array',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    // Relations
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function contributions()
    {
        return $this->hasMany(Contribution::class);
    }

    // Helpers
    public function getProgressPercentage()
    {
        if ($this->goal_amount == 0) {
            return 0;
        }
        return min(100, ($this->current_amount / $this->goal_amount) * 100);
    }

    public function isActive()
    {
        return $this->status === 'active';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isCompleted()
    {
        return $this->status === 'completed';
    }
}
