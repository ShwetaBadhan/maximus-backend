<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('jobs')->restrictOnDelete();
            $table->foreignId('candidate_id')->constrained('candidates')->cascadeOnDelete();
            $table->string('cv_snapshot_path', 255);
            $table->string('cv_original_name', 255);
            $table->text('cover_letter')->nullable();
            $table->text('additional_information')->nullable();
            $table->string('status', 20)->default('applied');
            $table->timestamp('status_updated_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['candidate_id', 'status']);
            $table->index(['job_id', 'status']);
            $table->index('status');
            $table->index('created_at');
        });

        DB::statement(
            "ALTER TABLE applications ADD COLUMN active_key TINYINT UNSIGNED "
            ."GENERATED ALWAYS AS (CASE WHEN status = 'withdrawn' THEN NULL ELSE 1 END) STORED"
        );

        Schema::table('applications', function (Blueprint $table) {
            $table->unique(['job_id', 'candidate_id', 'active_key'], 'applications_active_unique');
        });

        Schema::create('application_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('note')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['application_id', 'created_at']);
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->date('interview_date');
            $table->time('interview_time');
            $table->unsignedSmallInteger('duration_minutes')->default(30);
            $table->string('type', 20)->default('video');
            $table->string('interviewer_name', 150)->nullable();
            $table->foreignId('interviewer_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('meeting_link', 500)->nullable();
            $table->string('location', 255)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('scheduled');
            $table->timestamp('reminder_sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('application_id');
            $table->index(['interview_date', 'interview_time']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('applications');
    }
};
