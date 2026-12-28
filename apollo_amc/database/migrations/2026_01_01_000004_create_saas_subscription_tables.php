<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Apollo SaaS billing: plans, prices, limits, subscriptions, orders, payments, mandates, GST invoices.
 * Mirrors database/sql/apollo_amc_schema.sql — keep both in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name', 100);
            $t->text('description')->nullable();
            $t->boolean('is_custom')->default(false);
            $t->boolean('is_public')->default(true);
            $t->boolean('trial_eligible')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
        });

        Schema::create('plan_prices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $t->enum('cycle', ['monthly', 'days_180', 'annual', 'custom']);
            $t->unsignedInteger('duration_days');
            $t->decimal('inclusive_price', 12, 2);
            $t->decimal('tax_rate', 5, 2)->default(18);
            $t->boolean('discount_eligible')->default(true);
            $t->string('razorpay_plan_id', 100)->nullable();
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
            $t->unique(['plan_id', 'cycle']);
        });

        Schema::create('plan_limits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $t->string('limit_key', 50);
            $t->integer('value');
            $t->timestamps();
            $t->unique(['plan_id', 'limit_key']);
        });

        Schema::create('plan_features', function (Blueprint $t) {
            $t->id();
            $t->foreignId('plan_id')->constrained('plans')->cascadeOnDelete();
            $t->string('feature_key', 60);
            $t->timestamps();
            $t->unique(['plan_id', 'feature_key']);
        });

        Schema::create('subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('plan_id')->constrained('plans')->restrictOnDelete();
            $t->foreignId('plan_price_id')->nullable()->constrained('plan_prices')->nullOnDelete();
            $t->enum('status', ['trial', 'active', 'expiring_soon', 'payment_pending', 'payment_failed', 'grace_period', 'expired', 'cancelled', 'suspended'])->default('trial');
            $t->date('starts_on');
            $t->date('paid_through');
            $t->date('grace_until')->nullable();
            $t->boolean('auto_renew')->default(false);
            $t->timestamp('cancelled_at')->nullable();
            $t->json('limits_snapshot')->nullable();
            $t->json('features_snapshot')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status']);
            $t->index(['paid_through']);
        });

        Schema::create('subscription_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $t->string('addon_key', 50);
            $t->unsignedInteger('quantity')->default(1);
            $t->decimal('unit_price', 12, 2);
            $t->date('starts_on');
            $t->date('ends_on');
            $t->timestamps();
        });

        Schema::create('subscription_usage', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->string('metric', 50);
            $t->integer('used')->default(0);
            $t->date('period_start')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'metric', 'period_start']);
        });

        Schema::create('coupons', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('description')->nullable();
            $t->enum('discount_type', ['percent', 'fixed']);
            $t->decimal('discount_value', 12, 2);
            $t->unsignedInteger('max_redemptions')->nullable();
            $t->unsignedInteger('redeemed_count')->default(0);
            $t->timestamp('valid_from')->nullable();
            $t->timestamp('valid_until')->nullable();
            $t->json('applies_to_plan_ids')->nullable();
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
        });

        Schema::create('subscription_orders', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('plan_price_id')->constrained('plan_prices')->restrictOnDelete();
            $t->foreignId('coupon_id')->nullable()->constrained('coupons')->nullOnDelete();
            $t->enum('purpose', ['new', 'renewal', 'upgrade', 'addon'])->default('new');
            $t->string('gateway', 20)->default('razorpay');
            $t->string('gateway_order_id', 100)->nullable()->unique();
            $t->char('currency', 3)->default('INR');
            $t->decimal('list_price', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('amount', 12, 2);
            $t->decimal('taxable_amount', 12, 2);
            $t->decimal('tax_amount', 12, 2);
            $t->decimal('tax_rate', 5, 2);
            $t->boolean('auto_renew')->default(false);
            $t->enum('status', ['created', 'attempted', 'paid', 'failed', 'cancelled', 'expired'])->default('created');
            $t->string('idempotency_key', 100)->unique();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['company_id', 'status']);
        });

        Schema::create('subscription_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('order_id')->constrained('subscription_orders')->cascadeOnDelete();
            $t->string('gateway_payment_id', 100)->unique();
            $t->string('gateway_signature')->nullable();
            $t->string('method', 30)->nullable();
            $t->decimal('amount', 12, 2);
            $t->char('currency', 3)->default('INR');
            $t->enum('status', ['authorized', 'captured', 'failed', 'refunded', 'partially_refunded']);
            $t->string('failure_reason')->nullable();
            $t->timestamp('captured_at')->nullable();
            $t->json('raw')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status']);
        });

        Schema::create('payment_mandates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $t->string('gateway_subscription_id', 100)->unique();
            $t->string('gateway_plan_id', 100)->nullable();
            $t->enum('status', ['created', 'authenticated', 'active', 'paused', 'halted', 'cancelled', 'completed'])->default('created');
            $t->timestamp('current_start')->nullable();
            $t->timestamp('current_end')->nullable();
            $t->timestamp('next_charge_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->timestamps();
        });

        Schema::create('payment_webhook_events', function (Blueprint $t) {
            $t->id();
            $t->string('gateway', 20);
            $t->string('event_id', 100)->unique();
            $t->string('event_type', 80);
            $t->json('payload');
            $t->boolean('signature_valid')->default(false);
            $t->timestamp('processed_at')->nullable();
            $t->text('processing_error')->nullable();
            $t->timestamps();
        });

        Schema::create('subscription_invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('payment_id')->nullable()->constrained('subscription_payments')->nullOnDelete();
            $t->string('invoice_no', 50)->unique();
            $t->date('invoice_date');
            $t->string('financial_year', 9);
            $t->string('billing_name');
            $t->string('billing_gstin', 15)->nullable();
            $t->json('billing_address')->nullable();
            $t->string('place_of_supply', 2);
            $t->string('supplier_state', 2);
            $t->decimal('taxable_value', 12, 2);
            $t->decimal('cgst', 12, 2)->default(0);
            $t->decimal('sgst', 12, 2)->default(0);
            $t->decimal('igst', 12, 2)->default(0);
            $t->decimal('total_tax', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->decimal('total_amount', 12, 2);
            $t->enum('payment_status', ['paid', 'unpaid', 'refunded', 'partially_refunded'])->default('paid');
            $t->string('pdf_path', 500)->nullable();
            $t->timestamps();
            $t->index(['company_id', 'invoice_date']);
        });

        Schema::create('subscription_invoice_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('subscription_invoices')->cascadeOnDelete();
            $t->string('description');
            $t->string('sac_code', 10)->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->decimal('taxable_value', 12, 2);
            $t->decimal('tax_rate', 5, 2);
            $t->decimal('tax_amount', 12, 2);
            $t->decimal('total', 12, 2);
            $t->timestamps();
        });

        Schema::create('subscription_renewal_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $t->enum('action', ['reminder_sent', 'renewed', 'auto_renew_charged', 'auto_renew_failed', 'expired', 'grace_started', 'cancelled']);
            $t->date('from_paid_through')->nullable();
            $t->date('to_paid_through')->nullable();
            $t->foreignId('order_id')->nullable()->constrained('subscription_orders')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('payment_id')->constrained('subscription_payments')->restrictOnDelete();
            $t->string('gateway_refund_id', 100)->nullable()->unique();
            $t->decimal('amount', 12, 2);
            $t->string('reason')->nullable();
            $t->enum('status', ['pending', 'processed', 'failed'])->default('pending');
            $t->timestamp('processed_at')->nullable();
            $t->foreignId('created_by_admin_id')->nullable()->constrained('platform_admins')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('subscription_renewal_logs');
        Schema::dropIfExists('subscription_invoice_items');
        Schema::dropIfExists('subscription_invoices');
        Schema::dropIfExists('payment_webhook_events');
        Schema::dropIfExists('payment_mandates');
        Schema::dropIfExists('subscription_payments');
        Schema::dropIfExists('subscription_orders');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('subscription_usage');
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plan_limits');
        Schema::dropIfExists('plan_prices');
        Schema::dropIfExists('plans');
    }
};
