<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('found_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->onDelete('cascade');
            $table->foreignId('room_id')->nullable()->constrained()->onDelete('set null');
            $table->string('location')->nullable(); // Si non trouvé en chambre (ex: Lobby, Restaurant)
            $table->string('description');
            $table->date('found_at');
            $table->string('storage_location')->nullable(); // Où est gardé l'objet
            $table->enum('status', ['stored', 'claimed', 'returned'])->default('stored');
            $table->string('guest_name')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('found_items');
    }
};
