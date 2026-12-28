<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Refresh-token sessions, password reset / email verification tokens, login and audit logs.
 * Mirrors database/sql/apollo_amc_schema.sql — keep both in sync.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refresh_tokens', function (Blueprint $t) {
            $t->id();
            $t->enum('subject_type', ['user', 'admin']);
            $t->unsignedBigInteger('subject_id');
            $t->unsignedBigInteger('company_id')->nullable();
            $t->unsignedBigInteger('membership_id')->nullable();
            $t->char('session_id', 26);
            $t->char('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->string('revoked_reason', 50)->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 512)->nullable();
            $t->string('device_name', 120)->nullable();
            $t->enum('client_type', ['web', 'mobile'])->default('web');
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
            $t->index(['session_id']);
            $t->index(['expires_at']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email');
            $t->enum('audience', ['company', 'admin'])->default('company');
            $t->char('token_hash', 64);
            $t->timestamp('created_at');
            $t->primary(['email', 'audience']);
        });

        Schema::create('email_verification_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->char('token_hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamps();
        });

        Schema::create('login_logs', function (Blueprint $t) {
            $t->id();
            $t->enum('audience', ['company', 'admin']);
            $t->string('email');
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->unsignedBigInteger('company_id')->nullable()->index();
            $t->boolean('success')->default(false);
            $t->string('failure_reason', 50)->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 512)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['email', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('company_id')->nullable();
            $t->enum('actor_type', ['user', 'admin', 'system']);
            $t->unsignedBigInteger('actor_id')->nullable();
            $t->string('action', 80);
            $t->string('auditable_type', 80)->nullable();
            $t->unsignedBigInteger('auditable_id')->nullable();
            $t->json('old_values')->nullable();
            $t->json('new_values')->nullable();
            $t->json('context')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 512)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['company_id', 'created_at']);
            $t->index(['auditable_type', 'auditable_id']);
            $t->index(['company_id', 'action']);
        });

        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('failed_jobs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('login_logs');
        Schema::dropIfExists('email_verification_tokens');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('refresh_tokens');
    }
};
