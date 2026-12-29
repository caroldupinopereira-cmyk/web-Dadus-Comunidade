<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('region_versions', function (Blueprint $table) {
            $table->id();
            $table->string('version_code', 64)->unique();
            $table->string('source_title', 255);
            $table->text('source_url')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampTz('published_at')->nullable();
            $table->timestampsTz();
        });

        Schema::create('municipalities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_version_id')->constrained('region_versions')->cascadeOnDelete();
            $table->string('code', 32)->nullable()->index();
            $table->string('name_source', 120);
            $table->string('kind', 40)->default('municipality');
            $table->smallInteger('source_annex')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });

        Schema::create('postos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->string('code', 32)->nullable()->index();
            $table->string('name_source', 120);
            $table->smallInteger('source_page')->nullable();
            $table->string('review_status', 64)->default('candidate_pending_review');
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });

        Schema::create('sucos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->constrained('municipalities')->cascadeOnDelete();
            $table->foreignId('posto_id')->nullable()->constrained('postos')->nullOnDelete();
            $table->string('code', 32)->nullable()->index();
            $table->string('name_source', 120);
            $table->integer('printed_ordinal')->nullable()->index();
            $table->smallInteger('declared_aldeia_count')->nullable();
            $table->smallInteger('source_page')->nullable();
            $table->string('relation_source_type', 64)->nullable();
            $table->text('relation_source_url')->nullable();
            $table->text('review_note')->nullable();
            $table->string('review_status', 64)->default('candidate_pending_review');
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });

        Schema::create('aldeias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suco_id')->constrained('sucos')->cascadeOnDelete();
            $table->string('code', 32)->nullable()->index();
            $table->string('name_source', 120);
            $table->integer('printed_ordinal')->nullable()->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestampsTz();
        });

        Schema::create('region_aliases', function (Blueprint $table) {
            $table->id();
            $table->string('entity_type', 24);
            $table->unsignedBigInteger('entity_id');
            $table->string('alias_name', 120);
            $table->string('alias_normalized', 120)->index();
            $table->text('source_note')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['entity_type', 'entity_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('region_aliases');
        Schema::dropIfExists('aldeias');
        Schema::dropIfExists('sucos');
        Schema::dropIfExists('postos');
        Schema::dropIfExists('municipalities');
        Schema::dropIfExists('region_versions');
    }
};
