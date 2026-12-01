<?php

namespace App\Services\Analytics;

use App\Models\Payment\OrderCancellationRequest;
use App\Models\Payment\Payment;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentAnalyticsService
{
    public const METHODS = ['midtrans', 'qris_manual', 'transfer_manual', 'lainnya'];
    public const STATUSES = ['paid', 'pending', 'failed'];
    public const VERIFICATIONS = ['pending_review', 'accepted', 'rejected', 'none'];
    public const AGINGS = ['over_24h', 'over_48h'];
    public const MAX_ROWS = 10000;

    public function normalizeFilters(array $filters): array
    {
        $from = $this->parseDate($filters['from'] ?? null) ?? now()->subDays(29)->startOfDay();
        $to = $this->parseDate($filters['to'] ?? null) ?? now()->endOfDay();
        if ($from->gt($to)) { [$from, $to] = [$to, $from]; }
        $method = (string) ($filters['method'] ?? 'all');
        $status = (string) ($filters['status'] ?? 'all');
        $verification = (string) ($filters['verification'] ?? 'all');
        $aging = (string) ($filters['aging'] ?? 'all');
        $q = trim((string) ($filters['q'] ?? ''));
        $amountMin = $this->parseAmount($filters['amount_min'] ?? null);
        $amountMax = $this->parseAmount($filters['amount_max'] ?? null);
        if ($amountMin !== null && $amountMax !== null && $amountMin > $amountMax) { [$amountMin, $amountMax] = [$amountMax, $amountMin]; }
        $compareFrom = $this->parseDate($filters['compare_from'] ?? null);
        $compareTo = $this->parseDate($filters['compare_to'] ?? null);
        if ($compareFrom && $compareTo && $compareFrom->gt($compareTo)) { [$compareFrom, $compareTo] = [$compareTo, $compareFrom]; }
        return [
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'from_label' => $from->translatedFormat('d M Y'), 'to_label' => $to->translatedFormat('d M Y'),
            'method' => in_array($method, self::METHODS, true) ? $method : 'all',
            'status' => in_array($status, self::STATUSES, true) ? $status : 'all',
            'verification' => in_array($verification, self::VERIFICATIONS, true) ? $verification : 'all',
            'aging' => in_array($aging, self::AGINGS, true) ? $aging : 'all',
            'q' => mb_substr($q, 0, 100), 'amount_min' => $amountMin, 'amount_max' => $amountMax,
            'compare_from' => $compareFrom?->toDateString(), 'compare_to' => $compareTo?->toDateString(),
        ];
    }

    public function summary(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $setting = SystemSetting::query()->first();
        $labels = $this->methodLabels($setting);
        $rows = $this->queryRows($filters, $labels);
        $summary = $this->buildSummary($rows, $filters);
        $previousFilters = $this->previousPeriodFilters($filters);
        $previousRows = $this->queryRows($previousFilters, $labels);
        $previousSummary = $this->buildSummary($previousRows, $previousFilters);
        $methods = $this->methodStats($rows, $labels, $setting);
        $refunds = $this->refundRows($filters);
        return [
            'filters' => $filters, 'previous_filters' => $previousFilters,
            'period_label' => $filters['from_label'].' — '.$filters['to_label'],
            'previous_period_label' => $previousFilters['from_label'].' — '.$previousFilters['to_label'],
            'summary' => $summary, 'previous_summary' => $previousSummary,
            'comparison' => $this->comparison($summary, $previousSummary),
            'methods' => $methods, 'trend' => $this->dailyTrend($rows),
            'status_distribution' => $this->statusDistribution($summary),
            'recent' => $rows->take(10)->all(), 'rows' => $rows,
            'action_queue' => $this->actionQueue($rows),
            'refunds' => $refunds,
            'insights' => $this->insights($summary, $methods),
            'alerts' => $this->alerts($summary, $setting),
            'truncated' => $rows->count() >= self::MAX_ROWS,
        ];
    }

    public function paginate(array $filters, int $perPage = 15, int $page = 1): array
    {
        $filters = $this->normalizeFilters($filters);
        $setting = SystemSetting::query()->first();
        $labels = $this->methodLabels($setting);
        $rows = $this->queryRows($filters, $labels);
        $perPage = in_array($perPage, [10, 15, 25, 50, 100], true) ? $perPage : 15;
        $page = max(1, $page);
        $total = $rows->count();
        $items = $rows->forPage($page, $perPage)->values()->all();
        return ['data' => $items, 'meta' => ['current_page' => $page, 'per_page' => $perPage, 'total' => $total, 'last_page' => max(1, (int) ceil($total / $perPage)), 'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0, 'to' => min($page * $perPage, $total)]];
    }

    public function exportRows(array $analytics): array
    {
        $rows = [];
        $summaryLabels = ['total' => 'Total Transaksi', 'paid' => 'Lunas', 'pending' => 'Menunggu', 'failed' => 'Gagal', 'amount' => 'Omzet Lunas', 'refund_amount' => 'Refund', 'net_amount' => 'Omzet Netto', 'average' => 'Rata-rata Lunas', 'success_rate' => 'Tingkat Berhasil (%)'];
        foreach ($summaryLabels as $key => $label) { $rows[] = ['Ringkasan', $label, $analytics['summary'][$key] ?? '', $analytics['previous_summary'][$key] ?? '', $analytics['comparison'][$key]['label'] ?? '', '']; }
        foreach ($analytics['insights'] as $insight) { $rows[] = ['Insight', $insight['title'], $insight['value'], '', '', $insight['description']]; }
        foreach ($analytics['methods'] as $method) { $rows[] = ['Metode Pembayaran', $method['label'], $method['transactions'], $method['paid'], $method['amount'], 'Berhasil '.$method['success_rate'].'% · Pending '.$method['pending'].' · Gagal '.$method['failed']]; }
        foreach ($analytics['trend'] as $day) { $rows[] = ['Tren Harian', $day['date'], $day['transactions'], $day['paid'], $day['amount'], '']; }
        foreach ($analytics['rows'] as $payment) { $rows[] = ['Transaksi', $payment['time'], $payment['order'], $payment['method_label'], $payment['amount'], $payment['status_label'].($payment['verification_label'] ? ' · '.$payment['verification_label'] : '')]; }
        return $rows;
    }

    public function exportHeadings(): array { return ['Bagian', 'Label / Waktu', 'Pesanan / Nilai', 'Metode / Lunas', 'Nominal', 'Keterangan']; }

    private function buildSummary($rows, array $filters): array
    {
        $paidRows = $rows->where('status', 'paid'); $total = $rows->count(); $paidCount = $paidRows->count(); $paidAmount = (float) $paidRows->sum('amount');
        $refundAmount = $this->refundAmount($filters);
        return ['total' => $total, 'paid' => $paidCount, 'pending' => $rows->where('status', 'pending')->count(), 'failed' => $rows->where('status', 'failed')->count(), 'amount' => round($paidAmount, 2), 'refund_amount' => round($refundAmount, 2), 'net_amount' => round(max($paidAmount - $refundAmount, 0), 2), 'average' => $paidCount > 0 ? round($paidAmount / $paidCount, 2) : 0, 'success_rate' => $total > 0 ? round($paidCount / $total * 100, 1) : 0];
    }

    private function refundAmount(array $filters): float
    {
        try {
            return (float) OrderCancellationRequest::query()
                ->where('status', 'approved')
                ->whereIn('refund_status', ['transferred','refunded','completed'])
                ->whereBetween(DB::raw('COALESCE(refund_recorded_at, reviewed_at, updated_at)'), [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
                ->sum('refund_amount');
        } catch (\Throwable) { return 0.0; }
    }

    private function queryRows(array $filters, array $labels)
    {
        $payments = Payment::query()->select(['uuid','order_uuid','payment_gateway','payment_type','status','verification_status','amount','gross_amount','paid_at','created_at','proof_image_path','verified_by','verified_at'])
            ->with('order:uuid,order_number,status,total_amount,amount')
            ->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
            ->orderByDesc(DB::raw('COALESCE(paid_at, created_at)'))->limit(self::MAX_ROWS)->get();
        $auditMap = $this->auditMap($payments->pluck('uuid')->all());
        return $payments->map(fn (Payment $payment): array => $this->paymentRow($payment, $labels, $auditMap[$payment->uuid] ?? []))->filter(fn (array $row): bool => $this->matchesFilters($row, $filters))->values();
    }

    private function matchesFilters(array $row, array $filters): bool
    {
        if ($filters['method'] !== 'all' && $row['method'] !== $filters['method']) return false;
        if ($filters['status'] !== 'all' && $row['status'] !== $filters['status']) return false;
        if ($filters['verification'] !== 'all' && $row['verification'] !== $filters['verification']) return false;
        if (($filters['aging'] ?? 'all') === 'over_24h' && !($row['status'] === 'pending' && ($row['age_hours'] ?? 0) >= 24)) return false;
        if (($filters['aging'] ?? 'all') === 'over_48h' && !($row['status'] === 'pending' && ($row['age_hours'] ?? 0) >= 48)) return false;
        if ($filters['amount_min'] !== null && $row['amount'] < $filters['amount_min']) return false;
        if ($filters['amount_max'] !== null && $row['amount'] > $filters['amount_max']) return false;
        if ($filters['q'] !== '') {
            $needle = mb_strtolower($filters['q']);
            $haystack = mb_strtolower(implode(' ', [$row['order'], $row['uuid'], $row['method_label'], $row['status_label'], $row['verification_label'], $row['aging_bucket'] ?? '']));
            if (! str_contains($haystack, $needle)) return false;
        }
        return true;
    }

    private function previousPeriodFilters(array $filters): array
    {
        if (!empty($filters['compare_from']) && !empty($filters['compare_to'])) {
            return $this->normalizeFilters(array_merge($filters, ['from' => $filters['compare_from'], 'to' => $filters['compare_to'], 'compare_from' => null, 'compare_to' => null]));
        }
        $from = Carbon::parse($filters['from'])->startOfDay(); $to = Carbon::parse($filters['to'])->endOfDay();
        $days = $from->diffInDays($to) + 1; $prevTo = $from->copy()->subDay()->endOfDay(); $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();
        return $this->normalizeFilters(array_merge($filters, ['from' => $prevFrom->toDateString(), 'to' => $prevTo->toDateString(), 'compare_from' => null, 'compare_to' => null]));
    }

    private function comparison(array $current, array $previous): array
    {
        $result = [];
        foreach ($current as $key => $value) {
            $prev = (float) ($previous[$key] ?? 0); $curr = (float) $value; $delta = $curr - $prev;
            $percent = $prev != 0.0 ? round(($delta / abs($prev)) * 100, 1) : ($curr != 0.0 ? 100.0 : 0.0);
            $isCurrency = in_array($key, ['amount', 'average', 'refund_amount', 'net_amount'], true); $isRate = $key === 'success_rate';
            $formattedDelta = $isCurrency ? 'Rp '.number_format(abs($delta), 0, ',', '.') : ($isRate ? number_format(abs($delta), 1, ',', '.').'%' : number_format(abs($delta), 0, ',', '.'));
            $inverse = in_array($key, ['pending', 'failed', 'refund_amount'], true);
            $sentiment = $delta === 0.0 ? 'flat' : (($delta > 0 xor $inverse) ? 'up' : 'down');
            $result[$key] = ['delta' => $delta, 'percent' => $percent, 'direction' => $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat'), 'sentiment' => $sentiment, 'label' => ($delta > 0 ? '+' : ($delta < 0 ? '-' : '')).$formattedDelta];
        }
        return $result;
    }

    private function statusDistribution(array $summary): array
    {
        $total = max((int) $summary['total'], 1);
        return [
            ['key' => 'paid', 'label' => 'Lunas', 'count' => $summary['paid'], 'color' => '#2f9e68', 'percent' => round($summary['paid'] / $total * 100, 1)],
            ['key' => 'pending', 'label' => 'Menunggu', 'count' => $summary['pending'], 'color' => '#f59f00', 'percent' => round($summary['pending'] / $total * 100, 1)],
            ['key' => 'failed', 'label' => 'Gagal', 'count' => $summary['failed'], 'color' => '#ef4444', 'percent' => round($summary['failed'] / $total * 100, 1)],
        ];
    }

    private function actionQueue($rows): array
    {
        $pending = $rows->filter(fn (array $row) => $row['status'] === 'pending' && in_array($row['method'], ['qris_manual', 'transfer_manual'], true))
            ->sortByDesc('age_hours')->values();
        return ['pending_manual' => $pending->take(10)->all(), 'pending_manual_count' => $pending->count(), 'overdue_24' => $pending->where('age_hours', '>=', 24)->count(), 'overdue_48' => $pending->where('age_hours', '>=', 48)->count()];
    }

    private function refundRows(array $filters): array
    {
        try {
            return OrderCancellationRequest::query()->with('order:uuid,order_number')
                ->whereIn('refund_status', ['pending','transferred','refunded','completed','not_applicable'])
                ->where('refund_amount', '>', 0)
                ->whereBetween(DB::raw('COALESCE(refund_recorded_at, reviewed_at, updated_at)'), [$filters['from'].' 00:00:00', $filters['to'].' 23:59:59'])
                ->latest('updated_at')->limit(20)->get()->map(fn($r)=>[
                    'order' => $r->order?->order_number ?: '-',
                    'order_url' => $r->order_uuid ? route('orders.show', $r->order_uuid) : null,
                    'amount' => (float) $r->refund_amount,
                    'status' => $r->refund_status,
                    'reference' => $r->refund_reference,
                    'date' => optional($r->refund_recorded_at ?: $r->reviewed_at ?: $r->updated_at)->translatedFormat('d M Y H:i'),
                ])->all();
        } catch (\Throwable) { return []; }
    }

    private function insights(array $summary, array $methods): array
    {
        $insights = [];
        $topMethod = collect($methods)->sortByDesc('amount')->first();
        if ($topMethod && $topMethod['amount'] > 0) { $share = $summary['amount'] > 0 ? round($topMethod['amount'] / $summary['amount'] * 100, 1) : 0; $insights[] = ['icon' => 'bi-trophy', 'tone' => 'success', 'title' => 'Metode Terbaik', 'value' => $topMethod['label'], 'description' => 'Menyumbang Rp '.number_format($topMethod['amount'], 0, ',', '.')." ({$share}% omzet lunas)."]; }
        $pendingMethod = collect($methods)->sortByDesc('pending')->first();
        if ($pendingMethod && $pendingMethod['pending'] > 0) { $insights[] = ['icon' => 'bi-hourglass-split', 'tone' => 'warning', 'title' => 'Pending Tertinggi', 'value' => $pendingMethod['label'], 'description' => number_format($pendingMethod['pending']).' transaksi menunggu verifikasi/penyelesaian.']; }
        $failedMethod = collect($methods)->sortByDesc('failed')->first();
        if ($failedMethod && $failedMethod['failed'] > 0) { $insights[] = ['icon' => 'bi-exclamation-triangle', 'tone' => 'danger', 'title' => 'Gagal Tertinggi', 'value' => $failedMethod['label'], 'description' => number_format($failedMethod['failed']).' transaksi gagal/kedaluwarsa pada periode ini.']; }
        if (($summary['refund_amount'] ?? 0) > 0) { $insights[] = ['icon' => 'bi-arrow-return-left', 'tone' => 'info', 'title' => 'Refund Tercatat', 'value' => 'Rp '.number_format($summary['refund_amount'], 0, ',', '.'), 'description' => 'Omzet netto setelah refund: Rp '.number_format($summary['net_amount'], 0, ',', '.').'.']; }
        return array_slice($insights, 0, 4);
    }

    private function alerts(array $summary, ?SystemSetting $setting): array
    {
        if (! $setting?->payment_alert_enabled) return [];
        $issues = [];
        if ($summary['pending'] >= (int) ($setting->payment_alert_pending_threshold ?: 5)) $issues[] = 'Pending tinggi: '.number_format($summary['pending']).' transaksi.';
        if ($summary['failed'] >= (int) ($setting->payment_alert_failed_threshold ?: 3)) $issues[] = 'Gagal tinggi: '.number_format($summary['failed']).' transaksi.';
        if ($summary['success_rate'] < (float) ($setting->payment_alert_success_rate_min ?: 70)) $issues[] = 'Success rate rendah: '.$summary['success_rate'].'%.';
        return $issues;
    }

    private function paymentRow(Payment $payment, array $labels, array $audit = []): array
    {
        $date = Carbon::parse($payment->paid_at ?? $payment->created_at);
        $method = $this->classifyMethod($payment); $status = $this->classifyStatus($payment); $verification = $this->classifyVerification($payment);
        $ageHours = $status === 'pending' ? round(now()->diffInMinutes($date) / 60, 1) : 0;
        $agingBucket = $status !== 'pending' ? '-' : ($ageHours >= 48 ? 'Kritis >48 jam' : ($ageHours >= 24 ? 'Terlambat >24 jam' : ($ageHours >= 2 ? '2-24 jam' : '<2 jam')));
        return [
            'uuid' => $payment->uuid, 'order_uuid' => $payment->order_uuid, 'date' => $date->toDateString(), 'time' => $date->translatedFormat('d M Y H:i'),
            'method' => $method, 'method_label' => $labels[$method], 'status' => $status, 'status_label' => $this->statusLabel($status),
            'amount' => $this->paymentAmount($payment), 'order' => $payment->order?->order_number ?: '-',
            'order_url' => $payment->order_uuid ? route('orders.show', $payment->order_uuid) : null,
            'proof_url' => ($payment->order_uuid && $payment->proof_image_path) ? route('orders.payments.proof', [$payment->order_uuid, $payment->uuid]) : null,
            'verification' => $verification, 'verification_label' => $this->verificationLabel($verification), 'has_proof' => (bool) $payment->proof_image_path,
            'age_hours' => $ageHours, 'aging_bucket' => $agingBucket,
            'verified_by' => $payment->verified_by, 'verified_at' => $payment->verified_at?->translatedFormat('d M Y H:i'),
            'audit_by' => $audit['by'] ?? null, 'audit_at' => $audit['at'] ?? null, 'audit_event' => $audit['event'] ?? null,
        ];
    }

    private function classifyVerification(Payment $payment): string
    {
        if (! $payment->proof_image_path && ! in_array($payment->payment_gateway, ['manual_transfer', 'qris'], true)) {
            $vs = strtolower((string) ($payment->verification_status ?: ''));
            if (! in_array($vs, ['pending', 'approved', 'verified', 'rejected', 'failed'], true)) return 'none';
        }
        return match ($payment->proof_verification_status) { 'accepted' => 'accepted', 'rejected' => 'rejected', default => $payment->proof_image_path ? 'pending_review' : 'none' };
    }

    private function verificationLabel(string $status): string
    { return match ($status) { 'accepted' => 'Diterima', 'rejected' => 'Ditolak', 'pending_review' => 'Pending Review', default => 'Tanpa Verifikasi' }; }

    private function classifyMethod(Payment $payment): string
    { $gateway = strtolower((string) $payment->payment_gateway); $type = strtolower((string) $payment->payment_type); if (str_contains($gateway,'qris')||str_contains($type,'qris')) return 'qris_manual'; if ($gateway==='manual_transfer'||str_contains($type,'transfer')) return 'transfer_manual'; if ($gateway==='midtrans'||str_contains($gateway,'midtrans')) return 'midtrans'; return 'lainnya'; }

    private function classifyStatus(Payment $payment): string
    { $status = strtolower((string) $payment->status); if (in_array($status,['paid','settlement','success','approved','verified'],true)) return 'paid'; if (in_array($status,['failed','expired','cancel','cancelled','deny','challenge'],true)) return 'failed'; return 'pending'; }

    private function statusLabel(string $status): string { return match ($status) { 'paid' => 'Lunas', 'failed' => 'Gagal', default => 'Menunggu' }; }

    private function paymentAmount(Payment $payment): float
    { $gross = (float) ($payment->gross_amount ?? 0); $amount = (float) ($payment->amount ?? 0); $orderAmount = (float) ($payment->order?->total_amount ?: $payment->order?->amount ?: 0); return $gross ?: $amount ?: $orderAmount; }

    private function methodLabels(?SystemSetting $setting): array
    { return ['midtrans'=>'Midtrans','qris_manual'=>filled($setting?->qris_merchant_name)?'QRIS Manual — '.$setting->qris_merchant_name:'QRIS Manual','transfer_manual'=>filled($setting?->transfer_bank_name)?'Transfer Manual — '.$setting->transfer_bank_name:'Transfer Manual','lainnya'=>'Lainnya']; }

    private function methodStats($rows, array $labels, ?SystemSetting $setting): array
    {
        $maxAmount = max((float) $rows->where('status','paid')->sum('amount'), 1);
        return collect(self::METHODS)->map(function (string $method) use ($rows,$labels,$setting,$maxAmount): array {
            $methodRows = $rows->where('method',$method); $paidRows=$methodRows->where('status','paid'); $total=$methodRows->count(); $paid=$paidRows->count(); $pending=$methodRows->where('status','pending')->count(); $failed=$methodRows->where('status','failed')->count(); $amount=(float)$paidRows->sum('amount');
            return ['key'=>$method,'label'=>$labels[$method],'active'=>$this->methodEnabled($setting,$method),'transactions'=>$total,'paid'=>$paid,'pending'=>$pending,'failed'=>$failed,'amount'=>round($amount,2),'amount_share'=>round($amount/$maxAmount*100,1),'success_rate'=>$total>0?round($paid/$total*100,1):0,'pending_rate'=>$total>0?round($pending/$total*100,1):0,'failed_rate'=>$total>0?round($failed/$total*100,1):0];
        })->sortByDesc('amount')->values()->all();
    }

    private function methodEnabled(?SystemSetting $setting, string $method): bool
    { return match ($method) { 'midtrans'=>(bool)$setting?->midtrans_enabled, 'qris_manual'=>(bool)$setting?->qris_enabled, 'transfer_manual'=>(bool)$setting?->transfer_enabled, default=>false }; }

    private function dailyTrend($rows): array
    { return $rows->groupBy('date')->map(function ($items, string $date): array { $paidRows=$items->where('status','paid'); return ['date'=>$date,'label'=>Carbon::parse($date)->translatedFormat('d M'),'transactions'=>$items->count(),'paid'=>$paidRows->count(),'amount'=>round((float)$paidRows->sum('amount'),2)]; })->sortKeys()->values()->all(); }

    private function auditMap(array $paymentUuids): array
    {
        if (empty($paymentUuids)) return [];
        try {
            $logs = \App\Models\AuditLog::query()->where('auditable_type', \App\Models\Payment\Payment::class)
                ->whereIn('auditable_id', $paymentUuids)->latest('created_at')->get(['auditable_id','user_name','event','created_at']);
            $map = [];
            foreach ($logs as $log) {
                if (isset($map[$log->auditable_id])) continue;
                $event = match($log->event){'approved'=>'Diterima','rejected'=>'Ditolak','updated'=>'Diperbarui',default=>(string)$log->event};
                $map[$log->auditable_id] = ['by' => $log->user_name ?: 'Sistem', 'at' => optional($log->created_at)->translatedFormat('d M Y H:i'), 'event' => $event];
            }
            return $map;
        } catch (\Throwable) { return []; }
    }

    private function parseDate(mixed $value): ?Carbon { if (blank($value)) return null; try { return Carbon::parse((string) $value)->startOfDay(); } catch (\Throwable) { return null; } }
    private function parseAmount(mixed $value): ?float { if (blank($value)) return null; $num=preg_replace('/[^0-9.]/','',(string)$value); return $num===''?null:round((float)$num,2); }
}
