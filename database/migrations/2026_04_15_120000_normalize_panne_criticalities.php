<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('pannes') || !Schema::hasColumn('pannes', 'criticality')) {
            return;
        }

        DB::table('pannes')
            ->whereIn('criticality', ['low', 'medium', 'legere', 'importante'])
            ->update(['criticality' => 'important']);

        DB::table('pannes')
            ->whereIn('criticality', ['critical', 'critique', 'urgent'])
            ->update(['criticality' => 'urgent']);
    }

    public function down(): void
    {
        if (!Schema::hasTable('pannes') || !Schema::hasColumn('pannes', 'criticality')) {
            return;
        }

        DB::table('pannes')
            ->where('criticality', 'important')
            ->update(['criticality' => 'medium']);

        DB::table('pannes')
            ->where('criticality', 'urgent')
            ->update(['criticality' => 'critical']);
    }
};
