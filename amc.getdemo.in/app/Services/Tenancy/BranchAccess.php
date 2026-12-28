<?php

namespace App\Services\Tenancy;

use App\Exceptions\ApiException;
use App\Models\Branch;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;

/**
 * Optional branch restriction per employee (company_memberships.branch_ids).
 * null = all branches. Records without a branch stay visible to everyone.
 */
class BranchAccess
{
    public function __construct(private readonly TenantContext $tenant) {}

    /** @return list<int>|null */
    public function allowedIds(): ?array
    {
        $ids = $this->tenant->membership()?->branch_ids;

        return is_array($ids) && $ids !== [] ? array_map('intval', $ids) : null;
    }

    public function scope(Builder $query, string $column = 'branch_id'): Builder
    {
        $ids = $this->allowedIds();
        if ($ids === null) {
            return $query;
        }
        $col = $query->getModel()->qualifyColumn($column);

        return $query->where(fn ($q) => $q->whereNull($col)->orWhereIn($col, $ids));
    }

    /** Validates a branch id belongs to the company and is allowed for this employee. */
    public function assertAllowed(?int $branchId): void
    {
        if ($branchId === null) {
            return;
        }
        if (! Branch::whereKey($branchId)->exists()) {
            throw ApiException::validation(['branch_id' => ['Select a valid branch.']]);
        }
        $ids = $this->allowedIds();
        if ($ids !== null && ! in_array($branchId, $ids, true)) {
            throw ApiException::forbidden('You do not have access to this branch.');
        }
    }
}
