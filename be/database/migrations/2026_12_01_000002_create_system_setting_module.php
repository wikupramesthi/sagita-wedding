<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private array $permissions = [
        'system-setting.index',
        'system-setting.update',
    ];

    private array $routes = [
        'system-setting.index' => 'system-setting.index',
        'system-setting.update' => 'system-setting.update',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->seedDefaultSetting();
        $this->seedPermissionsAndAccess();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (Schema::hasTable('menu_items')) {
            DB::table('menu_items')->where('route', 'system-setting.index')->delete();
        }

        if (Schema::hasTable('routes')) {
            DB::table('routes')->whereIn('route', array_keys($this->routes))->delete();
        }

        if (Schema::hasTable('permissions')) {
            $ids = DB::table('permissions')->whereIn('name', $this->permissions)->pluck('id');

            if (Schema::hasTable('role_has_permissions')) {
                DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            }

            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function seedDefaultSetting(): void
    {
        if (! Schema::hasTable('system_settings') || DB::table('system_settings')->exists()) {
            return;
        }

        DB::table('system_settings')->insert([
            'uuid' => (string) Str::uuid(),
            'midtrans_enabled' => (bool) config('midtrans.enabled', false),
            'midtrans_environment' => config('midtrans.environment', 'sandbox'),
            'midtrans_client_key' => config('midtrans.client_key'),
            'midtrans_server_key' => config('midtrans.server_key'),
            'midtrans_merchant_id' => config('midtrans.merchant_id'),
            'qris_enabled' => (bool) config('manual_payment.qris_enabled', false),
            'qris_merchant_name' => config('manual_payment.qris_merchant_name'),
            'qris_image_path' => config('manual_payment.qris_image_path'),
            'qris_instructions' => config('manual_payment.qris_instructions'),
            'transfer_enabled' => (bool) config('manual_payment.transfer_enabled', true),
            'transfer_bank_name' => config('manual_payment.bank_name'),
            'transfer_account_number' => config('manual_payment.bank_account'),
            'transfer_account_holder' => config('manual_payment.bank_holder'),
            'transfer_admin_whatsapp' => config('manual_payment.admin_whatsapp'),
            'transfer_instructions' => config('manual_payment.transfer_instructions'),
            'proof_max_kb' => (int) config('manual_payment.proof_max_kb', 3072),
            'payment_expiry_minutes' => (int) config('manual_payment.payment_expiry_minutes', 60),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function seedPermissionsAndAccess(): void
    {
        foreach ($this->permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $groupId = Schema::hasTable('menu_groups')
            ? DB::table('menu_groups')->where('name', 'Pengaturan Sistem')->value('id')
            : null;

        if (! $groupId && Schema::hasTable('menu_groups')) {
            $groupId = DB::table('menu_groups')->insertGetId([
                'name' => 'Pengaturan Sistem',
                'icon' => 'bx-cog',
                'status' => true,
                'permission_name' => 'menu-item.index',
                'position' => 12,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($groupId && Schema::hasTable('menu_items')) {
            DB::table('menu_items')->updateOrInsert(
                ['route' => 'system-setting.index', 'menu_group_id' => $groupId],
                [
                    'name' => 'Pengaturan Pembayaran',
                    'icon' => null,
                    'status' => true,
                    'permission_name' => 'system-setting.index',
                    'position' => 2,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        if (Schema::hasTable('routes')) {
            foreach ($this->routes as $route => $permission) {
                DB::table('routes')->updateOrInsert(
                    ['route' => $route],
                    [
                        'permission_name' => $permission,
                        'status' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }
        }

        foreach (Role::whereIn('name', ['super-admin', 'admin'])->get() as $role) {
            $role->givePermissionTo($this->permissions);
        }
    }
};
