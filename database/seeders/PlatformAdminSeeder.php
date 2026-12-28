<?php

namespace Database\Seeders;

use App\Models\PlatformAdmin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Creates the first Super Admin from SUPERADMIN_* env vars. Never hardcodes credentials. */
class PlatformAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('SUPERADMIN_EMAIL');
        $password = env('SUPERADMIN_PASSWORD');
        if (! $email || ! $password) {
            $this->command?->warn('SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD not set — skipping Super Admin creation.');

            return;
        }
        if (strlen($password) < 12) {
            $this->command?->error('SUPERADMIN_PASSWORD must be at least 12 characters.');

            return;
        }

        PlatformAdmin::firstOrCreate(
            ['email' => Str::lower($email)],
            ['name' => env('SUPERADMIN_NAME', 'Apollo Super Admin'), 'password' => $password, 'status' => 'active'],
        );
    }
}
