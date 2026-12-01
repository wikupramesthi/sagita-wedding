<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->boolean('payment_alert_enabled')->default(false)->after('payment_expiry_minutes');
            $table->unsignedInteger('payment_alert_pending_threshold')->default(5)->after('payment_alert_enabled');
            $table->unsignedInteger('payment_alert_failed_threshold')->default(3)->after('payment_alert_pending_threshold');
            $table->unsignedInteger('payment_alert_success_rate_min')->default(70)->after('payment_alert_failed_threshold');
            $table->string('payment_alert_email')->nullable()->after('payment_alert_success_rate_min');
            $table->string('payment_alert_whatsapp')->nullable()->after('payment_alert_email');
            $table->boolean('payment_report_enabled')->default(false)->after('payment_alert_whatsapp');
            $table->string('payment_report_frequency', 20)->default('daily')->after('payment_report_enabled');
            $table->time('payment_report_time')->nullable()->after('payment_report_frequency');
            $table->string('payment_report_email')->nullable()->after('payment_report_time');
            $table->string('payment_report_whatsapp')->nullable()->after('payment_report_email');
            $table->timestamp('payment_alert_last_sent_at')->nullable()->after('payment_report_whatsapp');
            $table->timestamp('payment_report_last_sent_at')->nullable()->after('payment_alert_last_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn([
                'payment_alert_enabled','payment_alert_pending_threshold','payment_alert_failed_threshold','payment_alert_success_rate_min',
                'payment_alert_email','payment_alert_whatsapp','payment_report_enabled','payment_report_frequency','payment_report_time',
                'payment_report_email','payment_report_whatsapp','payment_alert_last_sent_at','payment_report_last_sent_at',
            ]);
        });
    }
};
