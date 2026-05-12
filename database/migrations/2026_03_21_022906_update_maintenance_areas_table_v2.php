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
        Schema::table('maintenance_areas', function (Blueprint $table) {
            $table->string('code', 50)->nullable()->after('hotel_id');
            $table->string('floor', 50)->nullable()->after('name');
            $table->string('building', 100)->nullable()->after('floor');
            $table->string('zone', 100)->nullable()->after('building');
            $table->string('photo_path')->nullable()->after('description');
            $table->boolean('is_active')->default(true)->after('technical_state');
            $table->integer('display_order')->default(0)->after('is_active');
            
            // On indexe le code pour des recherches rapides
            $table->index(['hotel_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_areas', function (Blueprint $table) {
            $table->dropColumn(['code', 'floor', 'building', 'zone', 'photo_path', 'is_active', 'display_order']);
        });
    }
};
