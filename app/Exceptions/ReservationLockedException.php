<?php

namespace App\Exceptions;

/**
 * Exception levée lorsqu'une réservation est verrouillée et ne peut pas être modifiée
 */
class ReservationLockedException extends ReservationException
{
    /**
     * Créer une instance de l'exception
     */
    public static function modificationNotAllowed(string $status): self
    {
        return new self(
            "Cet enregistrement est dans un statut '{$status}' et ne peut plus être modifié pour des raisons de sécurité et de traçabilité."
        );
    }
    
    /**
     * Créer une instance pour les données critiques verrouillées
     */
    public static function criticalDataLocked(): self
    {
        return new self(
            "Les données critiques de cet enregistrement sont verrouillées et ne peuvent plus être modifiées après le check-in."
        );
    }
}

