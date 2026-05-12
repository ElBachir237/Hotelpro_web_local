<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Ajouter les colonnes manquantes sur identity_documents
        if (Schema::hasTable('identity_documents')) {
            Schema::table('identity_documents', function (Blueprint $table) {
                if (!Schema::hasColumn('identity_documents', 'number')) {
                    $table->string('number')->nullable()->after('ocr_data');
                }
                if (!Schema::hasColumn('identity_documents', 'delivery_date')) {
                    $table->date('delivery_date')->nullable()->after('number');
                }
                if (!Schema::hasColumn('identity_documents', 'delivery_place')) {
                    $table->string('delivery_place')->nullable()->after('delivery_date');
                }
            });
        }

        // Ajouter les colonnes manquantes sur reservations (sécurité pour sqlite)
        if (Schema::hasTable('reservations')) {
            Schema::table('reservations', function (Blueprint $table) {
                if (!Schema::hasColumn('reservations', 'room_type_id')) {
                    $table->unsignedBigInteger('room_type_id')->nullable()->after('hotel_id');
                }
                if (!Schema::hasColumn('reservations', 'room_id')) {
                    $table->unsignedBigInteger('room_id')->nullable()->after('room_type_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('identity_documents')) {
            Schema::table('identity_documents', function (Blueprint $table) {
                if (Schema::hasColumn('identity_documents', 'number')) {
                    $table->dropColumn('number');
                }
                if (Schema::hasColumn('identity_documents', 'delivery_date')) {
                    $table->dropColumn('delivery_date');
                }
                if (Schema::hasColumn('identity_documents', 'delivery_place')) {
                    $table->dropColumn('delivery_place');
                }
            });
        }

        if (Schema::hasTable('reservations')) {
            Schema::table('reservations', function (Blueprint $table) {
                if (Schema::hasColumn('reservations', 'room_type_id')) {
                    $table->dropColumn('room_type_id');
                }
                if (Schema::hasColumn('reservations', 'room_id')) {
                    $table->dropColumn('room_id');
                }
            });
        }
    }
};

