<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'country_code',
        'country_name',
        'is_active',
        'campaigns_count',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'campaigns_count' => 'integer',
        ];
    }

    // Relations
    public function campaigns()
    {
        return $this->hasMany(Campaign::class);
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
