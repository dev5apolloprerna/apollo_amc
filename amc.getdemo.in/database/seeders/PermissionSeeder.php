<?php

namespace Database\Seeders;

use App\Domain\Rbac\PermissionRegistry;
use App\Models\Permission;
use Illuminate\Database\Seeder;

/** Idempotent sync of the permission catalogue from PermissionRegistry. */
class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (PermissionRegistry::all() as $p) {
            Permission::updateOrCreate(['key' => $p['key']], [
                'module' => $p['module'],
                'action' => $p['action'],
                'label' => $p['label'],
                'scope' => $p['scope'],
            ]);
        }
        Permission::whereNotIn('key', array_column(PermissionRegistry::all(), 'key'))->delete();
    }
}
