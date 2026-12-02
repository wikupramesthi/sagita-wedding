<?php

namespace Tests\Feature;

use App\Models\Payment\Order;
use App\Models\Payment\Payment;
use App\Models\User;
use Database\Seeders\RouteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PaymentAnalyticsDataBugTest extends TestCase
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

    public function test_data_endpoint_with_js_stringified_nulls(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);

        $filters = app(\App\Services\Analytics\PaymentAnalyticsService::class)
            ->normalizeFilters(['from' => now()->subDays(2)->toDateString(), 'to' => now()->toDateString()]);

        // Mimics what the browser does: new URLSearchParams(currentFilters)
        $query = http_build_query($filters);

        $this->actingAs($this->admin)
            ->getJson(route('analytics.payments.data') . '?' . $query . '&page=1&per_page=15')
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_data_endpoint_with_explicit_null_strings(): void
    {
        $this->createPayment('midtrans', 'Snap', 'paid', 100000);

        $this->actingAs($this->admin)
            ->getJson(route('analytics.payments.data') . '?' . http_build_query([
                'from' => now()->subDays(2)->toDateString(),
                'to' => now()->toDateString(),
                'amount_min' => 'null',
                'amount_max' => 'null',
                'compare_from' => 'null',
                'compare_to' => 'null',
                'page' => 1,
                'per_page' => 15,
            ]))
            ->assertStatus(200)
            ->assertJsonPath('meta.total', 1);
    }

    private function createPayment(string $gateway, string $type, string $status, float $amount, array $extra = []): Payment
    {
        $customer = User::factory()->create();
        $order = Order::create(['user_uuid' => $customer->uuid, 'order_number' => 'TG-'.uniqid(), 'type' => 'package', 'amount' => $amount, 'status' => $status, 'paid_at' => $status === 'paid' ? now()->subHours(2) : null]);
        return Payment::create(array_merge(['order_uuid' => $order->uuid, 'payment_gateway' => $gateway, 'payment_type' => $type, 'gross_amount' => $amount, 'status' => $status, 'paid_at' => now()->subHours(2)], $extra));
    }
}
