<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Champs pour le flow réservation : motif de rejet, motif de check-out.
     */
    public function up(): void
    {
        if (!Schema::hasTable('reservations')) {
            return;
        }

        Schema::table('reservations', function (Blueprint $table) {
            if (!Schema::hasColumn('reservations', 'reject_reason')) {
                $table->text('reject_reason')->nullable()->after('validated_by');
            }
            if (!Schema::hasColumn('reservations', 'checkout_motif')) {
                $table->text('checkout_motif')->nullable()->after('checked_out_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            if (Schema::hasColumn('reservations', 'reject_reason')) {
                $table->dropColumn('reject_reason');
            }
            if (Schema::hasColumn('reservations', 'checkout_motif')) {
                $table->dropColumn('checkout_motif');
            }
        });
    }
};
