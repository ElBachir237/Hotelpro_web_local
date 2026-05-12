<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checklist_item_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_checklist_id')->constrained()->cascadeOnDelete();
            $table->foreignId('checklist_template_id')->constrained()->cascadeOnDelete();
            $table->boolean('checked')->default(false);
            $table->text('note')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamps();
            $table->unique(['room_checklist_id', 'checklist_template_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_item_results');
    }
};
