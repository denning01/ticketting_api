<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permission catalogue used by TicketTierPolicy:
 *
 *  tickettier.view    – list & show ticket tiers
 *  tickettier.create  – create a ticket tier
 *  tickettier.update  – update a ticket tier
 *  tickettier.delete  – soft-delete a ticket tier
 *  tickettier.publish – transition a ticket tier to published
 *
 * Roles:
 *  admin   – all permissions
 *  viewer  – tickettier.view only
 */
class PermissionSeeder extends Seeder
{
    private const PERMISSIONS = [
        'tickettier.view',
        'tickettier.create',
        'tickettier.update',
        'tickettier.delete',
        'tickettier.publish',
    ];

    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $adminRole->syncPermissions(self::PERMISSIONS);

        $viewerRole = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);
        $viewerRole->syncPermissions(['tickettier.view']);
    }
}
