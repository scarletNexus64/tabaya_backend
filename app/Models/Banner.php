<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    protected $fillable = [
        'title',
        'text',
        'image',
        'link_url',
        'link_text',
        'type',
        'start_date',
        'end_date',
        'duration_days',
        'position',
        'order',
        'is_active',
        'is_closable',
        'views_count',
        'clicks_count',
        'created_by',
    ];

    protected $casts = [
        'start_date' => 'datetime',
        'end_date' => 'datetime',
        'is_active' => 'boolean',
        'is_closable' => 'boolean',
        'views_count' => 'integer',
        'clicks_count' => 'integer',
        'duration_days' => 'integer',
        'order' => 'integer',
    ];

    /**
     * Relations
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Boot
     */
    protected static function boot()
    {
        parent::boot();

        // Calculer end_date si duration_days est fourni
        static::creating(function ($banner) {
            if ($banner->duration_days && $banner->start_date && !$banner->end_date) {
                $banner->end_date = $banner->start_date->copy()->addDays($banner->duration_days);
            }

            if (!$banner->start_date) {
                $banner->start_date = now();
            }
        });

        static::updating(function ($banner) {
            if ($banner->isDirty('duration_days') && $banner->duration_days && $banner->start_date) {
                $banner->end_date = $banner->start_date->copy()->addDays($banner->duration_days);
            }
        });

        // Supprimer l'image si la bannière est supprimée
        static::deleting(function ($banner) {
            if ($banner->image && Storage::disk('public')->exists($banner->image)) {
                Storage::disk('public')->delete($banner->image);
            }
        });
    }

    /**
     * Scopes
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')
                    ->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')
                    ->orWhere('end_date', '>=', now());
            });
    }

    public function scopeExpired($query)
    {
        return $query->where('end_date', '<', now());
    }

    public function scopeScheduled($query)
    {
        return $query->where('start_date', '>', now());
    }

    public function scopeByPosition($query, string $position)
    {
        return $query->where('position', $position);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('order')->orderBy('created_at', 'desc');
    }

    /**
     * Helpers
     */
    public function isActive(): bool
    {
        if (!$this->is_active) {
            return false;
        }

        // Vérifier les dates
        if ($this->start_date && $this->start_date->isFuture()) {
            return false;
        }

        if ($this->end_date && $this->end_date->isPast()) {
            return false;
        }

        return true;
    }

    public function isExpired(): bool
    {
        return $this->end_date && $this->end_date->isPast();
    }

    public function isScheduled(): bool
    {
        return $this->start_date && $this->start_date->isFuture();
    }

    public function incrementViews(): void
    {
        $this->increment('views_count');
    }

    public function incrementClicks(): void
    {
        $this->increment('clicks_count');
    }

    /**
     * Accesseurs
     */
    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }

        return Storage::disk('public')->url($this->image);
    }

    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }

        if ($this->isExpired()) {
            return 'expired';
        }

        if ($this->isScheduled()) {
            return 'scheduled';
        }

        return 'active';
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'active' => 'Actif',
            'inactive' => 'Inactif',
            'expired' => 'Expiré',
            'scheduled' => 'Planifié',
            default => 'Inconnu',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'active' => 'success',
            'inactive' => 'gray',
            'expired' => 'danger',
            'scheduled' => 'warning',
            default => 'gray',
        };
    }

    public function getTypeColorAttribute(): string
    {
        return match($this->type) {
            'info' => 'info',
            'warning' => 'warning',
            'success' => 'success',
            'danger' => 'danger',
            'promo' => 'primary',
            default => 'gray',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return match($this->type) {
            'info' => 'Information',
            'warning' => 'Avertissement',
            'success' => 'Succès',
            'danger' => 'Danger',
            'promo' => 'Promotion',
            default => 'Autre',
        };
    }

    /**
     * Get active banners for frontend display
     */
    public static function getActiveBanners(?string $position = null): \Illuminate\Database\Eloquent\Collection
    {
        $query = static::active()->ordered();

        if ($position) {
            $query->byPosition($position);
        }

        return $query->get();
    }
}
