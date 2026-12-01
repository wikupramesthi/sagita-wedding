<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        try {
            Schema::table('payments', function (Blueprint $table) {
                $table->index(['created_at', 'status'], 'payments_created_status_idx');
                $table->index(['paid_at', 'status'], 'payments_paid_status_idx');
                $table->index('payment_gateway', 'payments_gateway_idx');
            });
        } catch (\Throwable) {}
    }

    public function down(): void
    {
        try {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropIndex('payments_created_status_idx');
                $table->dropIndex('payments_paid_status_idx');
                $table->dropIndex('payments_gateway_idx');
            });
        } catch (\Throwable) {}
    }
};
