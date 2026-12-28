<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AMC contracts, preventive schedules, complaints, service visits, checklists and service reports.
 * Mirrors database/sql/apollo_amc_schema.sql — keep both in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('amc_types', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->string('name', 100);
            $t->string('code', 30);
            $t->enum('category', ['comprehensive', 'non_comprehensive', 'preventive', 'on_call', 'custom']);
            $t->boolean('parts_included')->default(false);
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('amc_contracts', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('contract_no', 40);
            $t->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $t->foreignId('amc_type_id')->constrained('amc_types')->restrictOnDelete();
            $t->foreignId('renewed_from_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $t->date('start_date');
            $t->date('end_date');
            $t->unsignedTinyInteger('duration_months')->nullable();
            $t->decimal('contract_value', 12, 2);
            $t->decimal('discount', 12, 2)->default(0);
            $t->enum('gst_treatment', ['exclusive', 'inclusive', 'exempt'])->default('exclusive');
            $t->decimal('tax_rate', 5, 2)->default(18);
            $t->decimal('taxable_amount', 12, 2);
            $t->decimal('tax_amount', 12, 2);
            $t->decimal('total_amount', 12, 2);
            $t->enum('service_frequency', ['weekly', 'monthly', 'bi_monthly', 'quarterly', 'half_yearly', 'yearly', 'custom'])->default('quarterly');
            $t->unsignedInteger('preventive_visits')->default(0);
            $t->unsignedInteger('breakdown_visits')->nullable();
            $t->unsignedInteger('response_time_hours')->nullable();
            $t->enum('parts_coverage', ['included', 'excluded', 'partial'])->default('excluded');
            $t->text('coverage_terms')->nullable();
            $t->text('exclusions')->nullable();
            $t->text('payment_terms')->nullable();
            $t->enum('status', ['draft', 'active', 'expiring_soon', 'expired', 'renewed', 'cancelled', 'suspended'])->default('draft');
            $t->enum('payment_status', ['unpaid', 'partially_paid', 'paid', 'refunded'])->default('unpaid');
            $t->decimal('amount_paid', 12, 2)->default(0);
            $t->foreignId('service_manager_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('activated_at')->nullable();
            $t->timestamp('cancelled_at')->nullable();
            $t->string('cancellation_reason')->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_sample')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'contract_no']);
            $t->index(['company_id', 'status']);
            $t->index(['company_id', 'end_date']);
            $t->index(['company_id', 'customer_id']);
            $t->index(['company_id', 'branch_id']);
        });

        Schema::create('amc_contract_equipment', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('amc_contract_id')->constrained('amc_contracts')->cascadeOnDelete();
            $t->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $t->foreignId('location_id')->nullable()->constrained('customer_locations')->nullOnDelete();
            $t->string('coverage_notes')->nullable();
            $t->boolean('overlap_approved')->default(false);
            $t->foreignId('overlap_approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['amc_contract_id', 'equipment_id']);
            $t->index(['company_id', 'equipment_id']);
        });

        Schema::create('amc_contract_documents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('amc_contract_id')->constrained('amc_contracts')->cascadeOnDelete();
            $t->string('title');
            $t->string('disk', 20)->default('private');
            $t->string('path', 500);
            $t->string('mime', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('service_types', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->string('name', 100);
            $t->string('code', 30);
            $t->enum('kind', ['preventive', 'breakdown', 'installation', 'inspection', 'other']);
            $t->unsignedInteger('default_duration_minutes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->unique(['company_id', 'code']);
        });

        Schema::create('checklist_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->string('name');
            $t->foreignId('equipment_category_id')->nullable()->constrained('equipment_categories')->nullOnDelete();
            $t->foreignId('service_type_id')->nullable()->constrained('service_types')->nullOnDelete();
            $t->unsignedBigInteger('current_version_id')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('checklist_template_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('checklist_template_id')->constrained('checklist_templates')->cascadeOnDelete();
            $t->unsignedInteger('version');
            $t->timestamp('published_at')->nullable();
            $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamps();
            $t->unique(['checklist_template_id', 'version']);
        });

        Schema::create('checklist_questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('version_id')->constrained('checklist_template_versions')->cascadeOnDelete();
            $t->text('question');
            $t->enum('type', ['yes_no', 'pass_fail', 'good_average_poor', 'multiple_choice', 'numeric', 'text', 'image', 'signature', 'not_applicable']);
            $t->json('options')->nullable();
            $t->boolean('is_required')->default(true);
            $t->boolean('allow_na')->default(false);
            $t->string('unit', 20)->nullable();
            $t->decimal('min_value', 14, 4)->nullable();
            $t->decimal('max_value', 14, 4)->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('service_schedules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('amc_contract_id')->constrained('amc_contracts')->cascadeOnDelete();
            $t->enum('frequency', ['weekly', 'monthly', 'bi_monthly', 'quarterly', 'half_yearly', 'yearly', 'custom']);
            $t->date('first_visit_date');
            $t->unsignedInteger('visits_count');
            $t->json('custom_dates')->nullable();
            $t->foreignId('default_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('service_type_id')->nullable()->constrained('service_types')->nullOnDelete();
            $t->timestamp('generated_at')->nullable();
            $t->timestamps();
        });

        Schema::create('complaints', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('complaint_no', 40);
            $t->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $t->foreignId('location_id')->nullable()->constrained('customer_locations')->nullOnDelete();
            $t->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $t->foreignId('amc_contract_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $t->string('category', 100)->nullable();
            $t->text('description');
            $t->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $t->enum('source', ['phone', 'whatsapp', 'email', 'customer_portal', 'qr_code', 'manual', 'api'])->default('manual');
            $t->timestamp('reported_at')->nullable();
            $t->enum('amc_coverage', ['covered', 'not_covered', 'partially_covered', 'unknown'])->default('unknown');
            $t->enum('warranty_coverage', ['covered', 'not_covered', 'unknown'])->default('unknown');
            $t->boolean('is_chargeable')->default(false);
            $t->enum('status', ['received', 'coverage_checked', 'technician_assigned', 'visit_scheduled', 'in_progress', 'service_completed', 'customer_acknowledged', 'closed', 'waiting_for_parts', 'waiting_for_customer', 'rescheduled', 'reopened', 'cancelled'])->default('received');
            $t->foreignId('assigned_technician_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('expected_resolution_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->string('reporter_name')->nullable();
            $t->string('reporter_phone', 20)->nullable();
            $t->text('notes')->nullable();
            $t->boolean('is_sample')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'complaint_no']);
            $t->index(['company_id', 'status']);
            $t->index(['company_id', 'priority']);
            $t->index(['company_id', 'customer_id']);
            $t->index(['company_id', 'reported_at']);
        });

        Schema::create('complaint_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $t->foreignId('technician_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at')->nullable();
            $t->timestamp('unassigned_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('complaint_status_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $t->string('from_status', 40)->nullable();
            $t->string('to_status', 40);
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('complaint_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('complaint_id')->constrained('complaints')->cascadeOnDelete();
            $t->string('disk', 20)->default('private');
            $t->string('path', 500);
            $t->string('mime', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('service_visits', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $t->string('visit_no', 40);
            $t->enum('kind', ['preventive', 'breakdown', 'installation', 'inspection']);
            $t->foreignId('service_schedule_id')->nullable()->constrained('service_schedules')->nullOnDelete();
            $t->foreignId('amc_contract_id')->nullable()->constrained('amc_contracts')->nullOnDelete();
            $t->foreignId('complaint_id')->nullable()->constrained('complaints')->nullOnDelete();
            $t->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $t->foreignId('location_id')->nullable()->constrained('customer_locations')->nullOnDelete();
            $t->foreignId('service_type_id')->nullable()->constrained('service_types')->nullOnDelete();
            $t->unsignedInteger('sequence_no')->nullable();
            $t->date('scheduled_date');
            $t->time('scheduled_time')->nullable();
            $t->enum('status', ['scheduled', 'assigned', 'customer_confirmed', 'in_progress', 'completed', 'rescheduled', 'cancelled', 'overdue', 'on_hold'])->default('scheduled');
            $t->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('customer_confirmed_at')->nullable();
            $t->timestamp('arrived_at')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->unsignedInteger('duration_minutes')->nullable();
            $t->boolean('follow_up_required')->default(false);
            $t->string('cancellation_reason')->nullable();
            $t->string('idempotency_key', 100)->nullable()->unique();
            $t->boolean('is_sample')->default(false);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'visit_no']);
            $t->unique(['service_schedule_id', 'sequence_no']);
            $t->index(['company_id', 'scheduled_date']);
            $t->index(['company_id', 'status']);
            $t->index(['technician_id', 'scheduled_date']);
            $t->index(['company_id', 'customer_id']);
        });

        Schema::create('service_visit_equipment', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_visit_id')->constrained('service_visits')->cascadeOnDelete();
            $t->foreignId('equipment_id')->constrained('equipment')->restrictOnDelete();
            $t->timestamps();
            $t->unique(['service_visit_id', 'equipment_id']);
        });

        Schema::create('service_visit_assignments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_visit_id')->constrained('service_visits')->cascadeOnDelete();
            $t->foreignId('technician_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at')->nullable();
            $t->timestamp('unassigned_at')->nullable();
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('service_visit_status_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_visit_id')->constrained('service_visits')->cascadeOnDelete();
            $t->string('from_status', 40)->nullable();
            $t->string('to_status', 40);
            $t->date('old_date')->nullable();
            $t->date('new_date')->nullable();
            $t->text('reason')->nullable();
            $t->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });

        Schema::create('service_reports', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_visit_id')->unique()->constrained('service_visits')->restrictOnDelete();
            $t->string('report_no', 40);
            $t->foreignId('checklist_version_id')->nullable()->constrained('checklist_template_versions')->nullOnDelete();
            $t->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('findings')->nullable();
            $t->text('work_performed')->nullable();
            $t->text('recommendations')->nullable();
            $t->date('next_service_date')->nullable();
            $t->enum('acknowledgment_method', ['signature', 'otp', 'photo', 'verbal', 'none'])->default('none');
            $t->string('acknowledged_by_name')->nullable();
            $t->timestamp('acknowledged_at')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->unsignedInteger('revision')->default(1);
            $t->enum('status', ['submitted', 'approved', 'revised'])->default('submitted');
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->string('pdf_path', 500)->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'report_no']);
        });

        Schema::create('service_report_versions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_report_id')->constrained('service_reports')->cascadeOnDelete();
            $t->unsignedInteger('revision');
            $t->json('snapshot');
            $t->text('reason')->nullable();
            $t->foreignId('revised_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['service_report_id', 'revision']);
        });

        Schema::create('service_checklist_answers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_report_id')->constrained('service_reports')->cascadeOnDelete();
            $t->foreignId('question_id')->constrained('checklist_questions')->restrictOnDelete();
            $t->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $t->text('answer_text')->nullable();
            $t->decimal('answer_numeric', 14, 4)->nullable();
            $t->string('answer_option', 100)->nullable();
            $t->boolean('is_na')->default(false);
            $t->string('remarks')->nullable();
            $t->string('attachment_path', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('service_attachments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_report_id')->constrained('service_reports')->cascadeOnDelete();
            $t->enum('type', ['before', 'after', 'other'])->default('other');
            $t->string('disk', 20)->default('private');
            $t->string('path', 500);
            $t->string('mime', 100);
            $t->unsignedBigInteger('size_bytes');
            $t->string('caption')->nullable();
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('service_parts_used', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_report_id')->constrained('service_reports')->cascadeOnDelete();
            $t->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $t->string('part_name');
            $t->string('part_code', 60)->nullable();
            $t->decimal('quantity', 10, 2)->default(1);
            $t->string('unit', 20)->nullable();
            $t->boolean('is_chargeable')->default(false);
            $t->decimal('unit_price', 12, 2)->nullable();
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('customer_signatures', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('service_report_id')->unique()->constrained('service_reports')->cascadeOnDelete();
            $t->string('signer_name');
            $t->string('signer_designation', 100)->nullable();
            $t->string('disk', 20)->default('private');
            $t->string('path', 500);
            $t->timestamp('signed_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_signatures');
        Schema::dropIfExists('service_parts_used');
        Schema::dropIfExists('service_attachments');
        Schema::dropIfExists('service_checklist_answers');
        Schema::dropIfExists('service_report_versions');
        Schema::dropIfExists('service_reports');
        Schema::dropIfExists('service_visit_status_logs');
        Schema::dropIfExists('service_visit_assignments');
        Schema::dropIfExists('service_visit_equipment');
        Schema::dropIfExists('service_visits');
        Schema::dropIfExists('complaint_attachments');
        Schema::dropIfExists('complaint_status_logs');
        Schema::dropIfExists('complaint_assignments');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('service_schedules');
        Schema::dropIfExists('checklist_questions');
        Schema::dropIfExists('checklist_template_versions');
        Schema::dropIfExists('checklist_templates');
        Schema::dropIfExists('service_types');
        Schema::dropIfExists('amc_contract_documents');
        Schema::dropIfExists('amc_contract_equipment');
        Schema::dropIfExists('amc_contracts');
        Schema::dropIfExists('amc_types');
    }
};
