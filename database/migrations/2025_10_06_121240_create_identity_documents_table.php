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
        Schema::create('identity_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pre_reservation_id')->constrained('pre_reservations')->cascadeOnDelete();
            $table->string('type')->nullable();
            $table->string('front_path')->nullable();
            $table->string('back_path')->nullable();
            $table->json('ocr_data')->nullable();
            // Champs ajoutés pour les nouvelles fonctionnalités (numéro et infos de délivrance)
            $table->string('number')->nullable();
            $table->date('delivery_date')->nullable();
            $table->string('delivery_place')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('identity_documents');
    }
};
