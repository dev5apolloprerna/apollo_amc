<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Notifications, WhatsApp logs, device tokens, imports/exports, settings, templates, number sequences.
 * Mirrors database/sql/apollo_amc_schema.sql — keep both in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->string('event_key', 60);
            $t->enum('channel', ['email', 'whatsapp', 'in_app', 'push', 'sms']);
            $t->string('name');
            $t->string('subject')->nullable();
            $t->text('body');
            $t->string('whatsapp_template_name', 100)->nullable();
            $t->json('variables')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index(['company_id', 'event_key', 'channel']);
        });

        Schema::create('notification_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $t->string('event_key', 60);
            $t->enum('channel', ['email', 'whatsapp', 'in_app', 'push', 'sms']);
            $t->boolean('enabled')->default(true);
            $t->time('quiet_hours_start')->nullable();
            $t->time('quiet_hours_end')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'user_id', 'event_key', 'channel'], 'notification_preferences_uni_61e29066');
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->enum('recipient_type', ['user', 'admin', 'customer']);
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->string('event_key', 60);
            $t->string('title');
            $t->text('body')->nullable();
            $t->json('data')->nullable();
            $t->string('action_url', 500)->nullable();
            $t->timestamp('read_at')->nullable();
            $t->boolean('is_sample')->default(false);
            $t->timestamps();
            $t->index(['recipient_type', 'recipient_id', 'read_at']);
            $t->index(['company_id', 'created_at']);
        });

        Schema::create('notification_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->foreignId('notification_id')->nullable()->constrained('notifications')->nullOnDelete();
            $t->enum('channel', ['email', 'whatsapp', 'in_app', 'push', 'sms']);
            $t->string('recipient');
            $t->enum('status', ['queued', 'sent', 'delivered', 'read', 'failed', 'skipped'])->default('queued');
            $t->string('skip_reason', 60)->nullable();
            $t->string('provider', 30)->nullable();
            $t->string('provider_message_id', 100)->nullable();
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->text('error')->nullable();
            $t->string('dedupe_key', 150)->nullable()->unique();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'status']);
            $t->index(['company_id', 'created_at']);
        });

        Schema::create('whatsapp_message_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->foreignId('notification_log_id')->nullable()->constrained('notification_logs')->nullOnDelete();
            $t->string('to_phone', 20);
            $t->string('template_name', 100)->nullable();
            $t->enum('direction', ['outbound', 'inbound'])->default('outbound');
            $t->enum('status', ['queued', 'sent', 'delivered', 'read', 'failed'])->default('queued');
            $t->string('provider_message_id', 100)->nullable()->unique();
            $t->decimal('cost', 10, 4)->default(0);
            $t->char('currency', 3)->default('INR');
            $t->boolean('billable')->default(true);
            $t->text('error')->nullable();
            $t->json('payload')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'created_at']);
        });

        Schema::create('device_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->enum('platform', ['android', 'ios', 'web']);
            $t->string('token')->unique();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });

        Schema::create('import_jobs', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->enum('type', ['customers', 'customer_locations', 'equipment', 'amc_contracts']);
            $t->string('original_filename');
            $t->string('disk', 20)->default('private');
            $t->string('path', 500);
            $t->enum('status', ['uploaded', 'validating', 'validated', 'importing', 'completed', 'failed', 'cancelled'])->default('uploaded');
            $t->unsignedInteger('total_rows')->default(0);
            $t->unsignedInteger('valid_rows')->default(0);
            $t->unsignedInteger('invalid_rows')->default(0);
            $t->unsignedInteger('imported_rows')->default(0);
            $t->enum('duplicate_strategy', ['skip', 'update'])->default('skip');
            $t->string('error_report_path', 500)->nullable();
            $t->json('summary')->nullable();
            $t->timestamp('started_at')->nullable();
            $t->timestamp('finished_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'created_at']);
        });

        Schema::create('export_jobs', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->enum('requested_by_type', ['user', 'admin']);
            $t->unsignedBigInteger('requested_by_id');
            $t->string('report_key', 80);
            $t->json('filters')->nullable();
            $t->enum('format', ['xlsx', 'pdf', 'csv'])->default('xlsx');
            $t->enum('status', ['queued', 'processing', 'completed', 'failed', 'expired'])->default('queued');
            $t->string('disk', 20)->default('private');
            $t->string('path', 500)->nullable();
            $t->unsignedInteger('row_count')->nullable();
            $t->text('error')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamps();
            $t->index(['company_id', 'created_at']);
        });

        Schema::create('company_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->string('key', 100);
            $t->json('value')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'key']);
        });

        Schema::create('industry_templates', function (Blueprint $t) {
            $t->id();
            $t->string('code', 50)->unique();
            $t->string('name', 100);
            $t->text('description')->nullable();
            $t->json('equipment_categories')->nullable();
            $t->json('custom_fields')->nullable();
            $t->json('amc_types')->nullable();
            $t->json('service_types')->nullable();
            $t->json('checklists')->nullable();
            $t->boolean('is_active')->default(true);
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('tax_settings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->string('name', 60);
            $t->decimal('rate', 5, 2);
            $t->decimal('cgst_rate', 5, 2);
            $t->decimal('sgst_rate', 5, 2);
            $t->decimal('igst_rate', 5, 2);
            $t->string('sac_code', 10)->nullable();
            $t->string('state_code', 2)->nullable();
            $t->boolean('is_default')->default(false);
            $t->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('key', 100)->unique();
            $t->json('value')->nullable();
            $t->string('description')->nullable();
            $t->timestamps();
        });

        Schema::create('number_sequences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->string('sequence_key', 40);
            $t->string('prefix', 20);
            $t->string('financial_year', 9)->nullable();
            $t->unsignedInteger('next_number')->default(1);
            $t->unsignedTinyInteger('padding')->default(5);
            $t->timestamps();
            $t->unique(['company_id', 'sequence_key', 'financial_year']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('tax_settings');
        Schema::dropIfExists('industry_templates');
        Schema::dropIfExists('company_settings');
        Schema::dropIfExists('export_jobs');
        Schema::dropIfExists('import_jobs');
        Schema::dropIfExists('device_tokens');
        Schema::dropIfExists('whatsapp_message_logs');
        Schema::dropIfExists('notification_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notification_templates');
    }
};
