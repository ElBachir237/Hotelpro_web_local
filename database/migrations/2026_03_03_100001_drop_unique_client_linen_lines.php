<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Permet plusieurs lignes avec le même type (max 2 par type côté formulaire).
     */
    public function up(): void
    {
        if (!Schema::hasTable('client_linen_lines')) {
            return;
        }
        try {
            Schema::table('client_linen_lines', function (Blueprint $table) {
                $table->dropUnique(['client_linen_id', 'laundry_item_type_id']);
            });
        } catch (\Throwable $e) {
            // L'index n'existe pas (migration initiale sans unique ou déjà supprimé)
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('client_linen_lines')) {
            Schema::table('client_linen_lines', function (Blueprint $table) {
                $table->unique(['client_linen_id', 'laundry_item_type_id']);
            });
        }
    }
};
