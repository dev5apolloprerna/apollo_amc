<?php

namespace Database\Seeders;

use App\Models\IndustryTemplate;
use App\Models\NotificationTemplate;
use App\Models\Plan;
use App\Models\SystemSetting;
use App\Models\TaxSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Idempotent platform reference data: plans, prices, limits, features, Apollo tax
 * settings, platform settings, industry templates, default notification templates.
 * Source: database/seeders/data/reference.json — identical to the data inside
 * database/sql/apollo_amc_schema.sql.
 */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data/reference.json'), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            foreach ($data['plans'] as $p) {
                $plan = Plan::updateOrCreate(['code' => $p['code']], [
                    'name' => $p['name'],
                    'description' => $p['description'],
                    'is_custom' => $p['is_custom'],
                    'is_public' => true,
                    'trial_eligible' => ! $p['is_custom'],
                    'sort_order' => $p['sort_order'],
                    'status' => 'active',
                ]);
                foreach ($p['prices'] as [$cycle, $days, $price]) {
                    $plan->planPrices()->updateOrCreate(['cycle' => $cycle], [
                        'duration_days' => $days, 'inclusive_price' => $price, 'tax_rate' => '18.00',
                        'discount_eligible' => true, 'status' => 'active',
                    ]);
                }
                foreach ($p['limits'] as $key => $value) {
                    $plan->planLimits()->updateOrCreate(['limit_key' => $key], ['value' => $value]);
                }
                foreach ($p['features'] as $feature) {
                    $plan->planFeatures()->firstOrCreate(['feature_key' => $feature]);
                }
            }

            foreach ($data['tax_settings'] as $t) {
                TaxSetting::updateOrCreate(['company_id' => null, 'name' => $t['name']], $t);
            }

            foreach ($data['system_settings'] as $key => $s) {
                SystemSetting::updateOrCreate(['key' => $key], ['value' => $s['value'], 'description' => $s['description']]);
            }

            foreach ($data['industry_templates'] as $t) {
                IndustryTemplate::updateOrCreate(['code' => $t['code']], $t + ['is_active' => true]);
            }

            foreach ($data['notification_templates'] as $n) {
                NotificationTemplate::updateOrCreate(
                    ['company_id' => null, 'event_key' => $n['event_key'], 'channel' => $n['channel']],
                    $n + ['is_active' => true],
                );
            }
        });
    }
}
