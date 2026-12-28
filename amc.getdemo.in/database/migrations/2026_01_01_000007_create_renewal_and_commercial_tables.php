<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Renewal pipeline, quotations, customer invoices and customer payments (company-side billing).
 * Mirrors database/sql/apollo_amc_schema.sql — keep both in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('quotation_no', 40);
            $t->enum('type', ['new_amc', 'amc_renewal', 'chargeable_service', 'equipment_maintenance', 'spare_parts']);
            $t->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $t->foreignId('amc_contract_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $t->foreignId('complaint_id')->nullable()->constrained('complaints')->nullOnDelete();
            $t->date('quotation_date');
            $t->date('valid_until');
            $t->enum('pricing_mode', ['exclusive', 'inclusive'])->default('exclusive');
            $t->string('place_of_supply', 2)->nullable();
            $t->decimal('subtotal', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('taxable_amount', 12, 2);
            $t->decimal('cgst', 12, 2)->default(0);
            $t->decimal('sgst', 12, 2)->default(0);
            $t->decimal('igst', 12, 2)->default(0);
            $t->decimal('tax_amount', 12, 2);
            $t->decimal('grand_total', 12, 2);
            $t->text('terms')->nullable();
            $t->text('notes')->nullable();
            $t->enum('status', ['draft', 'sent', 'viewed', 'accepted', 'rejected', 'expired', 'converted'])->default('draft');
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('viewed_at')->nullable();
            $t->timestamp('accepted_at')->nullable();
            $t->string('accepted_by_name')->nullable();
            $t->string('accepted_ip', 45)->nullable();
            $t->timestamp('rejected_at')->nullable();
            $t->string('rejection_reason')->nullable();
            $t->foreignId('converted_contract_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'quotation_no']);
            $t->index(['company_id', 'status']);
            $t->index(['company_id', 'customer_id']);
        });

        Schema::create('quotation_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $t->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $t->string('description', 500);
            $t->string('hsn_sac', 10)->nullable();
            $t->decimal('quantity', 10, 2)->default(1);
            $t->string('unit', 20)->nullable();
            $t->decimal('rate', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('tax_rate', 5, 2)->default(18);
            $t->decimal('taxable_amount', 12, 2);
            $t->decimal('tax_amount', 12, 2);
            $t->decimal('total', 12, 2);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('amc_renewals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('amc_contract_id')->unique()->constrained('amc_contracts')->cascadeOnDelete();
            $t->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->enum('status', ['not_contacted', 'follow_up_pending', 'customer_contacted', 'quotation_draft', 'quotation_sent', 'negotiation', 'accepted', 'renewed', 'declined', 'lost'])->default('not_contacted');
            $t->decimal('current_value', 12, 2);
            $t->decimal('proposed_value', 12, 2)->nullable();
            $t->date('next_follow_up_date')->nullable();
            $t->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            $t->foreignId('renewed_contract_id')->nullable()->unique()->constrained('amc_contracts')->nullOnDelete();
            $t->string('lost_reason')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status']);
            $t->index(['company_id', 'next_follow_up_date']);
        });

        Schema::create('renewal_followups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('amc_renewal_id')->constrained('amc_renewals')->cascadeOnDelete();
            $t->date('followup_date');
            $t->enum('channel', ['call', 'email', 'whatsapp', 'visit', 'other'])->default('call');
            $t->text('outcome')->nullable();
            $t->date('next_followup_date')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('customer_invoices', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('invoice_no', 40);
            $t->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $t->foreignId('amc_contract_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $t->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            $t->date('invoice_date');
            $t->date('due_date')->nullable();
            $t->string('place_of_supply', 2)->nullable();
            $t->decimal('subtotal', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('taxable_amount', 12, 2);
            $t->decimal('cgst', 12, 2)->default(0);
            $t->decimal('sgst', 12, 2)->default(0);
            $t->decimal('igst', 12, 2)->default(0);
            $t->decimal('tax_amount', 12, 2);
            $t->decimal('total_amount', 12, 2);
            $t->decimal('amount_paid', 12, 2)->default(0);
            $t->decimal('balance', 12, 2)->default(0);
            $t->enum('status', ['draft', 'issued', 'partially_paid', 'paid', 'cancelled'])->default('draft');
            $t->text('notes')->nullable();
            $t->string('pdf_path', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'invoice_no']);
            $t->index(['company_id', 'status']);
            $t->index(['company_id', 'customer_id']);
        });

        Schema::create('customer_invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('customer_invoice_id')->constrained('customer_invoices')->cascadeOnDelete();
            $t->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $t->string('description', 500);
            $t->string('hsn_sac', 10)->nullable();
            $t->decimal('quantity', 10, 2)->default(1);
            $t->string('unit', 20)->nullable();
            $t->decimal('rate', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('tax_rate', 5, 2)->default(18);
            $t->decimal('taxable_amount', 12, 2);
            $t->decimal('tax_amount', 12, 2);
            $t->decimal('total', 12, 2);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('customer_payments', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('receipt_no', 40);
            $t->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $t->foreignId('amc_contract_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $t->foreignId('customer_invoice_id')->nullable()->constrained('customer_invoices')->nullOnDelete();
            $t->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
            $t->decimal('amount', 12, 2);
            $t->date('payment_date');
            $t->enum('mode', ['cash', 'upi', 'bank_transfer', 'cheque', 'card', 'other']);
            $t->string('transaction_reference', 100)->nullable();
            $t->string('cheque_no', 30)->nullable();
            $t->date('cheque_date')->nullable();
            $t->string('bank_name', 100)->nullable();
            $t->text('notes')->nullable();
            $t->enum('status', ['received', 'bounced', 'refunded', 'cancelled'])->default('received');
            $t->string('receipt_pdf_path', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'receipt_no']);
            $t->index(['company_id', 'payment_date']);
            $t->index(['company_id', 'customer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payments');
        Schema::dropIfExists('customer_invoice_items');
        Schema::dropIfExists('customer_invoices');
        Schema::dropIfExists('renewal_followups');
        Schema::dropIfExists('amc_renewals');
        Schema::dropIfExists('quotation_items');
        Schema::dropIfExists('quotations');
    }
};
