<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([PermissionSeeder::class, ReferenceDataSeeder::class, PlatformAdminSeeder::class]);

        if (app()->environment('local')) {
            $this->call(DemoCompanySeeder::class);
        }
    }
}
