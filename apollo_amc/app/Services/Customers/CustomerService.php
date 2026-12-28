<?php

namespace App\Services\Customers;

use App\Exceptions\ApiException;
use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\CustomerLocation;
use App\Services\Audit\AuditLogger;
use App\Services\Billing\NumberSequenceService;
use App\Services\Billing\SubscriptionService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerService
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly SubscriptionService $subs,
        private readonly NumberSequenceService $numbers,
        private readonly BranchAccess $branches,
        private readonly AuditLogger $audit,
    ) {}

    /** Possible duplicates by mobile, alternate mobile, email or GSTIN (archived included). */
    public function duplicates(?string $mobile, ?string $email, ?string $gstin, ?int $ignoreId = null): Collection
    {
        $mobile = $mobile ? preg_replace('/\D/', '', $mobile) : null;
        if (! $mobile && ! $email && ! $gstin) {
            return collect();
        }

        return Customer::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where(function ($q) use ($mobile, $email, $gstin) {
                if ($mobile) {
                    $q->orWhere('mobile', $mobile)->orWhere('alternate_mobile', $mobile);
                }
                if ($email) {
                    $q->orWhere('email', Str::lower($email));
                }
                if ($gstin) {
                    $q->orWhere('gstin', Str::upper($gstin));
                }
            })
            ->limit(10)->get(['id', 'customer_code', 'name', 'mobile', 'email', 'gstin', 'status']);
    }

    public function create(array $d, bool $ignoreDuplicates = false): Customer
    {
        $this->subs->ensureWithinLimit($this->tenant->company(), 'customers');
        $this->branches->assertAllowed($d['branch_id'] ?? null);
        if (! $ignoreDuplicates) {
            $dups = $this->duplicates($d['mobile'] ?? null, $d['email'] ?? null, $d['gstin'] ?? null);
            if ($dups->isNotEmpty()) {
                throw new ApiException('A customer with the same mobile, email or GSTIN already exists.', 409, [
                    'duplicates' => $dups->map(fn ($c) => "{$c->customer_code} · {$c->name} · {$c->mobile}")->all(),
                ]);
            }
        }

        return DB::transaction(function () use ($d) {
            $c = new Customer($this->customerFields($d));
            $c->customer_code = $this->numbers->next($this->tenant->companyId(), 'customer', 'CUST', null, 5, '-');
            $c->created_by = $this->tenant->user()?->id;
            $c->status = $d['status'] ?? 'active';
            $c->save();

            $locations = $d['locations'] ?? [];
            if ($locations === []) {
                $locations = [[
                    'name' => $c->type === 'business' ? 'Main office' : 'Home',
                    'address_line1' => $d['billing_address']['line1'] ?? ($d['city'] ?? 'Address'),
                    'address_line2' => $d['billing_address']['line2'] ?? null,
                    'city' => $d['city'] ?? '', 'state' => $d['state'] ?? '', 'state_code' => $d['state_code'] ?? null,
                    'pincode' => $d['pincode'] ?? '', 'contact_person' => $d['contact_person'] ?? $c->name, 'contact_phone' => $c->mobile,
                    'is_primary' => true,
                ]];
            }
            foreach (array_values($locations) as $i => $loc) {
                $this->saveLocation($c, $loc + ['is_primary' => $i === 0]);
            }
            foreach ($d['contacts'] ?? [] as $contact) {
                CustomerContact::create(collect($contact)->except('id')->all() + ['customer_id' => $c->id]);
            }
            $this->audit->record('customer.created', $c, ['new' => ['code' => $c->customer_code, 'name' => $c->name]]);

            return $c;
        });
    }

    public function update(Customer $c, array $d): Customer
    {
        $this->branches->assertAllowed($d['branch_id'] ?? $c->branch_id);
        DB::transaction(function () use ($c, $d) {
            $c->fill($this->customerFields($d))->save();
            if (array_key_exists('contacts', $d)) {
                $keep = [];
                foreach ($d['contacts'] ?? [] as $contact) {
                    $row = ! empty($contact['id']) ? CustomerContact::where('customer_id', $c->id)->find($contact['id']) : null;
                    $row ??= new CustomerContact(['customer_id' => $c->id]);
                    $row->fill(collect($contact)->except('id')->all() + ['customer_id' => $c->id])->save();
                    $keep[] = $row->id;
                }
                CustomerContact::where('customer_id', $c->id)->whereNotIn('id', $keep)->delete();
            }
        });
        $this->audit->record('customer.updated', $c, ['new' => ['name' => $c->name]]);

        return $c->fresh();
    }

    public function saveLocation(Customer $c, array $d, ?CustomerLocation $loc = null): CustomerLocation
    {
        $loc ??= new CustomerLocation();
        $loc->fill([
            'customer_id' => $c->id,
            'name' => $d['name'],
            'address_line1' => $d['address_line1'],
            'address_line2' => $d['address_line2'] ?? null,
            'city' => $d['city'] ?? '',
            'state' => $d['state'] ?? '',
            'state_code' => $d['state_code'] ?? null,
            'country' => $d['country'] ?? 'IN',
            'pincode' => $d['pincode'] ?? '',
            'latitude' => $d['latitude'] ?? null,
            'longitude' => $d['longitude'] ?? null,
            'contact_person' => $d['contact_person'] ?? null,
            'contact_phone' => $d['contact_phone'] ?? null,
            'is_primary' => (bool) ($d['is_primary'] ?? false),
        ])->save();
        if ($loc->is_primary) {
            CustomerLocation::where('customer_id', $c->id)->whereKeyNot($loc->id)->update(['is_primary' => false]);
        }

        return $loc;
    }

    public function archive(Customer $c): void
    {
        $c->forceFill(['status' => 'archived'])->save();
        $this->audit->record('customer.archived', $c);
    }

    public function restore(Customer $c): void
    {
        $this->subs->ensureWithinLimit($this->tenant->company(), 'customers');
        $c->forceFill(['status' => 'active'])->save();
        $this->audit->record('customer.restored', $c);
    }

    public function delete(Customer $c): void
    {
        if ($c->equipment()->exists() || $c->amcContracts()->exists()) {
            throw ApiException::conflict('This customer has equipment or contracts. Archive the customer instead of deleting.');
        }
        DB::transaction(function () use ($c) {
            CustomerLocation::where('customer_id', $c->id)->delete();
            $c->delete();
        });
        $this->audit->record('customer.deleted', $c, ['old' => ['code' => $c->customer_code, 'name' => $c->name]]);
    }

    private function customerFields(array $d): array
    {
        $out = collect($d)->only(['branch_id', 'type', 'name', 'company_name', 'contact_person', 'mobile', 'alternate_mobile', 'email',
            'gstin', 'billing_address', 'country', 'state', 'state_code', 'city', 'pincode', 'assigned_user_id', 'notes'])->all();
        if (isset($out['email'])) {
            $out['email'] = Str::lower($out['email']);
        }
        if (isset($out['gstin'])) {
            $out['gstin'] = Str::upper($out['gstin']);
        }
        if (isset($d['status']) && $d['status'] !== 'archived') {
            $out['status'] = $d['status'];
        }

        return $out;
    }
}
