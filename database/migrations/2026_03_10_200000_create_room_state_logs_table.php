<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Historique sécurisé des changements d'état de chambre.
     * Ne remplace pas room_state_history (plus détaillé par type d'état),
     * mais fournit une vue unifiée avant/après pour chaque transition critique.
     */
    public function up(): void
    {
        if (Schema::hasTable('room_state_logs')) {
            return;
        }

        Schema::create('room_state_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role', 100)->nullable();

            $table->string('occupation_state_before', 50)->nullable();
            $table->string('occupation_state_after', 50)->nullable();
            $table->string('cleaning_state_before', 50)->nullable();
            $table->string('cleaning_state_after', 50)->nullable();
            $table->string('technical_state_before', 50)->nullable();
            $table->string('technical_state_after', 50)->nullable();

            $table->text('reason')->nullable();
            $table->timestamp('created_at');

            $table->index(['room_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('room_state_logs');
    }
};

