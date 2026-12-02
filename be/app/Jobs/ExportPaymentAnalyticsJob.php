<?php

namespace App\Jobs;

use App\Exports\PaymentAnalyticsExport;
use App\Models\PaymentAnalyticsExport as ExportModel;
use App\Models\User;
use App\Notifications\PaymentAnalyticsAlertNotification;
use App\Services\Analytics\PaymentAnalyticsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;
use Maatwebsite\Excel\Facades\Excel;

class ExportPaymentAnalyticsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $userUuid, public array $filters, public ?string $exportUuid = null) {}

    public function handle(PaymentAnalyticsService $analytics): void
    {
        $export = $this->exportUuid ? ExportModel::query()->find($this->exportUuid) : null;
        try {
            $data = $analytics->summary($this->filters);
            $sort = in_array($this->filters['sort'] ?? 'time', ['time', 'amount', 'order'], true) ? $this->filters['sort'] : 'time';
            $dir = ($this->filters['dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
            $fileName = 'payment-analytics-export-' . now()->format('Ymd-His') . '-' . substr((string) $this->exportUuid, 0, 8) . '.xlsx';
            $name = 'reports/' . $fileName;
            Excel::store(new PaymentAnalyticsExport($analytics->exportRows($data, $sort, $dir), $analytics->exportHeadings(), 'Pembayaran'), $name, 'local');
            $export?->forceFill(['status' => 'ready', 'file_path' => $name, 'file_name' => $fileName, 'period_label' => $data['period_label'] ?? '-', 'completed_at' => now(), 'error_message' => null])->save();
            $this->notifyUser(['Ekspor analitik pembayaran siap diunduh (periode ' . ($data['period_label'] ?? '-') . ').'], $data['period_label'] ?? '-');
        } catch (\Throwable $e) {
            $export?->forceFill(['status' => 'failed', 'error_message' => mb_substr($e->getMessage(), 0, 1000), 'completed_at' => now()])->save();
            $this->notifyUser(['Ekspor analitik pembayaran gagal: ' . $e->getMessage() . '. Coba persempit filter atau ulangi.'], '-');
        }
    }

    private function notifyUser(array $issues, string $period): void
    {
        $user = User::where('uuid', $this->userUuid)->first();
        if ($user) Notification::send($user, new PaymentAnalyticsAlertNotification(['issues' => $issues, 'period' => $period]));
    }
}
