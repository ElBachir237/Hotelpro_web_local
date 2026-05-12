<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Lignes de quantité par type de linge pour un dépôt linge client.
     */
    public function up(): void
    {
        Schema::create('client_linen_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_linen_id')->constrained('client_linen')->cascadeOnDelete();
            $table->foreignId('laundry_item_type_id')->constrained('laundry_item_types')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_linen_lines');
    }
};
