<?php

namespace Tests\Feature;

use App\Models\Payment\Order;
use App\Models\Payment\Payment;
use App\Models\User;
use App\Services\Analytics\PaymentAnalyticsService;
use Database\Seeders\RouteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route as RouteFacade;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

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
    }

    public function test_module_routes_menu_and_permissions_are_registered(): void
    {
        $this->assertTrue(RouteFacade::has('analytics.payments.index'));
        $this->assertTrue(RouteFacade::has('analytics.payments.export-csv'));
        $this->assertTrue(RouteFacade::has('analytics.payments.export-pdf'));

        $this->assertDatabaseHas('menu_groups', ['name' => 'Pengaturan Sistem']);
        $this->assertDatabaseHas('menu_items', [
            'route' => 'analytics.payments.index',
            'name' => 'Laporan Pembayaran',
            'permission_name' => 'analytics.payments.view',
        ]);
        $this->assertDatabaseHas('routes', [
            'route' => 'analytics.payments.export-csv',
            'permission_name' => 'analytics.payments.export',
        ]);
        $this->assertDatabaseHas('permissions', ['name' => 'analytics.payments.view']);
    }

    public function test_report_aggregates_payments_by_method_and_status(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'paid', 50000);
        $this->createPayment('qris', 'QRIS Manual', 'paid', 25000);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 75000);

        $analytics = app(PaymentAnalyticsService::class)->summary([
            'from' => now()->subDays(2)->toDateString(),
            'to' => now()->toDateString(),
        ]);

        $this->assertSame(4, $analytics['summary']['total']);
        $this->assertSame(3, $analytics['summary']['paid']);
        $this->assertSame(1, $analytics['summary']['pending']);
        $this->assertEquals(175000, $analytics['summary']['amount']);
        $this->assertEquals(75, $analytics['summary']['success_rate']);

        $methods = collect($analytics['methods'])->keyBy('key');
        $this->assertSame(100000.0, $methods->get('midtrans')['amount']);
        $this->assertSame(25000.0, $methods->get('qris_manual')['amount']);
        $this->assertSame(50000.0, $methods->get('transfer_manual')['amount']);
    }

    public function test_method_and_status_filters_are_applied(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'paid', 50000);

        $analytics = app(PaymentAnalyticsService::class)->summary([
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
            'method' => 'transfer_manual',
            'status' => 'paid',
        ]);

        $this->assertSame(1, $analytics['summary']['total']);
        $this->assertEquals(50000, $analytics['summary']['amount']);
        $this->assertSame('transfer_manual', $analytics['filters']['method']);
    }

    public function test_admin_can_open_report_and_export_csv_and_pdf(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 125000);

        $filters = [
            'from' => now()->subDay()->toDateString(),
            'to' => now()->toDateString(),
        ];

        $this->actingAs($this->admin)
            ->get(route('analytics.payments.index', $filters))
            ->assertOk()
            ->assertSee('Analytics Pembayaran')
            ->assertSee('125.000');

        $csvResponse = $this->actingAs($this->admin)
            ->get(route('analytics.payments.export-csv', $filters));

        $csvResponse->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('Metode Pembayaran', $csv);
        $this->assertStringContainsString('Midtrans', $csv);

        $this->actingAs($this->admin)
            ->get(route('analytics.payments.export-pdf', $filters))
            ->assertOk();
    }

    private function createPayment(string $gateway, string $type, string $status, float $amount): Payment
    {
        $customer = User::factory()->create();
        $order = Order::create([
            'user_uuid' => $customer->uuid,
            'order_number' => 'TG-'.uniqid(),
            'type' => 'package',
            'amount' => $amount,
            'status' => $status,
            'paid_at' => $status === 'paid' ? now()->subHours(2) : null,
        ]);

        return Payment::create([
            'order_uuid' => $order->uuid,
            'payment_gateway' => $gateway,
            'payment_type' => $type,
            'gross_amount' => $amount,
            'status' => $status,
            'paid_at' => now()->subHours(2),
        ]);
    }
}
