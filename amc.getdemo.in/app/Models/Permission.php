<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Global catalogue (not tenant-scoped); seeded from PermissionRegistry. */
class Permission extends Model
{
    protected $fillable = ['key', 'module', 'action', 'label', 'scope'];

    public function scopeCompanyScope($q)
    {
        return $q->where('scope', 'company');
    }
}
