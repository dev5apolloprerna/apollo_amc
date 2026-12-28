<?php

namespace App\Support\Tenancy;

use App\Models\Company;
use App\Models\CompanyMembership;
use App\Models\User;
use Closure;
use LogicException;

/**
 * Request-scoped holder of the authenticated tenant. Populated ONLY by
 * AuthenticateJwt after server-side membership validation — never from input.
 * Registered as a scoped singleton (reset per request / queued job).
 */
final class TenantContext
{
    private ?Company $company = null;

    private ?CompanyMembership $membership = null;

    private ?User $user = null;

    private bool $bypass = false;

    public function set(Company $company, ?CompanyMembership $membership = null, ?User $user = null): void
    {
        $this->company = $company;
        $this->membership = $membership;
        $this->user = $user;
    }

    public function clear(): void
    {
        $this->company = $this->membership = $this->user = null;
    }

    public function has(): bool
    {
        return $this->company !== null;
    }

    public function companyId(): ?int
    {
        return $this->company?->id;
    }

    public function company(): Company
    {
        return $this->company ?? throw new LogicException('No tenant in context.');
    }

    public function membership(): ?CompanyMembership
    {
        return $this->membership;
    }

    public function user(): ?User
    {
        return $this->user;
    }

    public function isBypassed(): bool
    {
        return $this->bypass;
    }

    /** Run a closure acting as a given company (jobs, provisioning, seeders). */
    public function runAs(Company $company, Closure $callback): mixed
    {
        $prev = [$this->company, $this->membership, $this->user];
        $this->set($company);
        try {
            return $callback();
        } finally {
            [$this->company, $this->membership, $this->user] = $prev;
        }
    }

    /** Explicit cross-tenant access for platform code (Super Admin). Use sparingly. */
    public function withoutTenancy(Closure $callback): mixed
    {
        $prev = $this->bypass;
        $this->bypass = true;
        try {
            return $callback();
        } finally {
            $this->bypass = $prev;
        }
    }
}
