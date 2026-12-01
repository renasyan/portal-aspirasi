<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CategorySeeder::class,
            SlaPolicySeeder::class,
            KpiTargetSeeder::class,
            HolidaySeeder::class,
        ]);

        if (app()->environment(['local', 'testing'])) {
            $this->call([
                DemoSeeder::class,
            ]);
        }
    }
}
