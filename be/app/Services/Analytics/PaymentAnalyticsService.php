<?php

namespace App\Services\Analytics;

use App\Models\Payment\Payment;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentAnalyticsService
{
    public const METHODS = ['midtrans', 'qris_manual', 'transfer_manual', 'lainnya'];

    public const STATUSES = ['paid', 'pending', 'failed'];

    public const MAX_ROWS = 10000;

    public function normalizeFilters(array $filters): array
    {
        $from = $this->parseDate($filters['from'] ?? null) ?? now()->subDays(29)->startOfDay();
        $to = $this->parseDate($filters['to'] ?? null) ?? now()->endOfDay();

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        $method = (string) ($filters['method'] ?? 'all');
        $status = (string) ($filters['status'] ?? 'all');

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'from_label' => $from->translatedFormat('d M Y'),
            'to_label' => $to->translatedFormat('d M Y'),
            'method' => in_array($method, self::METHODS, true) ? $method : 'all',
            'status' => in_array($status, self::STATUSES, true) ? $status : 'all',
        ];
    }

    public function summary(array $filters): array
    {
        $filters = $this->normalizeFilters($filters);
        $setting = SystemSetting::query()->first();
        $labels = $this->methodLabels($setting);

        $payments = Payment::query()
            ->select([
                'uuid',
                'order_uuid',
                'payment_gateway',
                'payment_type',
                'status',
                'verification_status',
                'amount',
                'gross_amount',
                'paid_at',
                'created_at',
            ])
            ->with('order:uuid,order_number,status,total_amount,amount')
            ->whereBetween(DB::raw('COALESCE(paid_at, created_at)'), [
                $filters['from'].' 00:00:00',
                $filters['to'].' 23:59:59',
            ])
            ->orderByDesc(DB::raw('COALESCE(paid_at, created_at)'))
            ->limit(self::MAX_ROWS)
            ->get();

        $rows = $payments
            ->map(fn (Payment $payment): array => $this->paymentRow($payment, $labels))
            ->filter(function (array $row) use ($filters): bool {
                if ($filters['method'] !== 'all' && $row['method'] !== $filters['method']) {
                    return false;
                }

                return $filters['status'] === 'all' || $row['status'] === $filters['status'];
            })
            ->values();

        $paidRows = $rows->where('status', 'paid');
        $total = $rows->count();
        $paidCount = $paidRows->count();
        $paidAmount = (float) $paidRows->sum('amount');

        return [
            'filters' => $filters,
            'period_label' => $filters['from_label'].' — '.$filters['to_label'],
            'summary' => [
                'total' => $total,
                'paid' => $paidCount,
                'pending' => $rows->where('status', 'pending')->count(),
                'failed' => $rows->where('status', 'failed')->count(),
                'amount' => round($paidAmount, 2),
                'average' => $paidCount > 0 ? round($paidAmount / $paidCount, 2) : 0,
                'success_rate' => $total > 0 ? round($paidCount / $total * 100, 1) : 0,
                'truncated' => $payments->count() >= self::MAX_ROWS,
            ],
            'methods' => $this->methodStats($rows, $labels, $setting),
            'trend' => $this->dailyTrend($rows),
            'recent' => $rows->take(10)->all(),
            'rows' => $rows,
        ];
    }

    public function exportRows(array $analytics): array
    {
        $rows = [];

        foreach ($analytics['summary'] as $label => $value) {
            $rows[] = ['Ringkasan', $label, is_bool($value) ? ($value ? 'Ya' : 'Tidak') : $value, '', '', ''];
        }

        foreach ($analytics['methods'] as $method) {
            $rows[] = [
                'Metode Pembayaran',
                $method['label'],
                $method['transactions'],
                $method['paid'],
                $method['amount'],
                'Tingkat berhasil '.$method['success_rate'].'%',
            ];
        }

        foreach ($analytics['trend'] as $day) {
            $rows[] = ['Tren Harian', $day['date'], $day['transactions'], $day['paid'], $day['amount'], ''];
        }

        foreach ($analytics['rows'] as $payment) {
            $rows[] = [
                'Transaksi',
                $payment['date'],
                $payment['method_label'],
                $payment['status_label'],
                $payment['amount'],
                $payment['order'],
            ];
        }

        return $rows;
    }

    private function paymentRow(Payment $payment, array $labels): array
    {
        $date = Carbon::parse($payment->paid_at ?? $payment->created_at);
        $method = $this->classifyMethod($payment);

        return [
            'date' => $date->toDateString(),
            'time' => $date->translatedFormat('d M Y H:i'),
            'method' => $method,
            'method_label' => $labels[$method],
            'status' => $this->classifyStatus($payment),
            'status_label' => $this->statusLabel($this->classifyStatus($payment)),
            'amount' => $this->paymentAmount($payment),
            'order' => $payment->order?->order_number ?: '-',
            'verification' => $payment->proof_verification_status,
        ];
    }

    private function classifyMethod(Payment $payment): string
    {
        $gateway = strtolower((string) $payment->payment_gateway);
        $type = strtolower((string) $payment->payment_type);

        if (str_contains($gateway, 'qris') || str_contains($type, 'qris')) {
            return 'qris_manual';
        }

        if ($gateway === 'manual_transfer' || str_contains($type, 'transfer')) {
            return 'transfer_manual';
        }

        if ($gateway === 'midtrans' || str_contains($gateway, 'midtrans')) {
            return 'midtrans';
        }

        return 'lainnya';
    }

    private function classifyStatus(Payment $payment): string
    {
        $status = strtolower((string) $payment->status);

        if (in_array($status, ['paid', 'settlement', 'success', 'approved', 'verified'], true)) {
            return 'paid';
        }

        if (in_array($status, ['failed', 'expired', 'cancel', 'cancelled', 'deny', 'challenge'], true)) {
            return 'failed';
        }

        return 'pending';
    }

    private function statusLabel(string $status): string
    {
        return match ($status) {
            'paid' => 'Lunas',
            'failed' => 'Gagal',
            default => 'Menunggu',
        };
    }

    private function paymentAmount(Payment $payment): float
    {
        $gross = (float) ($payment->gross_amount ?? 0);
        $amount = (float) ($payment->amount ?? 0);
        $orderAmount = (float) ($payment->order?->total_amount ?: $payment->order?->amount ?: 0);

        return $gross ?: $amount ?: $orderAmount;
    }

    private function methodLabels(?SystemSetting $setting): array
    {
        return [
            'midtrans' => 'Midtrans',
            'qris_manual' => filled($setting?->qris_merchant_name)
                ? 'QRIS Manual — '.$setting->qris_merchant_name
                : 'QRIS Manual',
            'transfer_manual' => filled($setting?->transfer_bank_name)
                ? 'Transfer Manual — '.$setting->transfer_bank_name
                : 'Transfer Manual',
            'lainnya' => 'Lainnya',
        ];
    }

    private function methodStats($rows, array $labels, ?SystemSetting $setting): array
    {
        return collect(self::METHODS)->map(function (string $method) use ($rows, $labels, $setting): array {
            $methodRows = $rows->where('method', $method);
            $paidRows = $methodRows->where('status', 'paid');
            $total = $methodRows->count();
            $paid = $paidRows->count();
            $amount = (float) $paidRows->sum('amount');

            return [
                'key' => $method,
                'label' => $labels[$method],
                'active' => $this->methodEnabled($setting, $method),
                'transactions' => $total,
                'paid' => $paid,
                'pending' => $methodRows->where('status', 'pending')->count(),
                'failed' => $methodRows->where('status', 'failed')->count(),
                'amount' => round($amount, 2),
                'success_rate' => $total > 0 ? round($paid / $total * 100, 1) : 0,
            ];
        })->sortByDesc('amount')->values()->all();
    }

    private function methodEnabled(?SystemSetting $setting, string $method): bool
    {
        return match ($method) {
            'midtrans' => (bool) $setting?->midtrans_enabled,
            'qris_manual' => (bool) $setting?->qris_enabled,
            'transfer_manual' => (bool) $setting?->transfer_enabled,
            default => false,
        };
    }

    private function dailyTrend($rows): array
    {
        return $rows->groupBy('date')->map(function ($items, string $date): array {
            $paidRows = $items->where('status', 'paid');

            return [
                'date' => $date,
                'label' => Carbon::parse($date)->translatedFormat('d M'),
                'transactions' => $items->count(),
                'paid' => $paidRows->count(),
                'amount' => round((float) $paidRows->sum('amount'), 2),
            ];
        })->sortKeys()->values()->all();
    }

    private function parseDate(mixed $value): ?Carbon
    {
        if (blank($value)) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->startOfDay();
        } catch (\Throwable) {
            return null;
        }
    }
}
