<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Customers, service locations, contacts, equipment (custom fields, documents, QR) and warranties.
 * Mirrors database/sql/apollo_amc_schema.sql — keep both in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('customer_code', 30);
            $t->enum('type', ['individual', 'business'])->default('business');
            $t->string('name');
            $t->string('company_name')->nullable();
            $t->string('contact_person')->nullable();
            $t->string('mobile', 20);
            $t->string('alternate_mobile', 20)->nullable();
            $t->string('email')->nullable();
            $t->string('gstin', 15)->nullable();
            $t->json('billing_address')->nullable();
            $t->char('country', 2)->default('IN');
            $t->string('state', 100)->nullable();
            $t->string('state_code', 2)->nullable();
            $t->string('city', 100)->nullable();
            $t->string('pincode', 10)->nullable();
            $t->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->enum('status', ['active', 'inactive', 'archived'])->default('active');
            $t->text('notes')->nullable();
            $t->boolean('is_sample')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'customer_code']);
            $t->index(['company_id', 'status']);
            $t->index(['company_id', 'mobile']);
            $t->index(['company_id', 'name']);
            $t->index(['company_id', 'branch_id']);
        });

        Schema::create('customer_locations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->string('name');
            $t->string('address_line1');
            $t->string('address_line2')->nullable();
            $t->string('city', 100);
            $t->string('state', 100);
            $t->string('state_code', 2)->nullable();
            $t->char('country', 2)->default('IN');
            $t->string('pincode', 10);
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('contact_person')->nullable();
            $t->string('contact_phone', 20)->nullable();
            $t->boolean('is_primary')->default(false);
            $t->timestamps();
            $t->softDeletes();
            $t->index(['company_id', 'customer_id']);
        });

        Schema::create('customer_contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $t->string('name');
            $t->string('designation', 100)->nullable();
            $t->string('mobile', 20)->nullable();
            $t->string('email')->nullable();
            $t->boolean('is_primary')->default(false);
            $t->boolean('whatsapp_opt_in')->default(false);
            $t->boolean('email_opt_in')->default(true);
            $t->timestamps();
            $t->index(['company_id', 'customer_id']);
        });

        Schema::create('equipment_categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('parent_id')->nullable()->constrained('equipment_categories')->nullOnDelete();
            $t->string('name', 100);
            $t->string('code', 30)->nullable();
            $t->text('description')->nullable();
            $t->unsignedBigInteger('default_checklist_template_id')->nullable();
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
            $t->unique(['company_id', 'name']);
        });

        Schema::create('equipment', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $t->foreignId('location_id')->nullable()->constrained('customer_locations')->nullOnDelete();
            $t->foreignId('category_id')->nullable()->constrained('equipment_categories')->nullOnDelete();
            $t->string('asset_code', 40);
            $t->string('name');
            $t->string('brand', 100)->nullable();
            $t->string('model_no', 100)->nullable();
            $t->string('serial_no', 100)->nullable();
            $t->unsignedInteger('quantity')->default(1);
            $t->date('installation_date')->nullable();
            $t->date('purchase_date')->nullable();
            $t->date('warranty_start')->nullable();
            $t->date('warranty_expiry')->nullable();
            $t->enum('status', ['active', 'under_repair', 'inactive', 'scrapped'])->default('active');
            $t->text('notes')->nullable();
            $t->boolean('is_sample')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'asset_code']);
            $t->index(['company_id', 'customer_id']);
            $t->index(['company_id', 'serial_no']);
            $t->index(['company_id', 'warranty_expiry']);
            $t->index(['company_id', 'status']);
        });

        Schema::create('equipment_custom_fields', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('category_id')->constrained('equipment_categories')->cascadeOnDelete();
            $t->string('label', 100);
            $t->string('field_key', 60);
            $t->enum('field_type', ['text', 'number', 'date', 'select', 'boolean', 'textarea'])->default('text');
            $t->json('options')->nullable();
            $t->string('unit', 20)->nullable();
            $t->boolean('is_required')->default(false);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
            $t->unique(['category_id', 'field_key']);
        });

        Schema::create('equipment_custom_field_values', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $t->foreignId('custom_field_id')->constrained('equipment_custom_fields')->cascadeOnDelete();
            $t->text('value')->nullable();
            $t->timestamps();
            $t->unique(['equipment_id', 'custom_field_id'], 'equipment_custom_field_values_uni_40427b17');
        });

        Schema::create('equipment_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $t->enum('type', ['photo', 'installation', 'invoice', 'warranty', 'manual', 'other'])->default('other');
            $t->string('title');
            $t->string('disk', 20)->default('private');
            $t->string('path', 500);
            $t->string('mime', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('equipment_qr_codes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('equipment_id')->unique()->constrained('equipment')->cascadeOnDelete();
            $t->char('public_id', 26)->unique();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('scan_count')->default(0);
            $t->timestamp('last_scanned_at')->nullable();
            $t->timestamps();
        });

        Schema::create('warranties', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $t->string('provider')->nullable();
            $t->date('start_date');
            $t->date('expiry_date');
            $t->text('terms')->nullable();
            $t->string('document_path', 500)->nullable();
            $t->enum('status', ['active', 'expiring', 'expired', 'void'])->default('active');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['company_id', 'expiry_date']);
            $t->index(['company_id', 'status']);
        });

        Schema::create('warranty_claims', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('warranty_id')->constrained('warranties')->cascadeOnDelete();
            $t->unsignedBigInteger('complaint_id')->nullable();
            $t->string('claim_no', 40);
            $t->date('claim_date');
            $t->text('description')->nullable();
            $t->enum('status', ['submitted', 'approved', 'rejected', 'completed'])->default('submitted');
            $t->text('resolution')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warranty_claims');
        Schema::dropIfExists('warranties');
        Schema::dropIfExists('equipment_qr_codes');
        Schema::dropIfExists('equipment_documents');
        Schema::dropIfExists('equipment_custom_field_values');
        Schema::dropIfExists('equipment_custom_fields');
        Schema::dropIfExists('equipment');
        Schema::dropIfExists('equipment_categories');
        Schema::dropIfExists('customer_contacts');
        Schema::dropIfExists('customer_locations');
        Schema::dropIfExists('customers');
    }
};
