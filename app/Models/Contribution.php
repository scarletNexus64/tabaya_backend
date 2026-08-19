<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contribution extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'campaign_id',
        'amount',
        'status',
        'payment_method',
        'message',
        'is_anonymous',
        // Donateur invité (contribution sans compte)
        'guest_name',
        'guest_email',
        'guest_phone',
        // Références du paiement KPay
        'payment_reference',
        'payment_id',
        'payment_external_id',
        'payment_provider',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'is_anonymous' => 'boolean',
        ];
    }

    // Relations

    /**
     * Auteur de la contribution.
     *
     * La relation est tolérante au null : une contribution peut provenir d'un
     * donateur invité (sans compte). withDefault() évite alors toute erreur
     * lors de l'accès aux attributs de l'utilisateur.
     */
    public function user()
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    public function campaign()
    {
        return $this->belongsTo(Campaign::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    // Helpers

    public function isCompleted()
    {
        return $this->status === 'completed';
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    /**
     * La contribution provient-elle d'un donateur sans compte ?
     */
    public function isGuest(): bool
    {
        return $this->user_id === null;
    }

    /**
     * Statut terminal : plus aucune évolution attendue (idempotence webhook).
     */
    public function isTerminal(): bool
    {
        return in_array($this->status, ['completed', 'failed', 'refunded'], true);
    }

    /**
     * Nom à afficher pour le donateur (respecte l'anonymat).
     */
    public function getDonorNameAttribute(): string
    {
        if ($this->is_anonymous) {
            return 'Donateur anonyme';
        }

        if ($this->user_id !== null && $this->relationLoaded('user') === false) {
            $this->load('user');
        }

        return $this->user_id !== null
            ? (string) ($this->user->name ?? 'Donateur')
            : (string) ($this->guest_name ?: 'Donateur');
    }

    /**
     * Adresse e-mail de contact du donateur (compte ou invité).
     */
    public function getDonorEmailAttribute(): ?string
    {
        return $this->user_id !== null
            ? ($this->user->email ?? null)
            : $this->guest_email;
    }
}
