<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionAndMenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // 1. Create Permissions
        $permissions = [
            'dashboard.view',
            // Access & Roles management
            'roles.view',
            'roles.create',
            'roles.edit',
            'roles.delete',
            // Permissions management
            'permissions.view',
            'permissions.create',
            'permissions.edit',
            'permissions.delete',
            // Menus management
            'menus.view',
            'menus.create',
            'menus.edit',
            'menus.delete',
            // Users management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            // Jastip Sessions & Session Menus
            'jastip-sessions.view',
            'jastip-sessions.manage',
            // Orders & Payment verification
            'orders.view',
            'orders.verify',
            'orders.process',
            // On the spot cashier
            'on-spot.create',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission);
        }

        // 2. Create Roles
        $superAdminRole = Role::findOrCreate('Super Admin');
        $superAdminRole->syncPermissions(Permission::all());

        $adminRole = Role::findOrCreate('Admin');
        $adminRole->syncPermissions([
            'dashboard.view',
            'users.view',
            'roles.view',
            'menus.view',
            'jastip-sessions.view',
            'jastip-sessions.manage',
            'orders.view',
            'orders.verify',
            'orders.process',
            'on-spot.create',
        ]);

        $penjualRole = Role::findOrCreate('Penjual');
        $penjualRole->syncPermissions([
            'dashboard.view',
            'jastip-sessions.view',
            'jastip-sessions.manage',
            'orders.view',
            'orders.verify',
            'orders.process',
            'on-spot.create',
        ]);

        $kasirRole = Role::findOrCreate('Kasir');
        $kasirRole->syncPermissions([
            'dashboard.view',
            'orders.view',
            'on-spot.create',
        ]);

        $userRole = Role::findOrCreate('User');
        $userRole->syncPermissions([
            'dashboard.view',
        ]);

        // 3. Create Default Menus
        Menu::query()->delete();

        // Dashboard
        Menu::create([
            'title' => 'Dashboard',
            'route_or_url' => 'dashboard',
            'icon' => 'LayoutGrid',
            'permission_name' => 'dashboard.view',
            'order' => 1,
            'is_active' => true,
        ]);

        // Sesi Jastip
        Menu::create([
            'category' => 'Operasional',
            'title' => 'Sesi Jastip',
            'route_or_url' => 'jastip-sessions.index',
            'icon' => 'CalendarDays',
            'permission_name' => 'jastip-sessions.view',
            'order' => 2,
            'is_active' => true,
        ]);

        // Pesanan & Verifikasi
        Menu::create([
            'category' => 'Operasional',
            'title' => 'Pesanan & Verifikasi',
            'route_or_url' => 'orders.index',
            'icon' => 'ShoppingBag',
            'permission_name' => 'orders.view',
            'order' => 3,
            'is_active' => true,
        ]);

        // Kasir On the Spot
        Menu::create([
            'category' => 'Operasional',
            'title' => 'Kasir On the Spot',
            'route_or_url' => 'on-spot.create',
            'icon' => 'Receipt',
            'permission_name' => 'on-spot.create',
            'order' => 4,
            'is_active' => true,
        ]);

        // Opsi Pembayaran (Master Bank & QRIS)
        Menu::create([
            'category' => 'Operasional',
            'title' => 'Opsi Pembayaran',
            'route_or_url' => 'payment-settings.index',
            'icon' => 'CreditCard',
            'permission_name' => 'jastip-sessions.manage',
            'order' => 5,
            'is_active' => true,
        ]);

        // Master Akses & Pengaturan (Parent)
        $systemMenu = Menu::create([
            'title' => 'Sistem & Akses',
            'route_or_url' => null,
            'icon' => 'Shield',
            'permission_name' => 'roles.view',
            'order' => 5,
            'is_active' => true,
        ]);

        // Child: Roles
        Menu::create([
            'parent_id' => $systemMenu->id,
            'title' => 'Role & Hak Akses',
            'route_or_url' => 'roles.index',
            'icon' => 'ShieldCheck',
            'permission_name' => 'roles.view',
            'order' => 1,
            'is_active' => true,
        ]);

        // Child: Permissions
        Menu::create([
            'parent_id' => $systemMenu->id,
            'title' => 'Permissions',
            'route_or_url' => 'permissions.index',
            'icon' => 'Key',
            'permission_name' => 'permissions.view',
            'order' => 2,
            'is_active' => true,
        ]);

        // Child: Setting Menus
        Menu::create([
            'parent_id' => $systemMenu->id,
            'title' => 'Manajemen Menu',
            'route_or_url' => 'menus.index',
            'icon' => 'Menu',
            'permission_name' => 'menus.view',
            'order' => 3,
            'is_active' => true,
        ]);

        // Assign Super Admin role to the first user if exists
        $firstUser = User::first();
        if ($firstUser) {
            $firstUser->assignRole($superAdminRole);
        }
    }
}
