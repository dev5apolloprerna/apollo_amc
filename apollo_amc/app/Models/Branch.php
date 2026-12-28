<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Branch extends Model
{
    use BelongsToCompany, SoftDeletes;

    protected $fillable = ['name', 'code', 'address', 'contact_person', 'phone', 'email', 'status'];

    protected function casts(): array
    {
        return ['address' => 'array'];
    }
}
