<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private array $permissions = [
        'analytics.payments.view',
        'analytics.payments.export',
    ];

    private array $routes = [
        'analytics.payments.index' => 'analytics.payments.view',
        'analytics.payments.export-csv' => 'analytics.payments.export',
        'analytics.payments.export-pdf' => 'analytics.payments.export',
    ];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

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
                ['route' => 'analytics.payments.index', 'menu_group_id' => $groupId],
                [
                    'name' => 'Laporan Pembayaran',
                    'icon' => null,
                    'status' => true,
                    'permission_name' => 'analytics.payments.view',
                    'position' => 3,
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

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        if (Schema::hasTable('menu_items')) {
            DB::table('menu_items')->where('route', 'analytics.payments.index')->delete();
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
};
