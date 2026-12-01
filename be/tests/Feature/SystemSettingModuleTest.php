<?php

namespace Tests\Feature;

use App\Models\SystemSetting;
use App\Models\User;
use App\Services\SystemSettingService;
use Database\Seeders\RouteSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route as RouteFacade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemSettingModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::findOrCreate('admin', 'web');
        $this->seed(RouteSeeder::class);
        Cache::flush();

        foreach (['system-setting.index', 'system-setting.update'] as $name) {
            $role->givePermissionTo(Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']));
        }

        $this->user = User::factory()->create(['email_verified_at' => now()]);
        $this->user->assignRole($role);
    }

    public function test_module_schema_routes_and_menu_are_registered(): void
    {
        $this->assertTrue(Schema::hasTable('system_settings'));
        $this->assertTrue(RouteFacade::has('system-setting.index'));
        $this->assertTrue(RouteFacade::has('system-setting.update'));
        $this->assertTrue(RouteFacade::has('analytics.payments.index'));

        $this->assertDatabaseHas('menu_items', [
            'route' => 'system-setting.index',
            'name' => 'Pengaturan Pembayaran',
            'permission_name' => 'system-setting.index',
        ]);
        $this->assertDatabaseHas('menu_groups', ['name' => 'Pengaturan Sistem']);
        $this->assertDatabaseHas('routes', [
            'route' => 'system-setting.index',
            'permission_name' => 'system-setting.index',
        ]);
        $this->assertDatabaseHas('permissions', ['name' => 'system-setting.update']);
    }

    public function test_admin_can_open_and_update_system_settings(): void
    {
        $this->actingAs($this->user)
            ->get(route('system-setting.index'))
            ->assertOk()
            ->assertSee('API Midtrans')
            ->assertSee('QRIS Manual')
            ->assertSee('Transfer Manual');

        $payload = $this->payload([
            'midtrans_enabled' => 1,
            'midtrans_client_key' => 'SB-Mid-client-abc',
            'midtrans_server_key' => 'SB-Mid-server-xyz',
            'qris_enabled' => 1,
            'qris_merchant_name' => 'Sagita Wedding',
            'transfer_bank_name' => 'BCA',
            'transfer_account_number' => '1234567890',
        ]);

        $this->actingAs($this->user)
            ->put(route('system-setting.update'), $payload)
            ->assertRedirect(route('system-setting.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('system_settings', [
            'midtrans_enabled' => 1,
            'midtrans_environment' => 'sandbox',
            'qris_enabled' => 1,
            'qris_merchant_name' => 'Sagita Wedding',
            'transfer_bank_name' => 'BCA',
            'transfer_account_number' => '1234567890',
        ]);

        $setting = SystemSetting::singleton();
        $this->assertSame('SB-Mid-server-xyz', $setting->getRawOriginal('midtrans_server_key'));
        $this->assertTrue($setting->hasServerKey());
        $this->assertSame('sandbox', config('midtrans.environment'));
        $this->assertSame('BCA', config('manual_payment.bank_name'));
    }

    public function test_blank_server_key_keeps_existing_key(): void
    {
        SystemSetting::singleton()->update(['midtrans_server_key' => 'SB-Mid-server-lama']);

        $this->actingAs($this->user)
            ->put(route('system-setting.update'), $this->payload())
            ->assertRedirect(route('system-setting.index'));

        $this->assertSame(
            'SB-Mid-server-lama',
            SystemSetting::singleton()->getRawOriginal('midtrans_server_key')
        );
    }

    public function test_admin_can_upload_and_remove_qris_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->user)->put(route('system-setting.update'), $this->payload([
            'qris_enabled' => 1,
            'qris_image' => UploadedFile::fake()->image('qris.png'),
        ]))->assertRedirect(route('system-setting.index'));

        $setting = SystemSetting::singleton();
        $this->assertNotNull($setting->qris_image_path);
        Storage::disk('public')->assertExists($setting->qris_image_path);
        $this->assertNotNull($setting->qrisImageUrl());

        $this->actingAs($this->user)->put(route('system-setting.update'), $this->payload([
            'qris_enabled' => 1,
            'remove_qris_image' => 1,
        ]))->assertRedirect(route('system-setting.index'));

        $this->assertNull(SystemSetting::singleton()->qris_image_path);
    }

    public function test_settings_are_applied_to_runtime_config(): void
    {
        SystemSetting::singleton()->update([
            'midtrans_enabled' => true,
            'midtrans_environment' => 'production',
            'midtrans_client_key' => 'client-key',
            'transfer_bank_name' => 'Mandiri',
        ]);

        SystemSettingService::apply();

        $this->assertTrue(config('midtrans.enabled'));
        $this->assertTrue(config('midtrans.is_production'));
        $this->assertSame('client-key', config('midtrans.client_key'));
        $this->assertSame('Mandiri', config('manual_payment.bank_name'));
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'midtrans_environment' => 'sandbox',
            'proof_max_kb' => 3072,
            'payment_expiry_minutes' => 60,
        ], $overrides);
    }
}
