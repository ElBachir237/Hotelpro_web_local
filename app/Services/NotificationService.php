<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use App\Models\Reservation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    /**
     * Créer une notification pour un utilisateur
     */
    public function create(
        User $user,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'info',
        ?string $color = null,
        $notifiable = null,
        ?array $data = null,
        ?string $actionUrl = null,
        ?string $actionText = null,
        ?string $deduplicateKey = null
    ): UserNotification {
        $actionUrl = $this->normalizeActionUrl($actionUrl);
        $payload = [
            'user_id' => $user->id,
            'type' => $type,
            'deduplicate_key' => $deduplicateKey,
            'title' => $title,
            'message' => $message,
            'icon' => $icon,
            'color' => $color ?? $this->getDefaultColor($icon),
            'notifiable_type' => $notifiable ? get_class($notifiable) : null,
            'notifiable_id' => $notifiable ? $notifiable->id : null,
            'data' => $data,
            'action_url' => $actionUrl,
            'action_text' => $actionText,
        ];

        if (!$deduplicateKey) {
            return UserNotification::create($payload);
        }

        try {
            return UserNotification::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'deduplicate_key' => $deduplicateKey,
                ],
                $payload
            );
        } catch (QueryException $exception) {
            // Tolère les appels simultanés créant la même clé.
            if ((string) $exception->getCode() === '23000') {
                return UserNotification::where('user_id', $user->id)
                    ->where('deduplicate_key', $deduplicateKey)
                    ->firstOrFail();
            }

            throw $exception;
        }
    }

    /**
     * Convertit les URLs absolues en URLs relatives pour éviter de figer une IP.
     */
    private function normalizeActionUrl(?string $actionUrl): ?string
    {
        if (!$actionUrl) {
            return null;
        }

        // Déjà relatif
        if (str_starts_with($actionUrl, '/')) {
            return $actionUrl;
        }

        $parts = parse_url($actionUrl);
        if ($parts === false) {
            return $actionUrl;
        }

        $path = $parts['path'] ?? '/';
        $query = isset($parts['query']) ? ('?' . $parts['query']) : '';
        $fragment = isset($parts['fragment']) ? ('#' . $parts['fragment']) : '';

        return $path . $query . $fragment;
    }

    /**
     * Notifier tous les utilisateurs d'un hôtel
     */
    public function notifyHotelUsers(
        int $hotelId,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'info',
        ?string $color = null,
        $notifiable = null,
        ?array $data = null,
        ?string $actionUrl = null,
        ?string $actionText = null,
        ?string $deduplicateKey = null
    ): void {
        $users = User::where('hotel_id', $hotelId)->get();
        
        foreach ($users as $user) {
            $this->create(
                $user,
                $type,
                $title,
                $message,
                $icon,
                $color,
                $notifiable,
                $data,
                $actionUrl,
                $actionText,
                $deduplicateKey
            );
        }
    }

    /**
     * Notifier les utilisateurs d'un hôtel ayant un rôle donné (ex. housekeeping).
     */
    public function notifyHousekeeping(
        int $hotelId,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'info',
        ?string $color = null,
        $notifiable = null,
        ?string $actionUrl = null,
        ?string $actionText = null
    ): void {
        $users = User::where('hotel_id', $hotelId)->role('housekeeping')->get();
        foreach ($users as $user) {
            $this->create(
                $user,
                $type,
                $title,
                $message,
                $icon,
                $color,
                $notifiable,
                $notifiable ? ['room_id' => $notifiable->id ?? null, 'room_number' => $notifiable->room_number ?? null] : null,
                $actionUrl,
                $actionText
            );
        }
    }

    /**
     * Notifier les utilisateurs buanderie (rôle laundry) d'un hôtel.
     */
    public function notifyLaundry(
        int $hotelId,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'info',
        ?string $color = null,
        $notifiable = null,
        ?string $actionUrl = null,
        ?string $actionText = null
    ): void {
        $users = User::where('hotel_id', $hotelId)->role('laundry')->get();
        foreach ($users as $user) {
            $this->create(
                $user,
                $type,
                $title,
                $message,
                $icon,
                $color,
                $notifiable,
                $notifiable ? ['collection_id' => $notifiable->id ?? null, 'room_id' => $notifiable->room_id ?? null] : null,
                $actionUrl,
                $actionText
            );
        }
    }

    /**
     * Notifier les réceptionnistes d'un hôtel (ex. panne critique en chambre occupée).
     */
    public function notifyReception(
        int $hotelId,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'info',
        ?string $color = null,
        $notifiable = null,
        ?string $actionUrl = null,
        ?string $actionText = null
    ): void {
        $users = User::where('hotel_id', $hotelId)->role('receptionist')->get();
        foreach ($users as $user) {
            $this->create(
                $user,
                $type,
                $title,
                $message,
                $icon,
                $color,
                $notifiable,
                $notifiable ? ['panne_id' => $notifiable->id ?? null, 'room_id' => $notifiable->room_id ?? null] : null,
                $actionUrl,
                $actionText
            );
        }
    }

    /**
     * Notifier les admins hôtel (rôle hotel-admin) d'un hôtel donné.
     */
    public function notifyHotelAdmins(
        int $hotelId,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'info',
        ?string $color = null,
        $notifiable = null,
        ?array $data = null,
        ?string $actionUrl = null,
        ?string $actionText = null
    ): void {
        $users = User::where('hotel_id', $hotelId)->role('hotel-admin')->get();
        foreach ($users as $user) {
            $this->create(
                $user,
                $type,
                $title,
                $message,
                $icon,
                $color,
                $notifiable,
                $data,
                $actionUrl,
                $actionText
            );
        }
    }

    /**
     * Notifier le service technique / maintenance d'un hôtel (panne signalée).
     */
    public function notifyMaintenance(
        int $hotelId,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'warning',
        ?string $color = null,
        $notifiable = null,
        ?string $actionUrl = null,
        ?string $actionText = null
    ): void {
        $users = User::where('hotel_id', $hotelId)->role('maintenance')->get();
        foreach ($users as $user) {
            $this->create(
                $user,
                $type,
                $title,
                $message,
                $icon,
                $color ?? 'warning',
                $notifiable,
                $notifiable ? ['panne_id' => $notifiable->id ?? null, 'room_id' => $notifiable->room_id ?? null] : null,
                $actionUrl,
                $actionText
            );
        }
    }

    /**
     * Notifier les utilisateurs selon leur rôle
     */
    public function notifyByRole(
        string $role,
        string $type,
        string $title,
        string $message,
        ?string $icon = 'info',
        ?string $color = null,
        $notifiable = null,
        ?array $data = null,
        ?string $actionUrl = null,
        ?string $actionText = null
    ): void {
        $users = User::role($role)->get();
        
        foreach ($users as $user) {
            $this->create(
                $user,
                $type,
                $title,
                $message,
                $icon,
                $color,
                $notifiable,
                $data,
                $actionUrl,
                $actionText
            );
        }
    }

    /**
     * Notification pour nouvelle réservation
     */
    public function notifyNewReservation(Reservation $reservation): void
    {
        $hotel = $reservation->hotel;
        $clientName = $reservation->client_full_name ?? 'Client';
        
        $this->notifyHotelUsers(
            $hotel->id,
            'new_reservation',
            'Nouvel enregistrement',
            "Nouvel enregistrement de {$clientName}",
            'success',
            null,
            $reservation,
            [
                'reservation_id' => $reservation->id,
                'client_name' => $clientName,
                'check_in' => $reservation->check_in_date?->format('d/m/Y'),
                'check_out' => $reservation->check_out_date?->format('d/m/Y'),
            ],
            route('hotel.reservations.show', $reservation),
            'Voir l\'enregistrement',
            $this->reservationDeduplicateKey('new_reservation', $reservation)
        );
    }

    /**
     * Notification pour check-in
     */
    public function notifyCheckIn(Reservation $reservation): void
    {
        $hotel = $reservation->hotel;
        $clientName = $reservation->client_full_name ?? 'Client';
        
        $this->notifyHotelUsers(
            $hotel->id,
            'check_in',
            'Arrivée Client',
            "{$clientName} vient d'arriver",
            'info',
            null,
            $reservation,
            [
                'reservation_id' => $reservation->id,
                'client_name' => $clientName,
                'room' => $reservation->room?->number,
            ],
            route('hotel.reservations.show', $reservation),
            'Voir l\'enregistrement',
            $this->reservationDeduplicateKey('check_in', $reservation)
        );
    }

    /**
     * Notification pour check-out
     */
    public function notifyCheckOut(Reservation $reservation): void
    {
        $hotel = $reservation->hotel;
        $clientName = $reservation->client_full_name ?? 'Client';
        
        $this->notifyHotelUsers(
            $hotel->id,
            'check_out',
            'Départ Client',
            "{$clientName} vient de partir",
            'warning',
            null,
            $reservation,
            [
                'reservation_id' => $reservation->id,
                'client_name' => $clientName,
                'room' => $reservation->room?->number,
            ],
            route('hotel.reservations.show', $reservation),
            'Voir l\'enregistrement',
            $this->reservationDeduplicateKey('check_out', $reservation)
        );
    }

    /**
     * Notification pour réservation validée
     */
    public function notifyReservationValidated(Reservation $reservation): void
    {
        $hotel = $reservation->hotel;
        $clientName = $reservation->client_full_name ?? 'Client';
        
        // Si pas de chambre assignée, envoyer une notification d'alerte
        if (!$reservation->room_id) {
            $this->notifyHotelUsers(
                $hotel->id,
                'reservation_validated_no_room',
                '⚠️ Enregistrement validé - Chambre requise',
                "L'enregistrement de {$clientName} a été validé mais aucune chambre n'est assignée. Veuillez assigner une chambre pour permettre le check-in.",
                'warning',
                null,
                $reservation,
                [
                    'reservation_id' => $reservation->id,
                    'client_name' => $clientName,
                    'requires_room' => true,
                ],
                route('reception.reservations.edit', $reservation),
                'Assigner une chambre',
                $this->reservationDeduplicateKey('reservation_validated_no_room', $reservation)
            );
        } else {
            $this->notifyHotelUsers(
                $hotel->id,
                'reservation_validated',
                'Enregistrement validé',
                "L'enregistrement de {$clientName} a été validé",
                'success',
                null,
                $reservation,
                [
                    'reservation_id' => $reservation->id,
                    'client_name' => $clientName,
                ],
                route('reception.reservations.show', $reservation),
                'Voir l\'enregistrement',
                $this->reservationDeduplicateKey('reservation_validated', $reservation)
            );
        }
    }
    
    /**
     * Notification pour tentative de check-in sans chambre
     */
    public function notifyCheckInNoRoom(Reservation $reservation): void
    {
        $hotel = $reservation->hotel;
        $clientName = $reservation->client_full_name ?? 'Client';
        
        $this->notifyHotelUsers(
            $hotel->id,
            'check_in_no_room',
            '⚠️ Check-in Impossible',
            "Impossible d'effectuer le check-in de {$clientName} : aucune chambre n'est assignée à cet enregistrement.",
            'danger',
            null,
            $reservation,
            [
                'reservation_id' => $reservation->id,
                'client_name' => $clientName,
                'requires_room' => true,
            ],
            route('reception.reservations.edit', $reservation),
            'Assigner une chambre',
            $this->reservationDeduplicateKey('check_in_no_room', $reservation)
        );
    }

    private function reservationDeduplicateKey(string $eventType, Reservation $reservation): string
    {
        $statusVersion = $reservation->updated_at?->timestamp ?? now()->timestamp;

        return implode(':', [
            'reservation',
            $reservation->id,
            $eventType,
            $statusVersion,
        ]);
    }

    /**
     * Obtenir la couleur par défaut selon l'icône
     */
    private function getDefaultColor(string $icon): string
    {
        return match($icon) {
            'success' => '#198754',
            'error', 'danger' => '#dc3545',
            'warning' => '#ffc107',
            'info' => '#0dcaf0',
            default => '#6c757d',
        };
    }

    /**
     * Marquer toutes les notifications comme lues pour un utilisateur
     */
    public function markAllAsRead(User $user): int
    {
        return UserNotification::where('user_id', $user->id)
            ->where('read', false)
            ->update([
                'read' => true,
                'read_at' => now(),
            ]);
    }

    /**
     * Supprimer les anciennes notifications (plus de 30 jours)
     */
    public function cleanOldNotifications(int $days = 30): int
    {
        return UserNotification::where('created_at', '<', now()->subDays($days))
            ->where('read', true)
            ->delete();
    }
}

