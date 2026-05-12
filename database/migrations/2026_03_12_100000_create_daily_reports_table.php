<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hotel_id')->constrained()->cascadeOnDelete();
            $table->date('report_date');
            $table->json('data'); // indicateurs : chambres nettoyées, en attente, auto-assignées, temps moyen, etc.
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['hotel_id', 'report_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_reports');
    }
};
