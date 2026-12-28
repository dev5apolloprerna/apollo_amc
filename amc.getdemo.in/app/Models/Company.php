<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * The tenant root. Not itself tenant-scoped; access is controlled by memberships.
 */
class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'industry_code', 'gstin', 'email', 'phone', 'website', 'logo_path',
        'address', 'state_code', 'timezone', 'currency', 'fy_start_month', 'date_format',
        'employee_count_range', 'technician_count_range', 'approx_amc_count', 'service_categories',
        'notification_channels', 'onboarding',
    ];

    protected function casts(): array
    {
        return [
            'address' => 'array',
            'service_categories' => 'array',
            'notification_channels' => 'array',
            'onboarding' => 'array',
            'terms_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
            'is_sample' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Company $c) {
            $c->public_id ??= (string) Str::ulid();
            $c->slug ??= Str::slug($c->name).'-'.Str::lower(Str::random(6));
            $c->status ??= 'pending_verification';
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }
}
