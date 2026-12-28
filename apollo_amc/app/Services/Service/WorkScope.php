<?php

namespace App\Services\Service;

use App\Exceptions\ApiException;
use App\Models\CompanyMembership;
use App\Services\Rbac\PermissionService;
use App\Services\Tenancy\BranchAccess;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Row-level rule for field work: people who cannot see the technician list
 * (the Technician role) only see visits and complaints assigned to them.
 * Branch restrictions apply on top.
 */
final class WorkScope
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly PermissionService $permissions,
        private readonly BranchAccess $branches,
    ) {}

    public function ownOnly(): bool
    {
        $m = $this->tenant->membership();

        return $m instanceof CompanyMembership && ! $this->permissions->membershipHas($m, 'technicians.view');
    }

    public function can(string $key): bool
    {
        $m = $this->tenant->membership();

        return $m instanceof CompanyMembership && $this->permissions->membershipHas($m, $key);
    }

    public function userId(): ?int
    {
        return $this->tenant->user()?->id;
    }

    public function visits(Builder $q): Builder
    {
        $this->branches->scope($q);

        return $this->ownOnly() ? $q->where('technician_id', $this->userId() ?? 0) : $q;
    }

    public function complaints(Builder $q): Builder
    {
        $this->branches->scope($q);

        return $this->ownOnly() ? $q->where('assigned_technician_id', $this->userId() ?? 0) : $q;
    }

    /** An active member of this company (technician picker / assignment target). */
    public function assertTechnician(?int $userId, string $field = 'technician_id'): void
    {
        if ($userId && ! CompanyMembership::where('company_id', $this->tenant->companyId())->where('user_id', $userId)->where('status', 'active')->exists()) {
            throw ApiException::validation([$field => ['Select an active employee.']]);
        }
    }
}
