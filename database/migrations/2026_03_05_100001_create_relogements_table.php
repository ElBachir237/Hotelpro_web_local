<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('relogements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained('reservations')->cascadeOnDelete();
            $table->foreignId('old_room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('new_room_id')->constrained('rooms')->cascadeOnDelete();
            $table->foreignId('panne_id')->nullable()->constrained('pannes')->nullOnDelete();
            $table->text('reason');
            $table->timestamp('moved_at');
            $table->foreignId('moved_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['reservation_id']);
            $table->index(['old_room_id', 'new_room_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relogements');
    }
};
