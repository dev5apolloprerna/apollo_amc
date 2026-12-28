<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\SystemSetting;
use App\Models\User;
use App\Support\Tenancy\TenantContext;
use App\Services\Tenancy\CompanyProvisioner;
use Illuminate\Database\Seeder;

/**
 * LOCAL DEVELOPMENT ONLY. Creates a sample company flagged is_sample=true
 * (sample companies never send real notifications). Password: Password@123
 */
class DemoCompanySeeder extends Seeder
{
    public function run(CompanyProvisioner $provisioner): void
    {
        if (app()->environment('production')) {
            return;
        }
        if (User::where('email', 'owner@demo.apolloamc.test')->exists()) {
            return;
        }

        $make = fn (string $name, string $email) => User::forceCreate([
            'name' => $name, 'email' => $email, 'password' => 'Password@123', 'email_verified_at' => now(),
        ]);

        $owner = $make('Demo Owner', 'owner@demo.apolloamc.test');
        $membership = $provisioner->provision(['name' => 'Demo Cooling Services', 'industry_code' => 'hvac', 'state_code' => '24'], $owner);
        $membership->company->forceFill(['is_sample' => true])->save();

        $provisioner->addMember($membership->company, $make('Demo Manager', 'manager@demo.apolloamc.test'), ['service_manager']);
        $provisioner->addMember($membership->company, $make('Demo Office', 'office@demo.apolloamc.test'), ['office_employee']);
        $provisioner->addMember($membership->company, $make('Demo Technician', 'tech@demo.apolloamc.test'), ['technician']);

        // 7-day trial subscription using the configured trial limits.
        $trial = SystemSetting::where('key', 'trial')->first()?->value ?? ['days' => 7, 'limits' => [], 'features' => []];
        $plan = Plan::where('code', $trial['plan_code'] ?? 'starter')->first();
        if ($plan) {
            app(TenantContext::class)->runAs($membership->company, fn () => Subscription::create([
                'plan_id' => $plan->id,
                'status' => 'trial',
                'starts_on' => now()->toDateString(),
                'paid_through' => now()->addDays((int) $trial['days'])->toDateString(),
                'auto_renew' => false,
                'limits_snapshot' => $trial['limits'],
                'features_snapshot' => $trial['features'],
            ]));
        }
    }
}
