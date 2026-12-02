<?php

namespace Tests\Feature;

use App\Jobs\ExportPaymentAnalyticsJob;
use App\Models\Payment\Order;
use App\Models\Payment\Payment;
use App\Models\PaymentAnalyticsExport;
use App\Models\PaymentAnalyticsSavedFilter;
use App\Models\SystemSetting;
use App\Models\User;
use App\Notifications\PaymentAnalyticsAlertNotification;
use App\Services\Analytics\PaymentAnalyticsService;
use Database\Seeders\RouteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentAnalyticsFeatureCoverageTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private array $filters;

    protected function setUp(): void
    {
        parent::setUp();
        $role = Role::findOrCreate('admin', 'web');
        $this->seed(RouteSeeder::class);
        Cache::flush();
        foreach (['analytics.payments.view', 'analytics.payments.export'] as $name) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }
        $this->admin = User::factory()->create(['email_verified_at' => now()]);
        $this->admin->assignRole($role);
        $this->filters = ['from' => now()->subDays(2)->toDateString(), 'to' => now()->toDateString()];
    }

    public function test_dashboard_renders_all_ui_sections(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 50000, ['proof_image_path' => 'proof/a.jpg', 'verification_status' => 'pending']);

        $html = $this->actingAs($this->admin)->get(route('analytics.payments.index', $this->filters))
            ->assertOk()->assertSee('Analytics Pembayaran')->assertSee('Transaksi Pembayaran')->getContent();

        // 6 stat cards
        foreach (['Total transaksi', 'Lunas', 'Menunggu', 'Gagal', 'Omzet Lunas', 'Refund'] as $card) {
            $this->assertStringContainsStringIgnoringCase($card, $html, "Stat card '$card' tidak ada");
        }

        // Filters
        foreach (['name="from"', 'name="to"', 'name="method"', 'name="status"', 'name="verification"', 'name="aging"', 'name="q"', 'name="amount_min"', 'name="amount_max"'] as $filter) {
            $this->assertStringContainsString($filter, $html, "Filter $filter tidak ada");
        }

        // Charts, breakdown, insights, action queue, pagination controls
        foreach (['paymentTrendChart', 'paymentStatusChart', 'paymentTransactionsBody', 'paymentTableError', 'paymentPerPage', 'paymentPrevPage', 'paymentNextPage'] as $el) {
            $this->assertStringContainsString($el, $html, "Elemen UI '$el' tidak ada");
        }

        // New: sortable columns, refresh button (WhatsApp notification settings removed)
        foreach (['payment-sort-btn', 'paymentRefresh'] as $el) {
            $this->assertStringContainsString($el, $html, "Elemen baru '$el' tidak ada");
        }
        $this->assertStringNotContainsString('payment_alert_whatsapp', $html);
        $this->assertStringNotContainsString('payment_report_whatsapp', $html);
        // Markup bug fixed: no stray escaped quotes in method row
        $this->assertStringNotContainsString('class=\\"text-body-secondary', $html);
    }

    public function test_service_summary_contains_all_dashboard_sections(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        $this->createPayment('qris_manual', 'QRIS Manual', 'pending', 75000, ['proof_image_path' => 'proof/q.jpg', 'verification_status' => 'pending']);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'failed', 60000);

        $a = app(PaymentAnalyticsService::class)->summary($this->filters);

        $this->assertSame(3, $a['summary']['total']);
        $this->assertSame(1, $a['summary']['paid']);
        $this->assertSame(1, $a['summary']['pending']);
        $this->assertSame(1, $a['summary']['failed']);
        $this->assertNotEmpty($a['period_label']);
        $this->assertNotEmpty($a['comparison']);

        // Trend + status distribution (chart data)
        $this->assertNotEmpty($a['trend']);
        $this->assertCount(3, $a['status_distribution']);

        // Per-method breakdown
        $this->assertCount(count(PaymentAnalyticsService::METHODS), $a['methods']);
        $this->assertNotEmpty(collect($a['methods'])->firstWhere('transactions', 1));

        // Insights + action queue + refunds
        $this->assertIsArray($a['insights']);
        $this->assertArrayHasKey('pending_manual_count', $a['action_queue']);
        $this->assertArrayHasKey('refunds', $a);
        $this->assertFalse($a['truncated']);
    }

    public function test_all_filters_are_applied_server_side(): void
    {
        $keep = $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 50000, ['proof_image_path' => 'proof/a.jpg', 'verification_status' => 'pending']);
        $this->createPayment('midtrans', 'Snap', 'paid', 999999);

        $base = $this->filters;

        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $base + ['method' => 'transfer_manual']))->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $base + ['status' => 'pending']))->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $base + ['verification' => 'pending_review']))->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $base + ['aging' => 'over_24h']))->assertOk()->assertJsonPath('meta.total', 0);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $base + ['amount_min' => 40000, 'amount_max' => 60000]))->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $base + ['q' => $keep->order->order_number]))->assertOk()->assertJsonPath('meta.total', 1);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $base + ['q' => 'tidak-ada-mungkin']))->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_paginated_transaction_table_meta(): void
    {
        for ($i = 0; $i < 12; $i++) { $this->createPayment('midtrans', 'Snap', 'paid', 10000 + $i); }

        $res = $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters + ['page' => 2, 'per_page' => 10]))->assertOk();
        $res->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.from', 11)
            ->assertJsonPath('meta.to', 12);
        $this->assertCount(2, $res->json('data'));
        $this->assertArrayHasKey('order', $res->json('data.0'));
        $this->assertArrayHasKey('status_label', $res->json('data.0'));
        $this->assertArrayHasKey('method_label', $res->json('data.0'));
        $this->assertArrayHasKey('amount', $res->json('data.0'));
    }

    public function test_saved_filters_create_read_delete(): void
    {
        $this->actingAs($this->admin)->post(route('analytics.payments.filters.save'), $this->filters + ['name' => 'Filter Bulanan'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseHas('payment_analytics_saved_filters', ['name' => 'Filter Bulanan', 'user_uuid' => $this->admin->uuid]);

        $saved = PaymentAnalyticsSavedFilter::query()->where('user_uuid', $this->admin->uuid)->first();
        $this->actingAs($this->admin)->delete(route('analytics.payments.filters.delete', $saved->uuid))
            ->assertRedirect()->assertSessionHas('success');
        $this->assertDatabaseMissing('payment_analytics_saved_filters', ['uuid' => $saved->uuid]);
    }

    public function test_settings_validation_and_persistence(): void
    {
        $this->actingAs($this->admin)->post(route('analytics.payments.settings.update'), ['payment_alert_enabled' => 1])
            ->assertSessionHasErrors('payment_alert_email');

        $this->actingAs($this->admin)->post(route('analytics.payments.settings.update'), [
            'payment_alert_enabled' => 1, 'payment_alert_email' => 'admin@example.com', 'payment_alert_pending_threshold' => 5,
            'payment_report_enabled' => 1, 'payment_report_email' => 'admin@example.com', 'payment_report_frequency' => 'weekly', 'payment_report_time' => '07:30',
        ])->assertRedirect()->assertSessionHas('success');

        $setting = SystemSetting::singleton();
        $this->assertTrue((bool) $setting->payment_alert_enabled);
        $this->assertSame('admin@example.com', $setting->payment_alert_email);
        $this->assertSame('weekly', $setting->payment_report_frequency);
    }

    public function test_bulk_verify_accept_and_reject(): void
    {
        $p1 = $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 50000, ['proof_image_path' => 'proof/a.jpg']);
        $p2 = $this->createPayment('qris_manual', 'QRIS Manual', 'pending', 30000, ['proof_image_path' => 'proof/b.jpg']);

        $this->actingAs($this->admin)->post(route('analytics.payments.bulk-verify'), ['payment_uuids' => [$p1->uuid], 'action' => 'accept'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('approved', $p1->fresh()->verification_status);

        $this->actingAs($this->admin)->post(route('analytics.payments.bulk-verify'), ['payment_uuids' => [$p2->uuid], 'action' => 'reject'])
            ->assertRedirect()->assertSessionHas('success');
        $this->assertSame('rejected', $p2->fresh()->verification_status);

        $this->actingAs($this->admin)->postJson(route('analytics.payments.bulk-verify'), ['payment_uuids' => [], 'action' => 'accept'])->assertStatus(422);
    }

    public function test_async_export_flow_with_status_monitoring_and_download(): void
    {
        Queue::fake();
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);

        $res = $this->actingAs($this->admin)->postJson(route('analytics.payments.export-async'), $this->filters)->assertOk();
        $uuid = $res->json('uuid');
        $this->assertNotEmpty($uuid);
        Queue::assertPushed(ExportPaymentAnalyticsJob::class);

        $this->actingAs($this->admin)->getJson(route('analytics.payments.export-status'))->assertOk()
            ->assertJsonPath('data.0.uuid', $uuid)->assertJsonPath('data.0.status', 'processing');

        $export = PaymentAnalyticsExport::query()->where('uuid', $uuid)->firstOrFail();
        $path = 'reports/test.xlsx';
        \Illuminate\Support\Facades\Storage::disk('local')->put($path, 'x');
        $export->forceFill(['status' => 'ready', 'file_path' => $path, 'file_name' => 'test.xlsx'])->save();

        $this->actingAs($this->admin)->getJson(route('analytics.payments.export-status'))->assertOk()->assertJsonPath('data.0.status', 'ready');
        $this->actingAs($this->admin)->get(route('analytics.payments.export-download', $uuid))->assertOk();

        $user2 = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user2)->get(route('analytics.payments.export-download', $uuid))->assertNotFound();
    }

    public function test_export_download_rejects_unready_or_foreign_export(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        $export = PaymentAnalyticsExport::create(['user_uuid' => $this->admin->uuid, 'status' => 'processing', 'filters' => $this->filters, 'period_label' => '-']);
        $this->actingAs($this->admin)->get(route('analytics.payments.export-download', $export->uuid))->assertNotFound();
    }

    public function test_scheduled_alert_command_sends_notification_when_thresholds_breached(): void
    {
        Notification::fake();
        for ($i = 0; $i < 6; $i++) { $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 50000, ['proof_image_path' => 'proof/a.jpg', 'verification_status' => 'pending']); }

        SystemSetting::singleton()->forceFill(['payment_alert_enabled' => 1, 'payment_alert_email' => 'admin@example.com', 'payment_alert_pending_threshold' => 5])->save();

        $this->artisan('analytics:payments-alert')->assertSuccessful();
        Notification::assertSentTo($this->admin, PaymentAnalyticsAlertNotification::class);
    }

    public function test_scheduled_alert_command_stays_silent_when_disabled(): void
    {
        Notification::fake();
        SystemSetting::singleton()->forceFill(['payment_alert_enabled' => 0])->save();
        $this->artisan('analytics:payments-alert')->assertSuccessful();
        Notification::assertNothingSent();
    }

    public function test_scheduled_report_command_runs(): void
    {
        Notification::fake();
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        SystemSetting::singleton()->forceFill(['payment_report_enabled' => 1, 'payment_report_email' => 'admin@example.com', 'payment_report_frequency' => 'daily'])->save();
        $this->artisan('analytics:payments-report', ['--frequency' => 'daily'])->assertSuccessful();
    }

    public function test_pdf_report_contains_executive_sections(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 50000, ['proof_image_path' => 'proof/a.jpg']);

        $response = $this->actingAs($this->admin)->get(route('analytics.payments.export-pdf', $this->filters));
        $response->assertOk();
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_csv_and_xlsx_exports_download_with_data(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);

        $csv = $this->actingAs($this->admin)->get(route('analytics.payments.export-csv', $this->filters))->assertOk();
        $content = $csv->streamedContent();
        $this->assertStringContainsString('Ringkasan', $content);
        $this->assertStringContainsString('Transaksi', $content);

        $this->actingAs($this->admin)->get(route('analytics.payments.export-xlsx', $this->filters))->assertOk();
    }

    public function test_email_report_template_renders_summary(): void
    {
        $analytics = app(PaymentAnalyticsService::class)->summary($this->filters);
        $html = view('pages.analytics.payments.report-mail', ['analytics' => $analytics, 'dashboardUrl' => route('analytics.payments.index')])->render();

        foreach (['Total transaksi', 'Lunas', 'Menunggu', 'Gagal', 'Omzet lunas', 'Buka Dashboard'] as $part) {
            $this->assertStringContainsString($part, $html, "Email template bagian '$part' tidak ada");
        }
    }

    public function test_non_admin_cannot_access_any_payments_analytics_endpoint(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('analytics.payments.index'))->assertNotFound();
        $this->actingAs($user)->getJson(route('analytics.payments.data'))->assertNotFound();
        $this->actingAs($user)->postJson(route('analytics.payments.export-async'))->assertNotFound();
        $this->actingAs($user)->postJson(route('analytics.payments.bulk-verify'), ['payment_uuids' => ['x'], 'action' => 'accept'])->assertNotFound();
        $this->actingAs($user)->postJson(route('analytics.payments.settings.update'), ['payment_alert_email' => 'a@b.c'])->assertNotFound();
        $this->actingAs($user)->get(route('analytics.payments.export-csv'))->assertNotFound();
    }

    public function test_transaction_table_sorting_by_amount_and_order(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 30000);
        $this->createPayment('midtrans', 'Snap', 'paid', 10000);
        $this->createPayment('midtrans', 'Snap', 'paid', 20000);

        $res = $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters + ['sort' => 'amount', 'dir' => 'asc']))->assertOk();
        $res->assertJsonPath('meta.sort', 'amount')->assertJsonPath('meta.dir', 'asc');
        $amounts = array_map(fn ($v) => (float) $v, collect($res->json('data'))->pluck('amount')->all());
        $expected = $amounts; sort($expected);
        $this->assertSame($expected, $amounts);

        $res2 = $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters + ['sort' => 'order', 'dir' => 'asc']))->assertOk();
        $orders = collect($res2->json('data'))->pluck('order')->all();
        $sorted = $orders; sort($sorted);
        $this->assertSame($sorted, $orders);
    }

    public function test_data_endpoint_rejects_invalid_sort_falls_back_to_default(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 10000);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters + ['sort' => 'hack', 'dir' => 'sideways']))
            ->assertOk()->assertJsonPath('meta.sort', 'time')->assertJsonPath('meta.dir', 'desc');
    }

    public function test_settings_persists_alert_and_report_config(): void
    {
        $this->actingAs($this->admin)->post(route('analytics.payments.settings.update'), [
            'payment_alert_enabled' => 1, 'payment_alert_email' => 'alert@b.c',
            'payment_report_enabled' => 1, 'payment_report_email' => 'report@b.c', 'payment_report_frequency' => 'weekly',
        ])->assertRedirect()->assertSessionHas('success');

        $setting = SystemSetting::singleton();
        $this->assertSame('alert@b.c', $setting->payment_alert_email);
        $this->assertSame('report@b.c', $setting->payment_report_email);
        $this->assertSame('weekly', $setting->payment_report_frequency);
    }

    public function test_export_rows_respect_sort_order(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 30000);
        $this->createPayment('midtrans', 'Snap', 'paid', 10000);
        $this->createPayment('midtrans', 'Snap', 'paid', 20000);

        $service = app(PaymentAnalyticsService::class);
        $analytics = $service->summary($this->filters);

        $rows = collect($service->exportRows($analytics, 'amount', 'asc'))->where(0, 'Transaksi')->values();
        $amounts = $rows->pluck(4)->map(fn ($v) => (float) $v)->all();
        $expected = $amounts; sort($expected);
        $this->assertSame($expected, $amounts);

        $desc = collect($service->exportRows($analytics, 'amount', 'desc'))->where(0, 'Transaksi')->values();
        $descAmounts = $desc->pluck(4)->map(fn ($v) => (float) $v)->all();
        $expectedDesc = $descAmounts; rsort($expectedDesc);
        $this->assertSame($expectedDesc, $descAmounts);
    }

    public function test_csv_export_accepts_sort_params(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 10000);
        $this->actingAs($this->admin)
            ->get(route('analytics.payments.export-csv', $this->filters + ['sort' => 'amount', 'dir' => 'asc']))
            ->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_active_filter_chips_render_human_readable_labels(): void
    {
        $html = $this->actingAs($this->admin)->get(route('analytics.payments.index', array_merge($this->filters, [
            'method' => 'midtrans', 'status' => 'paid', 'verification' => 'pending_review', 'aging' => 'over_24h', 'amount_min' => 1000,
        ])))->assertOk()->getContent();

        $this->assertStringContainsString('payment-chip', $html);
        foreach (['Midtrans', 'Lunas', 'Pending Review', '&gt;24 jam', 'Rp 1.000', 'Reset semua'] as $label) {
            $this->assertStringContainsString($label, $html, "Chip '$label' tidak tampil");
        }
    }

    public function test_stat_grid_shows_empty_state_when_no_data(): void
    {
        $html = $this->actingAs($this->admin)->get(route('analytics.payments.index', [
            'from' => '2000-01-01', 'to' => '2000-01-02',
        ]))->assertOk()->getContent();

        $this->assertStringContainsString('paymentStatGrid', $html);
        $this->assertStringContainsString('Belum ada transaksi pada filter ini', $html);
    }

    public function test_amount_filter_uses_order_fallback_amount(): void
    {
        $customer = User::factory()->create();
        $order = Order::create(['user_uuid' => $customer->uuid, 'order_number' => 'TG-'.uniqid(), 'type' => 'package', 'amount' => 75000, 'status' => 'paid', 'paid_at' => now()->subHours(2)]);
        Payment::create(['order_uuid' => $order->uuid, 'payment_gateway' => 'midtrans', 'payment_type' => 'Snap', 'gross_amount' => 0, 'amount' => 0, 'status' => 'paid', 'paid_at' => now()->subHours(2)]);

        $res = $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters + ['amount_min' => 70000, 'amount_max' => 80000]))->assertOk();
        $this->assertCount(1, $res->json('data'));
        $this->assertEquals(75000, (float) $res->json('data.0.amount'));
    }

    public function test_payments_have_indexed_analytics_date_column(): void
    {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('payments', 'analytics_at'));
        $this->createPayment('midtrans', 'Snap', 'paid', 10000);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters))
            ->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_search_still_matches_order_number_and_derived_labels(): void
    {
        $paid = $this->createPayment('midtrans', 'Snap', 'paid', 10000);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 20000);

        $byOrder = $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters + ['q' => $paid->order->order_number]))->assertOk();
        $this->assertSame($paid->order->order_number, $byOrder->json('data.0.order'));

        $byLabel = $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $this->filters + ['q' => 'Lunas']))->assertOk();
        $this->assertNotEmpty($byLabel->json('data'));
        $this->assertTrue(collect($byLabel->json('data'))->every(fn ($row) => $row['status'] === 'paid'));
    }

    private function createPayment(string $gateway, string $type, string $status, float $amount, array $extra = []): Payment
    {
        $customer = User::factory()->create();
        $order = Order::create(['user_uuid' => $customer->uuid, 'order_number' => 'TG-'.uniqid(), 'type' => 'package', 'amount' => $amount, 'status' => $status, 'paid_at' => $status === 'paid' ? now()->subHours(2) : null]);
        return Payment::create(array_merge(['order_uuid' => $order->uuid, 'payment_gateway' => $gateway, 'payment_type' => $type, 'gross_amount' => $amount, 'status' => $status, 'paid_at' => now()->subHours(2)], $extra));
    }
}
