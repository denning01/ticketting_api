<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\TicketTier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Seed permissions and roles first
        $this->call(PermissionSeeder::class);

        // Admin user — all permissions via role
        $admin = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);
        $admin->assignRole('admin');

        // Viewer user — read-only
        $viewer = User::factory()->create([
            'name' => 'Viewer User',
            'email' => 'viewer@example.com',
        ]);
        $viewer->assignRole('viewer');

        // Seed events and ticket tiers
        Event::factory()
            ->count(3)
            ->create()
            ->each(function (Event $event) {
                // 2 draft tiers per event across different channels
                TicketTier::factory()->forEvent($event)->online()->draft()->create(['name' => 'Early Bird']);
                TicketTier::factory()->forEvent($event)->offline()->draft()->create(['name' => 'VIP Access']);
                // 1 published partner tier
                TicketTier::factory()->forEvent($event)->partner()->published()->create(['name' => 'Partner Special']);
            });
    }
}
