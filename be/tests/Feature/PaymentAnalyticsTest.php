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

    public function test_module_routes_and_data_endpoint_registered(): void
    {
        $this->assertTrue(RouteFacade::has('analytics.payments.index'));
        $this->assertTrue(RouteFacade::has('analytics.payments.data'));
        $this->assertTrue(RouteFacade::has('analytics.payments.export-csv'));
        $this->assertTrue(RouteFacade::has('analytics.payments.export-xlsx'));
        $this->assertTrue(RouteFacade::has('analytics.payments.export-pdf'));
    }

    public function test_report_aggregates_and_delta_sentiment(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);
        $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 75000, ['proof_image_path' => 'proof/a.jpg', 'verification_status' => 'pending']);
        $analytics = app(PaymentAnalyticsService::class)->summary(['from' => now()->subDays(2)->toDateString(), 'to' => now()->toDateString()]);
        $this->assertSame(2, $analytics['summary']['total']);
        $this->assertSame('down', $analytics['comparison']['pending']['sentiment']);
    }

    public function test_advanced_filters_and_server_data(): void
    {
        $p1 = $this->createPayment('manual_transfer', 'Transfer Manual', 'pending', 50000, ['proof_image_path' => 'proof/a.jpg', 'verification_status' => 'pending']);
        $this->createPayment('midtrans', 'Snap', 'paid', 150000);
        $filters = ['from' => now()->subDay()->toDateString(), 'to' => now()->toDateString(), 'verification' => 'pending_review', 'q' => $p1->order->order_number, 'amount_min' => 40000, 'amount_max' => 60000];
        $analytics = app(PaymentAnalyticsService::class)->summary($filters);
        $this->assertSame(1, $analytics['summary']['total']);
        $this->actingAs($this->admin)->getJson(route('analytics.payments.data', $filters + ['per_page' => 10]))->assertStatus(200)->assertJsonPath('meta.total', 1);
    }

    public function test_exports_and_permission(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 125000);
        $filters = ['from' => now()->subDay()->toDateString(), 'to' => now()->toDateString()];
        $this->actingAs($this->admin)->get(route('analytics.payments.index', $filters))->assertOk()->assertSee('Analytics Pembayaran');
        $this->actingAs($this->admin)->get(route('analytics.payments.export-csv', $filters))->assertOk();
        $this->actingAs($this->admin)->get(route('analytics.payments.export-xlsx', $filters))->assertOk();
        $this->actingAs($this->admin)->get(route('analytics.payments.export-pdf', $filters))->assertStatus(200);
        $user = User::factory()->create(['email_verified_at' => now()]);
        $this->actingAs($user)->get(route('analytics.payments.index'))->assertNotFound();
    }

    private function createPayment(string $gateway, string $type, string $status, float $amount, array $extra = []): Payment
    {
        $customer = User::factory()->create();
        $order = Order::create(['user_uuid' => $customer->uuid, 'order_number' => 'TG-'.uniqid(), 'type' => 'package', 'amount' => $amount, 'status' => $status, 'paid_at' => $status === 'paid' ? now()->subHours(2) : null]);
        return Payment::create(array_merge(['order_uuid' => $order->uuid, 'payment_gateway' => $gateway, 'payment_type' => $type, 'gross_amount' => $amount, 'status' => $status, 'paid_at' => now()->subHours(2)], $extra));
    }
}