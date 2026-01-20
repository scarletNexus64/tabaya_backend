<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProfessionalMessage extends Model
{
    protected $fillable = [
        'user_id',
        'message_type',
        'subject',
        'title',
        'content',
        'attachments',
        'status',
        'admin_reply',
        'replied_by',
        'replied_at',
        'read_at',
    ];

    protected $casts = [
        'attachments' => 'array',
        'replied_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    /**
     * Relations
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function repliedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'replied_by');
    }

    /**
     * Scopes
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeRead($query)
    {
        return $query->whereIn('status', ['read', 'replied', 'closed']);
    }

    /**
     * Helpers
     */
    public function markAsRead(): void
    {
        if ($this->status === 'pending') {
            $this->update([
                'status' => 'read',
                'read_at' => now(),
            ]);
        }
    }

    public function reply(string $replyContent, int $adminId): void
    {
        $this->update([
            'admin_reply' => $replyContent,
            'replied_by' => $adminId,
            'replied_at' => now(),
            'status' => 'replied',
        ]);
    }

    public function close(): void
    {
        $this->update(['status' => 'closed']);
    }

    /**
     * Get message type label
     */
    public function getMessageTypeLabelAttribute(): string
    {
        return match($this->message_type) {
            'withdrawal_request' => 'Demande de retrait',
            'campaign_approval' => 'Demande d\'approbation de campagne',
            'technical_support' => 'Support technique',
            'general_inquiry' => 'Question générale',
            'complaint' => 'Réclamation',
            'other' => 'Autre',
            default => 'Inconnu',
        };
    }

    /**
     * Get status label
     */
    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'pending' => 'En attente',
            'read' => 'Lu',
            'replied' => 'Répondu',
            'closed' => 'Fermé',
            default => 'Inconnu',
        };
    }

    /**
     * Get status color
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'warning',
            'read' => 'info',
            'replied' => 'success',
            'closed' => 'gray',
            default => 'gray',
        };
    }
}
