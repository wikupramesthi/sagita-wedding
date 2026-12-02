<?php

namespace App\Console\Commands;

use App\Mail\PaymentAnalyticsReportMail;
use App\Models\SystemSetting;
use App\Services\Analytics\PaymentAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class SendPaymentAnalyticsReport extends Command
{
    protected $signature = 'analytics:payments-report {--frequency=}';
    protected $description = 'Kirim laporan analytics pembayaran terjadwal';

    public function handle(PaymentAnalyticsService $analytics): int
    {
        $setting = SystemSetting::query()->first();
        if (! $setting?->payment_report_enabled) return self::SUCCESS;
        $freq = $this->option('frequency') ?: ($setting->payment_report_frequency ?: 'daily');
        if (($setting->payment_report_frequency ?: 'daily') !== $freq) return self::SUCCESS;
        $last = $setting->payment_report_last_sent_at;
        if ($freq === 'daily' && $last?->isToday()) return self::SUCCESS;
        if ($freq === 'weekly' && $last?->gt(now()->subDays(6))) return self::SUCCESS;

        $from = $freq === 'weekly' ? now()->subDays(6)->toDateString() : now()->toDateString();
        $data = $analytics->summary(['from' => $from, 'to' => now()->toDateString()]);
        $pdf = Pdf::loadView('pages.analytics.payments.laporan', ['analytics' => $data])->setPaper('a4', 'landscape')->output();
        $name = 'reports/payment-analytics-'.$freq.'-'.now()->format('Ymd-His').'.pdf';
        Storage::disk('local')->put($name, $pdf);
        $path = Storage::disk('local')->path($name);

        $emails = collect([$setting->payment_report_email, $setting->payment_alert_email])->filter()->unique()->all();
        foreach ($emails as $email) { Mail::to($email)->send(new PaymentAnalyticsReportMail($data, $path)); }

        $setting->forceFill(['payment_report_last_sent_at' => now()])->save();
        $this->info('Report sent.');
        return self::SUCCESS;
    }
}
