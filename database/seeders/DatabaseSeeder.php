<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Menu\Database\Seeders\DemoMenuSeeder;
use Modules\Ordering\Database\Seeders\DemoOrderSeeder;
use Modules\Rooms\Database\Seeders\DemoRoomSeeder;
use RuntimeException;

/**
 * Fills the database with a demo hotel: staff, rooms, the menu and recent orders.
 *
 * Demo data never belongs in a hotel's production database, so seeding refuses to run there,
 * even with --force. Production installations start empty, with `php artisan app:create-admin`.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data is never seeded in production. Create the first administrator with `php artisan app:create-admin` instead.');
        }

        $this->call([
            DemoStaffSeeder::class,
            DemoRoomSeeder::class,
            DemoMenuSeeder::class,
            DemoOrderSeeder::class,
        ]);
    }
}
