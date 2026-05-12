<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pannes', function (Blueprint $table) {
            $table->string('criticality', 20)->default('important')->after('description');
            $table->timestamp('first_action_at')->nullable()->after('reported_at');
            $table->timestamp('escalation_sent_at')->nullable()->after('first_action_at');
            $table->foreignId('technician_id')->nullable()->after('resolved_at')->constrained('users')->nullOnDelete();
            $table->text('resolution_notes')->nullable()->after('technician_id');
            $table->unsignedInteger('duration_minutes')->nullable()->after('resolution_notes');
        });
    }

    public function down(): void
    {
        Schema::table('pannes', function (Blueprint $table) {
            $table->dropForeign(['technician_id']);
            $table->dropColumn([
                'criticality',
                'first_action_at',
                'escalation_sent_at',
                'technician_id',
                'resolution_notes',
                'duration_minutes',
            ]);
        });
    }
};
