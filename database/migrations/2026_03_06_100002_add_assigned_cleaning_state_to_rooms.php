<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Axe 5 spec: état ASSIGNEE (chambre assignée à un agent, pas encore commencée).
     * Aucune modification de schéma nécessaire : cleaning_state est un string(50),
     * on utilise la valeur 'assigned' côté application. Cette migration documente
     * l'usage et assure la cohérence des index si besoin.
     */
    public function up(): void
    {
        // Pas de nouvelle colonne : cleaning_state accepte déjà 'assigned'
        // Room::getGlobalStatus() et HousekeepingController seront mis à jour pour gérer 'assigned'
    }

    public function down(): void
    {
        //
    }
};
