<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidate_educations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('institution', 150);
            $table->string('qualification', 120);
            $table->string('field_of_study', 120)->nullable();
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->string('grade', 50)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'start_date']);
        });

        Schema::create('candidate_experiences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('company_name', 150);
            $table->string('job_title', 150);
            $table->foreignId('employment_type_id')->nullable()->constrained('employment_types')->nullOnDelete();
            $table->string('location', 150)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['candidate_id', 'start_date']);
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 90)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('candidate_skills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->string('proficiency', 20)->default('intermediate');
            $table->unsignedTinyInteger('years_experience')->nullable();
            $table->timestamps();

            $table->unique(['candidate_id', 'skill_id']);
        });

        Schema::create('candidate_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('name', 150);
            $table->string('issuing_organization', 150)->nullable();
            $table->date('issue_date')->nullable();
            $table->date('expiry_date')->nullable();
            $table->string('credential_id', 120)->nullable();
            $table->string('credential_url', 255)->nullable();
            $table->timestamps();

            $table->index('candidate_id');
        });

        Schema::create('candidate_languages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('language', 60);
            $table->string('proficiency', 20)->default('professional');
            $table->timestamps();

            $table->unique(['candidate_id', 'language']);
        });

        Schema::create('candidate_notification_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->unique()->constrained('candidates')->cascadeOnDelete();
            $table->boolean('application_updates')->default(true);
            $table->boolean('interview_updates')->default(true);
            $table->boolean('job_alerts')->default(true);
            $table->boolean('marketing')->default(false);
            $table->timestamps();
        });

        Schema::create('candidate_job_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('candidate_id')->unique()->constrained('candidates')->cascadeOnDelete();
            $table->foreignId('job_category_id')->nullable()->constrained('job_categories')->nullOnDelete();
            $table->foreignId('employment_type_id')->nullable()->constrained('employment_types')->nullOnDelete();
            $table->string('preferred_location', 150)->nullable();
            $table->decimal('minimum_salary', 12, 2)->nullable();
            $table->char('salary_currency', 3)->default('USD');
            $table->string('salary_period', 10)->default('year');
            $table->boolean('is_open_to_relocate')->default(false);
            $table->string('availability', 30)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidate_job_preferences');
        Schema::dropIfExists('candidate_notification_settings');
        Schema::dropIfExists('candidate_languages');
        Schema::dropIfExists('candidate_certifications');
        Schema::dropIfExists('candidate_skills');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('candidate_experiences');
        Schema::dropIfExists('candidate_educations');
    }
};
