<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        Schema::table('user_notifications', function (Blueprint $table): void {
            if (!Schema::hasColumn('user_notifications', 'deduplicate_key')) {
                $table->string('deduplicate_key', 191)->nullable()->after('type');
            }
        });

        Schema::table('user_notifications', function (Blueprint $table): void {
            $table->unique(['user_id', 'deduplicate_key'], 'user_notifications_user_dedup_unique');
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('user_notifications')) {
            return;
        }

        Schema::table('user_notifications', function (Blueprint $table): void {
            $table->dropUnique('user_notifications_user_dedup_unique');
        });

        Schema::table('user_notifications', function (Blueprint $table): void {
            if (Schema::hasColumn('user_notifications', 'deduplicate_key')) {
                $table->dropColumn('deduplicate_key');
            }
        });
    }
};
