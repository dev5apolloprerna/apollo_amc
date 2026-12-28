<?php

namespace App\Services\Equipment;

use App\Exceptions\ApiException;
use App\Models\Customer;
use App\Models\CustomerLocation;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\EquipmentCustomField;
use App\Models\EquipmentCustomFieldValue;
use App\Models\EquipmentQrCode;
use App\Models\Warranty;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Billing\SubscriptionService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class EquipmentService
{
    public const WARRANTY_EXPIRING_DAYS = 30;

    public function __construct(
        private readonly TenantContext $tenant,
        private readonly SubscriptionService $subs,
        private readonly NumberSequenceService $numbers,
        private readonly BranchAccess $branches,
        private readonly AuditLogger $audit,
    ) {}

    public function create(array $d): Equipment
    {
        $this->subs->ensureWithinLimit($this->tenant->company(), 'equipment', (int) ($d['quantity_records'] ?? 1));
        [$customer, $location] = $this->resolveOwner($d);
        $values = $this->validateCustomFields($d['category_id'] ?? null, $d['custom_fields'] ?? [], ! ($d['_import'] ?? false));

        return DB::transaction(function () use ($d, $customer, $location, $values) {
            $e = new Equipment($this->fields($d));
            $e->customer_id = $customer->id;
            $e->location_id = $location?->id;
            $e->branch_id = $d['branch_id'] ?? $customer->branch_id;
            $e->asset_code = $this->numbers->next($this->tenant->companyId(), 'equipment', 'EQ', null, 5, '-');
            $e->created_by = $this->tenant->user()?->id;
            $e->status = $d['status'] ?? 'active';
            $e->save();

            EquipmentQrCode::create(['equipment_id' => $e->id, 'is_active' => true]);
            $this->saveCustomValues($e, $values);
            $this->syncWarrantyFromDates($e, $d['warranty_provider'] ?? null);
            $this->audit->record('equipment.created', $e, ['new' => ['asset_code' => $e->asset_code, 'customer' => $customer->customer_code]]);

            return $e;
        });
    }

    public function update(Equipment $e, array $d): Equipment
    {
        if (isset($d['customer_id']) && (int) $d['customer_id'] !== (int) $e->customer_id && $e->contractLinks()->exists()) {
            throw ApiException::conflict('This equipment is on an AMC contract, so it cannot be moved to another customer.');
        }
        [$customer, $location] = $this->resolveOwner($d + ['customer_id' => $e->customer_id, 'location_id' => $e->location_id]);
        $categoryId = array_key_exists('category_id', $d) ? $d['category_id'] : $e->category_id;
        $values = array_key_exists('custom_fields', $d) ? $this->validateCustomFields($categoryId, $d['custom_fields'] ?? [], ! ($d['_import'] ?? false)) : null;

        DB::transaction(function () use ($e, $d, $customer, $location, $values) {
            $e->fill($this->fields($d));
            $e->customer_id = $customer->id;
            $e->location_id = $location?->id;
            if (array_key_exists('branch_id', $d)) {
                $this->branches->assertAllowed($d['branch_id']);
                $e->branch_id = $d['branch_id'];
            }
            if (isset($d['status'])) {
                $e->status = $d['status'];
            }
            $e->save();
            if ($values !== null) {
                $this->saveCustomValues($e, $values);
            }
            if (array_key_exists('warranty_start', $d) || array_key_exists('warranty_expiry', $d)) {
                $this->syncWarrantyFromDates($e, $d['warranty_provider'] ?? null);
            }
        });
        $this->audit->record('equipment.updated', $e);

        return $e->fresh();
    }

    public function delete(Equipment $e): void
    {
        if ($e->contractLinks()->exists()) {
            throw ApiException::conflict('This equipment is linked to AMC contracts and has service history. Mark it inactive or scrapped instead.');
        }
        $e->delete();
        $this->audit->record('equipment.deleted', $e, ['old' => ['asset_code' => $e->asset_code]]);
    }

    public static function warrantyStatus(?string $start, ?string $expiry, string $tz = 'Asia/Kolkata'): ?string
    {
        if (! $expiry) {
            return null;
        }
        $today = CarbonImmutable::now($tz)->startOfDay();
        $exp = CarbonImmutable::parse($expiry, $tz)->startOfDay();
        if ($exp->lt($today)) {
            return 'expired';
        }

        return $today->diffInDays($exp) <= self::WARRANTY_EXPIRING_DAYS ? 'expiring' : 'active';
    }

    /** @return array{0:Customer,1:?CustomerLocation} */
    private function resolveOwner(array $d): array
    {
        $customer = $this->branches->scope(Customer::query())->find($d['customer_id'] ?? 0);
        if (! $customer) {
            throw ApiException::validation(['customer_id' => ['Select a valid customer.']]);
        }
        if ($customer->status === 'archived') {
            throw ApiException::validation(['customer_id' => ['This customer is archived. Restore the customer first.']]);
        }
        $location = null;
        if (! empty($d['location_id'])) {
            $location = CustomerLocation::where('customer_id', $customer->id)->find($d['location_id']);
            if (! $location) {
                throw ApiException::validation(['location_id' => ['This location does not belong to the selected customer.']]);
            }
        }

        return [$customer, $location];
    }

    /** @return array<int,string|null> custom_field_id => value */
    private function validateCustomFields(?int $categoryId, array $input, bool $enforceRequired = true): array
    {
        if (! $categoryId) {
            return [];
        }
        if (! EquipmentCategory::whereKey($categoryId)->exists()) {
            throw ApiException::validation(['category_id' => ['Select a valid equipment type.']]);
        }
        $errors = [];
        $values = [];
        foreach (EquipmentCustomField::where('category_id', $categoryId)->get() as $f) {
            $v = $input[$f->field_key] ?? null;
            $v = is_string($v) ? trim($v) : $v;
            $empty = $v === null || $v === '';
            if ($empty) {
                if ($f->is_required && $enforceRequired) {
                    $errors["custom_fields.{$f->field_key}"] = ["{$f->label} is required."];
                }
                $values[$f->id] = null;

                continue;
            }
            $ok = match ($f->field_type) {
                'number' => is_numeric($v),
                'date' => (bool) strtotime((string) $v),
                'boolean' => in_array($v, [true, false, 1, 0, '1', '0', 'true', 'false', 'yes', 'no'], true),
                'select' => in_array((string) $v, (array) $f->options, true),
                default => mb_strlen((string) $v) <= 2000,
            };
            if (! $ok) {
                $errors["custom_fields.{$f->field_key}"] = ["{$f->label} has an invalid value."];
            }
            $values[$f->id] = is_bool($v) ? ($v ? '1' : '0') : (string) $v;
        }
        if ($errors) {
            throw ApiException::validation($errors);
        }

        return $values;
    }

    private function saveCustomValues(Equipment $e, array $values): void
    {
        foreach ($values as $fieldId => $value) {
            EquipmentCustomFieldValue::updateOrCreate(['equipment_id' => $e->id, 'custom_field_id' => $fieldId], ['value' => $value]);
        }
    }

    private function syncWarrantyFromDates(Equipment $e, ?string $provider): void
    {
        if (! $e->warranty_expiry) {
            return;
        }
        $start = $e->warranty_start?->toDateString() ?? $e->installation_date?->toDateString() ?? now()->toDateString();
        $expiry = $e->warranty_expiry->toDateString();
        $w = Warranty::where('equipment_id', $e->id)->latest('id')->first() ?? new Warranty(['equipment_id' => $e->id]);
        $w->fill([
            'equipment_id' => $e->id,
            'provider' => $provider ?? $w->provider,
            'start_date' => $start,
            'expiry_date' => $expiry,
            'status' => self::warrantyStatus($start, $expiry, $this->tenant->company()->timezone) ?? 'active',
        ])->save();
    }

    private function fields(array $d): array
    {
        return collect($d)->only(['category_id', 'name', 'brand', 'model_no', 'serial_no', 'quantity', 'installation_date', 'purchase_date',
            'warranty_start', 'warranty_expiry', 'notes'])->all();
    }
}
