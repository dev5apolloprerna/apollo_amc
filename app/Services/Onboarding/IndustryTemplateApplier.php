<?php

namespace App\Services\Onboarding;

use App\Models\AmcType;
use App\Models\ChecklistQuestion;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateVersion;
use App\Models\Company;
use App\Models\EquipmentCategory;
use App\Models\EquipmentCustomField;
use App\Models\IndustryTemplate;
use App\Models\ServiceType;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Str;

/**
 * Copies an industry template (equipment categories, custom fields, AMC types,
 * service types, checklists) into a company. Idempotent per name/code.
 */
class IndustryTemplateApplier
{
    public function __construct(private readonly TenantContext $tenant) {}

    public function apply(Company $company, ?string $industryCode): void
    {
        $tpl = $industryCode ? IndustryTemplate::where('code', $industryCode)->first() : null;
        if (! $tpl) {
            return;
        }

        $this->tenant->runAs($company, function () use ($tpl) {
            $categories = [];
            foreach ((array) $tpl->equipment_categories as $name) {
                $categories[$name] = EquipmentCategory::firstOrCreate(['name' => $name], [
                    'code' => Str::upper(Str::limit(Str::slug($name, ''), 20, '')),
                    'status' => 'active',
                ]);
            }

            foreach ((array) $tpl->custom_fields as $categoryName => $fields) {
                $cat = $categories[$categoryName] ?? null;
                if (! $cat) {
                    continue;
                }
                foreach (array_values((array) $fields) as $i => $f) {
                    EquipmentCustomField::firstOrCreate(
                        ['category_id' => $cat->id, 'field_key' => $f['field_key']],
                        ['label' => $f['label'], 'field_type' => $f['field_type'] ?? 'text', 'unit' => $f['unit'] ?? null, 'sort_order' => $i],
                    );
                }
            }

            foreach ((array) $tpl->amc_types as $t) {
                AmcType::firstOrCreate(['code' => $t['code']], [
                    'name' => $t['name'], 'category' => $t['category'], 'parts_included' => (bool) ($t['parts_included'] ?? false), 'is_active' => true,
                ]);
            }

            $serviceTypes = [];
            foreach ((array) $tpl->service_types as $t) {
                $serviceTypes[$t['kind']] = ServiceType::firstOrCreate(['code' => $t['code']], [
                    'name' => $t['name'], 'kind' => $t['kind'], 'is_active' => true,
                ]);
            }

            foreach ((array) $tpl->checklists as $c) {
                if (ChecklistTemplate::where('name', $c['name'])->exists()) {
                    continue;
                }
                $cat = $categories[$c['equipment_category'] ?? ''] ?? null;
                $template = ChecklistTemplate::create([
                    'name' => $c['name'],
                    'equipment_category_id' => $cat?->id,
                    'service_type_id' => ($serviceTypes['preventive'] ?? null)?->id,
                    'is_active' => true,
                ]);
                $version = ChecklistTemplateVersion::create([
                    'checklist_template_id' => $template->id, 'version' => 1, 'published_at' => now(), 'notes' => 'From industry template',
                ]);
                foreach (array_values((array) $c['questions']) as $i => $q) {
                    ChecklistQuestion::create([
                        'version_id' => $version->id, 'question' => $q['question'], 'type' => $q['type'] ?? 'pass_fail',
                        'is_required' => (bool) ($q['is_required'] ?? true), 'allow_na' => true, 'sort_order' => $i,
                    ]);
                }
                $template->forceFill(['current_version_id' => $version->id])->save();
                if ($cat && ! $cat->default_checklist_template_id) {
                    $cat->forceFill(['default_checklist_template_id' => $template->id])->save();
                }
            }
        });
    }
}
