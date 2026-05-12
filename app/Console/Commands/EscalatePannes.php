<?php

namespace App\Console\Commands;

use App\Models\Panne;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class EscalatePannes extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'maintenance:escalate-pannes';

    /**
     * The console command description.
     */
    protected $description = 'Vérifie les pannes non prises en charge et envoie les notifications d\'escalade selon la criticité.';

    public function handle(NotificationService $notifications): int
    {
        $now = now();

        // Seules les pannes signalées, sans première action, donc réellement "non prises en charge".
        $pannes = Panne::where('status', Panne::STATUS_SIGNALEE)
            ->whereNull('first_action_at')
            ->get();

        if ($pannes->isEmpty()) {
            $this->info('Aucune panne à escalader.');
            return self::SUCCESS;
        }

        foreach ($pannes as $panne) {
            if (!$panne->reported_at) {
                continue;
            }

            $criticality = $panne->criticality ?? Panne::CRITICALITY_IMPORTANT;
            $hoursSinceReport = $panne->reported_at->diffInMinutes($now) / 60;
            $hoursSinceEscalation = $panne->escalation_sent_at
                ? $panne->escalation_sent_at->diffInMinutes($now) / 60
                : null;

            // Délais et fréquence de rappel par criticité (spec Axe 2).
            $config = match ($criticality) {
                Panne::CRITICALITY_IMPORTANT => ['first' => 24, 'repeat' => 12],
                Panne::CRITICALITY_URGENT => ['first' => 4, 'repeat' => 2],
                default => null,
            };

            if (!$config) {
                continue;
            }

            // Pas encore à échéance.
            if ($hoursSinceReport < $config['first']) {
                continue;
            }

            // Rappels : respecter la fréquence.
            if ($panne->escalation_sent_at !== null && $hoursSinceEscalation !== null && $hoursSinceEscalation < $config['repeat']) {
                continue;
            }

            $this->escalatePanne($panne, $notifications);

            // On enregistre la dernière escalade (sert aussi pour les rappels).
            $panne->escalation_sent_at = $now;
            $panne->save();
        }

        $this->info('Escalades de pannes traitées.');
        return self::SUCCESS;
    }

    /**
     * Envoyer les notifications d'escalade selon la criticité.
     */
    protected function escalatePanne(Panne $panne, NotificationService $notifications): void
    {
        $hotelId = $panne->hotel_id;
        $location = $panne->location_label;
        $critLabel = $panne->criticality_label;
        $hours = $panne->hours_since_reported !== null
            ? round($panne->hours_since_reported, 1)
            : null;

        $messageSuffix = $hours !== null
            ? "signalée depuis ~{$hours}h, sans prise en charge."
            : 'signalée, sans prise en charge.';

        $title = "Panne {$critLabel} non prise en charge";
        $message = "Une panne {$critLabel} sur {$location} est {$messageSuffix}";

        $actionUrl = route('maintenance.pannes.show', $panne);
        $actionText = 'Voir la panne';

        // Base : toujours prévenir au moins l'admin hôtel.
        $notifications->notifyHotelAdmins(
            $hotelId,
            'panne_escalation_' . $panne->criticality,
            $title,
            $message,
            $panne->criticality === Panne::CRITICALITY_URGENT ? 'danger' : 'warning',
            $panne->criticality === Panne::CRITICALITY_URGENT ? 'danger' : 'warning',
            $panne,
            ['panne_id' => $panne->id, 'hotel_id' => $hotelId],
            $actionUrl,
            $actionText
        );

        // Criticité IMPORTANTE / CRITIQUE : prévenir aussi le service technique.
        if (in_array($panne->criticality, [Panne::CRITICALITY_IMPORTANT, Panne::CRITICALITY_URGENT], true)) {
            $notifications->notifyMaintenance(
                $hotelId,
                'panne_escalation_' . $panne->criticality,
                $title,
                $message,
                'warning',
                null,
                $panne,
                $actionUrl,
                $actionText
            );
        }

        // Critique : prévenir également la direction (super-admin).
        if ($panne->criticality === Panne::CRITICALITY_URGENT) {
            $notifications->notifyByRole(
                'super-admin',
                'panne_escalation_urgent',
                $title . ' (tous hôtels)',
                $message . ' [Hôtel #' . $hotelId . ']',
                'danger',
                'danger',
                $panne,
                ['panne_id' => $panne->id, 'hotel_id' => $hotelId],
                $actionUrl,
                $actionText
            );
        }
    }
}

