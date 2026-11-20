<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jobs', function (Blueprint $table) {
            $table->string('job_id', 20)->nullable()->unique()->after('id');
            $table->foreignId('company_id')->nullable()->after('job_id')->constrained('companies')->restrictOnDelete();
            $table->text('required_skills')->nullable()->after('requirements');
            $table->string('work_mode', 20)->default('onsite')->after('application_deadline');
            $table->index(['company_id', 'status']);
            $table->index('work_mode');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->string('candidate_id', 20)->nullable()->unique()->after('id');
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('application_id', 20)->nullable()->unique()->after('id');
        });

        Schema::table('email_logs', function (Blueprint $table) {
            $table->string('email_type', 40)->nullable()->after('template_key');
            $table->text('message')->nullable()->after('subject');
            $table->foreignId('candidate_id')->nullable()->after('related_id')->constrained('candidates')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->after('candidate_id')->constrained('applications')->nullOnDelete();
            $table->foreignId('sent_by')->nullable()->after('application_id')->constrained('users')->nullOnDelete();
            $table->index('email_type');
            $table->index(['candidate_id', 'created_at']);
        });

        Schema::table('interviews', function (Blueprint $table) {
            $table->text('instructions')->nullable()->after('notes');
            $table->json('interviewer_ids')->nullable()->after('instructions');
            $table->string('batch_id', 40)->nullable()->after('interviewer_ids');
            $table->dateTime('starts_at')->nullable()->after('interview_time');
            $table->dateTime('ends_at')->nullable()->after('starts_at');
            $table->index('starts_at');
            $table->index('batch_id');
        });

        $this->backfillBusinessIds();
        $this->initializeSequences();
        $this->backfillInterviewSlots();

        Schema::table('jobs', function (Blueprint $table) {
            $table->string('job_id', 20)->nullable(false)->change();
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->string('candidate_id', 20)->nullable(false)->change();
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->string('application_id', 20)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('interviews', function (Blueprint $table) {
            $table->dropIndex(['starts_at']);
            $table->dropIndex(['batch_id']);
            $table->dropColumn(['instructions', 'interviewer_ids', 'batch_id', 'starts_at', 'ends_at']);
        });

        Schema::table('email_logs', function (Blueprint $table) {
            $table->dropIndex(['email_type']);
            $table->dropIndex(['candidate_id', 'created_at']);
            $table->dropColumn(['email_type', 'message', 'candidate_id', 'application_id', 'sent_by']);
        });

        Schema::table('applications', function (Blueprint $table) {
            $table->dropUnique(['application_id']);
            $table->dropColumn('application_id');
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropUnique(['candidate_id']);
            $table->dropColumn('candidate_id');
        });

        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex(['company_id', 'status']);
            $table->dropIndex(['work_mode']);
            $table->dropForeign(['company_id']);
            $table->dropUnique(['job_id']);
            $table->dropColumn(['job_id', 'company_id', 'required_skills', 'work_mode']);
        });
    }

    private function backfillBusinessIds(): void
    {
        foreach (['jobs' => 'job_id', 'candidates' => 'candidate_id', 'applications' => 'application_id'] as $table => $column) {
            $prefix = match ($table) {
                'jobs' => 'JOB-',
                'candidates' => 'CAN-',
                'applications' => 'APP-',
            };

            DB::table($table)->orderBy('id')->each(function (object $record) use ($table, $column, $prefix) {
                DB::table($table)
                    ->where('id', $record->id)
                    ->update([$column => $prefix.str_pad((string) $record->id, 6, '0', STR_PAD_LEFT)]);
            });
        }
    }

    private function initializeSequences(): void
    {
        foreach (['company' => 'companies', 'job' => 'jobs', 'candidate' => 'candidates', 'application' => 'applications'] as $entity => $table) {
            DB::table('id_sequences')->updateOrInsert(
                ['entity' => $entity],
                ['last_value' => (int) (DB::table($table)->max('id') ?? 0)]
            );
        }
    }

    private function backfillInterviewSlots(): void
    {
        DB::table('interviews')->orderBy('id')->each(function (object $interview) {
            if (! $interview->interview_date || ! $interview->interview_time) {
                return;
            }

            $start = \Illuminate\Support\Carbon::parse($interview->interview_date.' '.$interview->interview_time);

            DB::table('interviews')->where('id', $interview->id)->update([
                'starts_at' => $start,
                'ends_at' => $start->copy()->addMinutes((int) ($interview->duration_minutes ?: 30)),
            ]);
        });
    }
};
