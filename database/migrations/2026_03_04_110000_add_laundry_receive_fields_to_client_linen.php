<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_linen', function (Blueprint $table) {
            $table->string('laundry_receive_status', 20)->nullable()->after('status'); // conform | non_conform
            $table->text('laundry_receive_notes')->nullable()->after('laundry_receive_status');
            $table->timestamp('laundry_received_at_laundry')->nullable()->after('laundry_receive_notes');
        });
    }

    public function down(): void
    {
        Schema::table('client_linen', function (Blueprint $table) {
            $table->dropColumn(['laundry_receive_status', 'laundry_receive_notes', 'laundry_received_at_laundry']);
        });
    }
};

