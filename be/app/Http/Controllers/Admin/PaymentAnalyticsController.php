<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ConsultationExport;
use App\Exports\PaymentAnalyticsExport;
use App\Http\Controllers\Controller;
use App\Models\PaymentAnalyticsSavedFilter;
use App\Models\SystemSetting;
use App\Services\Analytics\PaymentAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class PaymentAnalyticsController extends Controller
{
    public function __construct(private readonly PaymentAnalyticsService $analytics) {}

    public function index(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.view'), 404);
        if ($request->boolean('clear')) { session()->forget('payment_analytics_filters'); return redirect()->route('analytics.payments.index'); }
        $filters = $this->validateFilters($request);
        $hasFilterInput = $request->hasAny(['from','to','method','status','verification','aging','q','amount_min','amount_max','compare_from','compare_to','preset']);
        if (! $hasFilterInput && session()->has('payment_analytics_filters')) {
            $filters = $this->analytics->normalizeFilters(session('payment_analytics_filters', []));
        }
        session(['payment_analytics_filters' => $filters]);
        $analytics = $this->analytics->summary($filters);
        $savedFilters = PaymentAnalyticsSavedFilter::query()->where('user_uuid', auth()->user()->uuid)->latest()->get();
        $settings = SystemSetting::query()->first();
        return view('pages.analytics.payments.index', ['title' => 'Analytics Pembayaran', 'analytics' => $analytics, 'savedFilters' => $savedFilters, 'settings' => $settings, 'generatedAt' => now()]);
    }

    public function data(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.view'), 404);
        $filters = $this->validateFilters($request);
        [$sort, $dir] = $this->sortParams($request);
        return response()->json($this->analytics->paginate($filters, (int) $request->integer('per_page', 15), (int) $request->integer('page', 1), $sort, $dir));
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
            'payment_report_enabled' => ['nullable', 'boolean'],
            'payment_report_frequency' => ['nullable', Rule::in(['daily', 'weekly'])],
            'payment_report_time' => ['nullable', 'date_format:H:i'],
            'payment_report_email' => ['nullable', 'email', 'max:191'],
        ]);
        foreach (['payment_alert_enabled','payment_report_enabled'] as $bool) { $data[$bool] = $request->boolean($bool); }
        if (($data['payment_alert_enabled'] ?? false) && blank($data['payment_alert_email'] ?? null)) {
            return back()->withErrors(['payment_alert_email' => 'Isi email alert saat alert diaktifkan.'])->withInput();
        }
        if (($data['payment_report_enabled'] ?? false) && blank($data['payment_report_email'] ?? null)) {
            return back()->withErrors(['payment_report_email' => 'Isi email laporan saat laporan terjadwal diaktifkan.'])->withInput();
        }
        SystemSetting::singleton()->forceFill($data)->save();
        try { \App\Models\AuditLog::create(['user_uuid'=>auth()->user()?->uuid,'user_name'=>auth()->user()?->name,'user_email'=>auth()->user()?->email,'event'=>'updated','auditable_type'=>\App\Models\SystemSetting::class,'auditable_id'=>SystemSetting::singleton()->uuid,'auditable_label'=>'Payment Analytics Alert/Report Settings','new_values'=>$data,'url'=>$request->fullUrl(),'ip_address'=>$request->ip(),'user_agent'=>$request->userAgent()]); } catch (\Throwable) {}
        return back()->with('success', 'Pengaturan alert/laporan disimpan.');
    }

    public function exportCsv(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $analytics = $this->analytics->summary($this->validateFilters($request));
        [$sort, $dir] = $this->sortParams($request);
        $rows = $this->analytics->exportRows($analytics, $sort, $dir);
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
        [$sort, $dir] = $this->sortParams($request);
        $filename = 'laporan-pembayaran-'.$analytics['filters']['from'].'-'.$analytics['filters']['to'].'.xlsx';
        return Excel::download(new PaymentAnalyticsExport($this->analytics->exportRows($analytics, $sort, $dir), $this->analytics->exportHeadings(), 'Pembayaran'), $filename);
    }

    public function exportPdf(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $analytics = $this->analytics->summary($this->validateFilters($request));
        [$sort, $dir] = $this->sortParams($request);
        $analytics['rows'] = $this->analytics->sortRows($analytics['rows'], $sort, $dir);
        return Pdf::loadView('pages.analytics.payments.laporan', ['analytics' => $analytics])->setPaper('a4', 'landscape')->download('laporan-pembayaran-'.$analytics['filters']['from'].'-'.$analytics['filters']['to'].'.pdf');
    }

    public function bulkVerify(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $data = $request->validate([
            'payment_uuids' => ['required', 'array', 'min:1'],
            'payment_uuids.*' => ['uuid'],
            'action' => ['required', Rule::in(['accept','reject'])],
        ]);
        $status = $data['action'] === 'accept' ? 'approved' : 'rejected';
        $payments = \App\Models\Payment\Payment::query()->whereIn('uuid', $data['payment_uuids'])->get();
        $accepted = 0; $rejected = 0; $total = 0;
        foreach ($payments as $payment) {
            $payment->forceFill(['verification_status' => $status, 'verified_by' => auth()->id(), 'verified_at' => now()])->save();
            $total += (float) ($payment->gross_amount ?: $payment->amount ?: 0);
            $data['action'] === 'accept' ? $accepted++ : $rejected++;
            try { \App\Models\AuditLog::create(['user_uuid'=>auth()->user()?->uuid,'user_name'=>auth()->user()?->name,'user_email'=>auth()->user()?->email,'event'=>$data['action']==='accept'?'approved':'rejected','auditable_type'=>\App\Models\Payment\Payment::class,'auditable_id'=>$payment->uuid,'auditable_label'=>$payment->order?->order_number ?: $payment->uuid,'new_values'=>['verification_status'=>$status,'bulk'=>true,'amount'=>(float)($payment->gross_amount?:$payment->amount?:0)],'url'=>$request->fullUrl(),'ip_address'=>$request->ip(),'user_agent'=>$request->userAgent()]); } catch (\Throwable) {}
        }
        $msg = $accepted ? "$accepted pembayaran diterima" : "$rejected pembayaran ditolak";
        return back()->with('success', $msg.' (total Rp '.number_format($total,0,',','.').').');
    }

    public function exportAsync(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $filters = $this->validateFilters($request);
        [$sort, $dir] = $this->sortParams($request);
        $summary = $this->analytics->summary($filters);
        $filters['sort'] = $sort;
        $filters['dir'] = $dir;
        $export = \App\Models\PaymentAnalyticsExport::create([
            'user_uuid' => auth()->user()->uuid, 'status' => 'processing', 'filters' => $filters, 'period_label' => $summary['period_label'] ?? '-',
        ]);
        \App\Jobs\ExportPaymentAnalyticsJob::dispatch(auth()->user()->uuid, $filters, $export->uuid);
        if ($request->expectsJson()) return response()->json(['ok'=>true,'uuid'=>$export->uuid]);
        return back()->with('success', 'Ekspor sedang diproses. Anda akan menerima notifikasi saat file siap diunduh.');
    }

    public function exportStatus(Request $request)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $exports = \App\Models\PaymentAnalyticsExport::query()->where('user_uuid', auth()->user()->uuid)->latest()->limit(5)->get()
            ->map(fn($e)=>['uuid'=>$e->uuid,'status'=>$e->status,'file_name'=>$e->file_name,'period_label'=>$e->period_label,'error_message'=>$e->error_message,'created_at'=>$e->created_at?->translatedFormat('d M Y H:i'),'completed_at'=>$e->completed_at?->translatedFormat('d M Y H:i'),'download_url'=>$e->status==='ready'?route('analytics.payments.export-download',$e->uuid):null]);
        return response()->json(['data'=>$exports]);
    }

    public function exportDownload(string $export)
    {
        abort_unless(auth()->user()?->can('analytics.payments.export'), 404);
        $row = \App\Models\PaymentAnalyticsExport::query()->where('uuid',$export)->where('user_uuid',auth()->user()->uuid)->firstOrFail();
        abort_unless($row->status==='ready' && $row->file_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($row->file_path), 404);
        return \Illuminate\Support\Facades\Storage::disk('local')->download($row->file_path, $row->file_name ?: basename($row->file_path));
    }

    private function sortParams(Request $request): array
    {
        $sort = in_array($request->query('sort'), ['time', 'amount', 'order'], true) ? (string) $request->query('sort') : 'time';
        $dir = $request->query('dir') === 'asc' ? 'asc' : 'desc';
        return [$sort, $dir];
    }

    private function validateFilters(Request $request): array
    {
        foreach ($request->all() as $key => $value) {
            if (is_string($value) && in_array(strtolower(trim($value)), ['null', 'undefined', ''], true)) {
                $request->merge([$key => null]);
            }
        }
        return $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d'],
            'compare_from' => ['nullable', 'date_format:Y-m-d'], 'compare_to' => ['nullable', 'date_format:Y-m-d'],
            'method' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::METHODS, ['all']))],
            'status' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::STATUSES, ['all']))],
            'verification' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::VERIFICATIONS, ['all']))],
            'aging' => ['nullable', Rule::in(array_merge(PaymentAnalyticsService::AGINGS, ['all']))],
            'q' => ['nullable', 'string', 'max:100'],
            'amount_min' => ['nullable', 'numeric', 'min:0'], 'amount_max' => ['nullable', 'numeric', 'min:0'],
            'per_page' => ['nullable', 'integer', 'in:10,15,25,50,100'], 'page' => ['nullable', 'integer', 'min:1'],
        ]);
    }
}
