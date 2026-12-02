<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            return;
        }

        $connection = Schema::getConnection();
        $driver = $connection->getDriverName();

        if (! Schema::hasColumn('payments', 'analytics_at')) {
            try {
                if (in_array($driver, ['mysql', 'mariadb'], true)) {
                    $connection->statement('ALTER TABLE `payments` ADD COLUMN `analytics_at` DATETIME GENERATED ALWAYS AS (COALESCE(`paid_at`, `created_at`)) STORED');
                } elseif ($driver === 'pgsql') {
                    $connection->statement('ALTER TABLE "payments" ADD COLUMN "analytics_at" TIMESTAMP GENERATED ALWAYS AS (COALESCE("paid_at", "created_at")) STORED');
                } else {
                    $connection->statement('ALTER TABLE "payments" ADD COLUMN "analytics_at" DATETIME GENERATED ALWAYS AS (COALESCE("paid_at", "created_at")) VIRTUAL');
                }
            } catch (\Throwable) {
                // Fall back to COALESCE() in queries when the driver cannot add a generated column.
            }
        }

        if (Schema::hasColumn('payments', 'analytics_at')) {
            try {
                Schema::table('payments', fn (Blueprint $table) => $table->index('analytics_at', 'payments_analytics_at_idx'));
            } catch (\Throwable) {
            }
            try {
                Schema::table('payments', fn (Blueprint $table) => $table->index(['analytics_at', 'status'], 'payments_analytics_at_status_idx'));
            } catch (\Throwable) {
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('payments') || ! Schema::hasColumn('payments', 'analytics_at')) {
            return;
        }

        foreach (['payments_analytics_at_status_idx', 'payments_analytics_at_idx'] as $index) {
            try {
                Schema::table('payments', fn (Blueprint $table) => $table->dropIndex($index));
            } catch (\Throwable) {
            }
        }

        try {
            Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('analytics_at'));
        } catch (\Throwable) {
        }
    }
};
