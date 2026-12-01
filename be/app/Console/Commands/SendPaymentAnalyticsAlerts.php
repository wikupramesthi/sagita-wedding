<?php

namespace App\Console\Commands;

use App\Jobs\SendTelegramMessage;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\PaymentAnalyticsAlertNotification;
use App\Services\Analytics\PaymentAnalyticsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendPaymentAnalyticsAlerts extends Command
{
    protected $signature = 'analytics:payments-alert';
    protected $description = 'Kirim alert anomali analytics pembayaran';

    public function handle(PaymentAnalyticsService $analytics): int
    {
        $setting = SystemSetting::query()->first();
        if (! $setting?->payment_alert_enabled) return self::SUCCESS;
        if ($setting->payment_alert_last_sent_at && $setting->payment_alert_last_sent_at->gt(now()->subHours(6))) return self::SUCCESS;

        $data = $analytics->summary(['from' => now()->subDays(6)->toDateString(), 'to' => now()->toDateString()]);
        $issues = $data['alerts'] ?? [];
        if (empty($issues)) return self::SUCCESS;

        $payload = ['issues' => $issues, 'period' => $data['period_label']];
        $emails = collect([$setting->payment_alert_email])->filter()->all();
        if ($emails) Notification::route('mail', $emails)->notify(new PaymentAnalyticsAlertNotification($payload));

        $wa = $setting->payment_alert_whatsapp;
        if (filled($wa)) {
            $msg = "*Alert Analytics Pembayaran*\n".implode("\n", array_map(fn($i)=>"- {$i}", $issues))."\nPeriode: {$data['period_label']}\n".route('analytics.payments.index');
            SendTelegramMessage::dispatch($msg); // fallback log/telegram channel; WA gateway used by notification channels where configured
        }

        $admins = User::permission('analytics.payments.view')->get();
        if ($admins->isNotEmpty()) Notification::send($admins, new PaymentAnalyticsAlertNotification($payload));

        $setting->forceFill(['payment_alert_last_sent_at' => now()])->save();
        $this->info('Alert sent.');
        return self::SUCCESS;
    }
}
