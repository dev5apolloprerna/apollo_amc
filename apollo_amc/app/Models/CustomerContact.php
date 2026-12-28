<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Table `customer_contacts` — tenant-scoped (company_id from TenantContext).
 */
class CustomerContact extends Model
{
    use BelongsToCompany;

    protected $table = 'customer_contacts';

    protected $fillable = [
        'customer_id',
        'name',
        'designation',
        'mobile',
        'email',
        'is_primary',
        'whatsapp_opt_in',
        'email_opt_in',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'whatsapp_opt_in' => 'boolean',
            'email_opt_in' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
