<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Applies tenant isolation to every tenant-owned model:
 *  - reads are filtered to the current company; with no tenant in context the
 *    query returns NOTHING (fail closed) unless tenancy is explicitly bypassed;
 *  - company_id is stamped from the context on create and cannot be changed;
 *  - route-model binding on a foreign id therefore resolves to 404.
 */
trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company', function (Builder $builder) {
            $ctx = app(TenantContext::class);
            if ($ctx->isBypassed()) {
                return;
            }
            $column = $builder->getModel()->qualifyColumn('company_id');
            $ctx->has()
                ? $builder->where($column, $ctx->companyId())
                : $builder->whereRaw('1 = 0');
        });

        static::creating(function ($model) {
            $ctx = app(TenantContext::class);
            if ($ctx->has()) {
                if ($model->company_id && (int) $model->company_id !== $ctx->companyId() && ! $ctx->isBypassed()) {
                    throw new LogicException('Attempt to create a record for another company.');
                }
                $model->company_id = $ctx->companyId();
            } elseif (! $model->company_id) {
                throw new LogicException(static::class.' requires a tenant context or explicit company_id.');
            }
        });

        static::updating(function ($model) {
            if ($model->isDirty('company_id')) {
                throw new LogicException('company_id is immutable.');
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
