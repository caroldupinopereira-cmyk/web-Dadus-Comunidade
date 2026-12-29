<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('households', function (Blueprint $table) {
            $table->id();
            $table->string('household_code', 40)->unique();
            $table->foreignId('municipality_id')->constrained('municipalities');
            $table->foreignId('posto_id')->nullable()->constrained('postos');
            $table->foreignId('suco_id')->constrained('sucos');
            $table->foreignId('aldeia_id')->constrained('aldeias');
            $table->unsignedBigInteger('head_citizen_id')->nullable()->index();
            $table->string('status', 24)->default('active')->index(); // active, archived, incomplete
            $table->integer('lock_version')->default(1);
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestampsTz();
        });

        Schema::create('citizens', function (Blueprint $table) {
            $table->id();
            $table->string('internal_code', 40)->unique();
            $table->string('legal_name', 180);
            $table->string('legal_name_normalized', 180)->index();
            $table->date('dob')->nullable();
            $table->boolean('dob_unknown')->default(false);
            $table->string('dob_unknown_reason', 255)->nullable();
            $table->string('gender', 24)->nullable();

            $table->text('bi_encrypted')->nullable();
            $table->string('bi_masked', 32)->nullable();
            $table->char('bi_hmac', 64)->nullable()->index();
            $table->text('electoral_number_encrypted')->nullable();
            $table->string('electoral_number_masked', 32)->nullable();
            $table->text('phone_encrypted')->nullable();
            $table->text('address_landmark')->nullable();

            $table->foreignId('municipality_id')->constrained('municipalities');
            $table->foreignId('posto_id')->nullable()->constrained('postos');
            $table->foreignId('suco_id')->constrained('sucos');
            $table->foreignId('aldeia_id')->constrained('aldeias');

            $table->string('lifecycle_status', 24)->default('active')->index(); // active, archived, merged_inactive
            $table->string('review_status', 24)->default('submitted')->index(); // submitted, pending_review, needs_correction, verified, rejected
            $table->string('duplicate_flag', 24)->default('none')->index();
            $table->unsignedBigInteger('merged_into_id')->nullable()->index();

            $table->foreignId('submitted_by')->constrained('users');
            $table->foreignId('last_updated_by')->nullable()->constrained('users');
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestampTz('verified_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users');
            $table->timestampTz('archived_at')->nullable();
            $table->text('archive_reason')->nullable();

            $table->integer('lock_version')->default(1);
            $table->timestampTz('device_claimed_at')->nullable();
            $table->timestampTz('server_received_at')->nullable();
            $table->timestampsTz();

            $table->index(['municipality_id', 'lifecycle_status', 'review_status'], 'idx_citizens_scope_status');
            $table->index(['suco_id', 'lifecycle_status', 'review_status'], 'idx_citizens_suco_status');
        });

        Schema::create('household_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')->constrained('households')->cascadeOnDelete();
            $table->foreignId('citizen_id')->constrained('citizens')->cascadeOnDelete();
            $table->string('role_in_household', 24)->default('other'); // head, spouse, child, other
            $table->string('status', 20)->default('active')->index(); // active, ended
            $table->timestampTz('started_at')->useCurrent();
            $table->timestampTz('ended_at')->nullable();
            $table->string('ended_reason', 255)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestampsTz();
        });

        DB::statement("CREATE UNIQUE INDEX uq_active_membership_per_citizen ON household_memberships (citizen_id) WHERE status = 'active'");

        Schema::create('verification_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_id')->constrained('citizens')->cascadeOnDelete();
            $table->string('action', 32); // submit, claim, approve, request_correction, reject, resubmit, reverify_triggered
            $table->foreignId('actor_id')->constrained('users');
            $table->text('reason')->nullable();
            $table->integer('citizen_lock_version');
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('duplicate_candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_a_id')->constrained('citizens')->cascadeOnDelete();
            $table->foreignId('citizen_b_id')->constrained('citizens')->cascadeOnDelete();
            $table->smallInteger('similarity_score');
            $table->json('match_signals')->nullable();
            $table->string('status', 24)->default('suspected')->index(); // suspected, under_review, resolved_distinct, resolved_merged
            $table->foreignId('resolved_by')->nullable()->constrained('users');
            $table->text('resolution_reason')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestampsTz();

            $table->unique(['citizen_a_id', 'citizen_b_id']);
        });

        Schema::create('citizen_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('citizen_id')->constrained('citizens')->cascadeOnDelete();
            $table->string('doc_type', 40);
            $table->string('storage_disk', 32)->default('local');
            $table->text('storage_path');
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('file_size');
            $table->foreignId('uploaded_by')->constrained('users');
            $table->string('status', 20)->default('active');
            $table->timestampsTz();
        });

        Schema::create('export_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users');
            $table->string('report_type', 40);
            $table->string('format', 10); // pdf, csv, xlsx
            $table->json('filters')->nullable();
            $table->json('whitelisted_columns')->nullable();
            $table->timestampTz('snapshot_at');
            $table->string('status', 20)->default('queued')->index(); // queued, processing, ready, failed, expired
            $table->text('storage_path')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->text('error_message')->nullable();
            $table->timestampsTz();
        });

        Schema::create('offline_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->char('device_uuid_hash', 64);
            $table->string('device_label', 120);
            $table->boolean('is_shared_device')->default(false);
            $table->timestampTz('provisioned_at');
            $table->timestampTz('offline_expires_at');
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampTz('last_sync_at')->nullable();
            $table->timestampsTz();

            $table->unique(['user_id', 'device_uuid_hash']);
        });

        Schema::create('offline_sync_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('offline_devices')->cascadeOnDelete();
            $table->uuid('client_operation_id');
            $table->string('operation_type', 40);
            $table->string('status', 24); // synced, conflict, rejected
            $table->json('response_payload')->nullable();
            $table->timestampTz('device_claimed_at')->nullable();
            $table->timestampTz('server_received_at')->useCurrent();

            $table->unique(['user_id', 'client_operation_id'], 'uq_offline_op_idempotency');
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->string('key', 64)->primary();
            $table->json('value');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestampTz('updated_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('offline_sync_operations');
        Schema::dropIfExists('offline_devices');
        Schema::dropIfExists('export_jobs');
        Schema::dropIfExists('citizen_documents');
        Schema::dropIfExists('duplicate_candidates');
        Schema::dropIfExists('verification_cases');
        DB::statement('DROP INDEX IF EXISTS uq_active_membership_per_citizen');
        Schema::dropIfExists('household_memberships');
        Schema::dropIfExists('citizens');
        Schema::dropIfExists('households');
    }
};
