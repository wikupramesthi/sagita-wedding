<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ConsultationExport;
use App\Http\Controllers\Controller;
use App\Services\Analytics\PaymentAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentAnalyticsController extends Controller
{
    public function __construct(private readonly PaymentAnalyticsService $analytics) {}

    public function index(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.view'), 404);

        return view('pages.analytics.payments.index', [
            'title' => 'Analytics Pembayaran',
            'analytics' => $this->analytics->summary($this->validateFilters($request)),
        ]);
    }

    public function exportCsv(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);

        $analytics = $this->analytics->summary($this->validateFilters($request));
        $rows = $this->analytics->exportRows($analytics);
        $filename = 'laporan-pembayaran-'.$analytics['filters']['from'].'-'.$analytics['filters']['to'].'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, ['Bagian', 'Label / Tanggal', 'Nilai / Transaksi', 'Lunas / Nominal', 'Nominal / Keterangan', 'Keterangan']);

            foreach ($rows as $row) {
                fputcsv($handle, array_map(
                    fn (mixed $value): string => ConsultationExport::escape(is_null($value) ? '' : (string) $value),
                    $row
                ));
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);

        $analytics = $this->analytics->summary($this->validateFilters($request));

        return Pdf::loadView('pages.analytics.payments.laporan', ['analytics' => $analytics])
            ->setPaper('a4', 'landscape')
            ->download('laporan-pembayaran-'.$analytics['filters']['from'].'-'.$analytics['filters']['to'].'.pdf');
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'method' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::METHODS, ['all']))],
            'status' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::STATUSES, ['all']))],
        ]);
    }
}
