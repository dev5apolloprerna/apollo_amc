<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform administrators, companies (tenants), branches, users and company memberships.
 * Mirrors database/sql/apollo_amc_schema.sql — keep both in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_admins', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->enum('status', ['active', 'disabled'])->default('active');
            $t->timestamp('last_login_at')->nullable();
            $t->timestamps();
        });

        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->char('public_id', 26)->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('industry_code', 50)->nullable()->index();
            $t->string('gstin', 15)->nullable();
            $t->string('email')->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('website')->nullable();
            $t->string('logo_path')->nullable();
            $t->json('address')->nullable();
            $t->string('state_code', 2)->nullable();
            $t->string('timezone', 64)->default('Asia/Kolkata');
            $t->char('currency', 3)->default('INR');
            $t->unsignedTinyInteger('fy_start_month')->default(4);
            $t->string('date_format', 20)->default('d/m/Y');
            $t->string('employee_count_range', 20)->nullable();
            $t->string('technician_count_range', 20)->nullable();
            $t->unsignedInteger('approx_amc_count')->nullable();
            $t->json('service_categories')->nullable();
            $t->json('notification_channels')->nullable();
            $t->json('onboarding')->nullable();
            $t->timestamp('terms_accepted_at')->nullable();
            $t->enum('status', ['pending_verification', 'active', 'suspended'])->default('pending_verification')->index();
            $t->timestamp('suspended_at')->nullable();
            $t->string('suspension_reason')->nullable();
            $t->boolean('is_sample')->default(false);
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->string('name');
            $t->string('code', 20);
            $t->json('address')->nullable();
            $t->string('contact_person')->nullable();
            $t->string('phone', 20)->nullable();
            $t->string('email')->nullable();
            $t->enum('status', ['active', 'inactive'])->default('active');
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['company_id', 'code']);
            $t->index(['company_id', 'status']);
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('mobile', 20)->nullable()->index();
            $t->string('password');
            $t->timestamp('email_verified_at')->nullable();
            $t->timestamp('mobile_verified_at')->nullable();
            $t->enum('status', ['active', 'disabled'])->default('active');
            $t->unsignedInteger('token_version')->default(1);
            $t->timestamp('last_login_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });

        Schema::create('company_memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->boolean('is_owner')->default(false);
            $t->enum('status', ['invited', 'active', 'disabled'])->default('active');
            $t->json('branch_ids')->nullable();
            $t->string('employee_code', 30)->nullable();
            $t->string('designation')->nullable();
            $t->timestamp('joined_at')->nullable();
            $t->timestamps();
            $t->unique(['company_id', 'user_id']);
            $t->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_memberships');
        Schema::dropIfExists('users');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('companies');
        Schema::dropIfExists('platform_admins');
    }
};
