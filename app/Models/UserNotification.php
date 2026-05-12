<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class UserNotification extends Model
{
    /**
     * Types réservés à certains rôles (les autres ne les voient pas).
     * Clé = type, Valeur = liste de rôles autorisés.
     */
    public const TYPES_BY_ROLE = [
        // Écarts linge client : visibles par le rôle source + hotel-admin
        'client_linen_non_conform_reception' => ['receptionist', 'hotel-admin'],
        'client_linen_non_conform_room' => ['housekeeping', 'hotel-admin'],
        // Notifications vers la buanderie uniquement
        'client_linen_reception' => ['laundry'],
        'client_linen_room' => ['laundry'],
        // Réservations / enregistrements clients : uniquement réception, admin hôtel et super-admin
        'new_reservation' => ['receptionist', 'hotel-admin', 'super-admin'],
        'check_in' => ['receptionist', 'hotel-admin', 'super-admin'],
        'check_out' => ['receptionist', 'hotel-admin', 'super-admin'],
        'reservation_validated' => ['receptionist', 'hotel-admin', 'super-admin'],
        'reservation_validated_no_room' => ['receptionist', 'hotel-admin', 'super-admin'],
        'check_in_no_room' => ['receptionist', 'hotel-admin', 'super-admin'],
    ];
    protected $fillable = [
        'user_id',
        'type',
        'deduplicate_key',
        'title',
        'message',
        'icon',
        'color',
        'notifiable_type',
        'notifiable_id',
        'data',
        'action_url',
        'action_text',
        'read',
        'read_at',
    ];

    protected $casts = [
        'data' => 'array',
        'read' => 'boolean',
        'read_at' => 'datetime',
    ];

    /**
     * Relation avec l'utilisateur
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relation polymorphique avec l'entité notifiable (Reservation, etc.)
     */
    public function notifiable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Marquer comme lu
     */
    public function markAsRead(): void
    {
        if (!$this->read) {
            $this->update([
                'read' => true,
                'read_at' => now(),
            ]);
        }
    }

    /**
     * Scope pour les notifications non lues
     */
    public function scopeUnread($query)
    {
        return $query->where('read', false);
    }

    /**
     * Scope pour les notifications lues
     */
    public function scopeRead($query)
    {
        return $query->where('read', true);
    }

    /**
     * Scope par type
     */
    public function scopeByType($query, string $type)
    {
        return $query->where('type', $type);
    }

    /**
     * Scope récentes (dernières 30 jours)
     */
    public function scopeRecent($query)
    {
        return $query->where('created_at', '>=', now()->subDays(30));
    }

    /**
     * Ne garder que les notifications dont le type est visible par le rôle de l'utilisateur.
     */
    public function scopeVisibleByRole(Builder $query, User $user): Builder
    {
        $restrictedTypes = array_keys(self::TYPES_BY_ROLE);
        if (empty($restrictedTypes)) {
            return $query;
        }
        $allowedTypesForUser = [];
        foreach (self::TYPES_BY_ROLE as $type => $roles) {
            foreach ($roles as $role) {
                if ($user->hasRole($role)) {
                    $allowedTypesForUser[] = $type;
                    break;
                }
            }
        }
        return $query->where(function ($q) use ($restrictedTypes, $allowedTypesForUser) {
            $q->whereNotIn('type', $restrictedTypes)
                ->orWhereIn('type', $allowedTypesForUser);
        });
    }
}
