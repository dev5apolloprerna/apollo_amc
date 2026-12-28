<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Table `customer_payments` — tenant-scoped (company_id from TenantContext).
 */
class CustomerPayment extends Model
{
    use BelongsToCompany, HasPublicId, SoftDeletes;

    protected $table = 'customer_payments';

    protected $fillable = [
        'branch_id',
        'receipt_no',
        'customer_id',
        'amc_contract_id',
        'customer_invoice_id',
        'quotation_id',
        'amount',
        'payment_date',
        'mode',
        'transaction_reference',
        'cheque_no',
        'cheque_date',
        'bank_name',
        'notes',
        'status',
        'receipt_pdf_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'cheque_date' => 'date',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function amcContract(): BelongsTo
    {
        return $this->belongsTo(AmcContract::class, 'amc_contract_id');
    }

    public function customerInvoice(): BelongsTo
    {
        return $this->belongsTo(CustomerInvoice::class, 'customer_invoice_id');
    }

    public function quotation(): BelongsTo
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
