<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ConsultationExport;
use App\Exports\PaymentAnalyticsExport;
use App\Http\Controllers\Controller;
use App\Models\PaymentAnalyticsSavedFilter;
use App\Models\SystemSetting;
use App\Services\Analytics\PaymentAnalyticsService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class PaymentAnalyticsController extends Controller
{
    public function __construct(private readonly PaymentAnalyticsService $analytics) {}

    public function index(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.view'), 404);
        $analytics = $this->analytics->summary($this->validateFilters($request));
        $savedFilters = PaymentAnalyticsSavedFilter::query()->where('user_uuid', auth()->user()->uuid)->latest()->get();
        $settings = SystemSetting::query()->first();
        return view('pages.analytics.payments.index', ['title' => 'Analytics Pembayaran', 'analytics' => $analytics, 'savedFilters' => $savedFilters, 'settings' => $settings]);
    }

    public function data(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.view'), 404);
        $filters = $this->validateFilters($request);
        return response()->json($this->analytics->paginate($filters, (int) $request->integer('per_page', 15), (int) $request->integer('page', 1)));
    }

    public function saveFilter(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.view'), 404);
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $filters = $this->analytics->normalizeFilters($this->validateFilters($request));
        PaymentAnalyticsSavedFilter::updateOrCreate(['user_uuid' => auth()->user()->uuid, 'name' => $data['name']], ['filters' => $filters]);
        return back()->with('success', 'Filter disimpan.');
    }

    public function deleteFilter(PaymentAnalyticsSavedFilter $savedFilter)
    {
        abort_unless(auth()->user()?->can('analytics.payments.view'), 404);
        abort_unless($savedFilter->user_uuid === auth()->user()->uuid, 404);
        $savedFilter->delete();
        return back()->with('success', 'Filter dihapus.');
    }

    public function updateSettings(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $data = $request->validate([
            'payment_alert_enabled' => ['nullable', 'boolean'],
            'payment_alert_pending_threshold' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'payment_alert_failed_threshold' => ['nullable', 'integer', 'min:1', 'max:9999'],
            'payment_alert_success_rate_min' => ['nullable', 'integer', 'min:0', 'max:100'],
            'payment_alert_email' => ['nullable', 'email', 'max:191'],
            'payment_alert_whatsapp' => ['nullable', 'string', 'max:30'],
            'payment_report_enabled' => ['nullable', 'boolean'],
            'payment_report_frequency' => ['nullable', Rule::in(['daily', 'weekly'])],
            'payment_report_time' => ['nullable', 'date_format:H:i'],
            'payment_report_email' => ['nullable', 'email', 'max:191'],
            'payment_report_whatsapp' => ['nullable', 'string', 'max:30'],
        ]);
        foreach (['payment_alert_enabled','payment_report_enabled'] as $bool) { $data[$bool] = $request->boolean($bool); }
        SystemSetting::singleton()->forceFill($data)->save();
        return back()->with('success', 'Pengaturan alert/laporan disimpan.');
    }

    public function exportCsv(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $analytics = $this->analytics->summary($this->validateFilters($request));
        $rows = $this->analytics->exportRows($analytics);
        $filename = 'laporan-pembayaran-'.$analytics['filters']['from'].'-'.$analytics['filters']['to'].'.csv';
        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w'); fwrite($handle, "\xEF\xBB\xBF"); fputcsv($handle, $this->analytics->exportHeadings());
            foreach ($rows as $row) { fputcsv($handle, array_map(fn (mixed $value): string => ConsultationExport::escape(is_null($value) ? '' : (string) $value), $row)); }
            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportXlsx(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $analytics = $this->analytics->summary($this->validateFilters($request));
        $filename = 'laporan-pembayaran-'.$analytics['filters']['from'].'-'.$analytics['filters']['to'].'.xlsx';
        return Excel::download(new PaymentAnalyticsExport($this->analytics->exportRows($analytics), $this->analytics->exportHeadings(), 'Pembayaran'), $filename);
    }

    public function exportPdf(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $analytics = $this->analytics->summary($this->validateFilters($request));
        return Pdf::loadView('pages.analytics.payments.laporan', ['analytics' => $analytics])->setPaper('a4', 'landscape')->download('laporan-pembayaran-'.$analytics['filters']['from'].'-'.$analytics['filters']['to'].'.pdf');
    }

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'],
            'method' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::METHODS, ['all']))],
            'status' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::STATUSES, ['all']))],
            'verification' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::VERIFICATIONS, ['all']))],
            'q' => ['nullable', 'string', 'max:100'],
            'amount_min' => ['nullable', 'numeric', 'min:0'], 'amount_max' => ['nullable', 'numeric', 'min:0'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50,100'], 'page' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
