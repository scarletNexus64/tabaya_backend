<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PushNotification extends Model
{
    protected $fillable = [
        'user_id',
        'send_type',
        'title',
        'content',
        'data',
        'status',
        'scheduled_at',
        'sent_at',
        'recipients_count',
        'sent_count',
        'failed_count',
        'created_by',
    ];

    protected $casts = [
        'data' => 'array',
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'recipients_count' => 'integer',
        'sent_count' => 'integer',
        'failed_count' => 'integer',
    ];

    /**
     * Relations
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scopes
     */
    public function scopeMass($query)
    {
        return $query->where('send_type', 'mass');
    }

    public function scopeIndividual($query)
    {
        return $query->where('send_type', 'individual');
    }

    public function scopeSent($query)
    {
        return $query->where('status', 'sent');
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', ['draft', 'scheduled']);
    }

    /**
     * Helpers
     */
    public function isMass(): bool
    {
        return $this->send_type === 'mass';
    }

    public function isSent(): bool
    {
        return $this->status === 'sent';
    }

    public function markAsSent(): void
    {
        $this->update([
            'status' => 'sent',
            'sent_at' => now(),
        ]);
    }

    public function markAsFailed(): void
    {
        $this->update([
            'status' => 'failed',
        ]);
    }

    /**
     * Get recipient name (for individual notifications)
     */
    public function getRecipientNameAttribute(): ?string
    {
        if ($this->isMass()) {
            return 'Tous les utilisateurs';
        }

        return $this->user?->name ?? 'Utilisateur supprimé';
    }

    /**
     * Get status badge color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'draft' => 'gray',
            'scheduled' => 'warning',
            'sending' => 'info',
            'sent' => 'success',
            'failed' => 'danger',
            default => 'gray',
        };
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'draft' => 'Brouillon',
            'scheduled' => 'Planifié',
            'sending' => 'Envoi en cours',
            'sent' => 'Envoyé',
            'failed' => 'Échec',
            default => 'Inconnu',
        };
    }
}
