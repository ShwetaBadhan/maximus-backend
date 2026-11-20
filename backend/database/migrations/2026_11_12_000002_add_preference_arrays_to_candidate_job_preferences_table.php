<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidate_job_preferences', function (Blueprint $table) {
            $table->json('preferred_locations')->nullable()->after('preferred_location');
            $table->json('preferred_job_category_ids')->nullable()->after('job_category_id');
            $table->json('preferred_employment_type_ids')->nullable()->after('employment_type_id');
        });
    }

    public function down(): void
    {
        Schema::table('candidate_job_preferences', function (Blueprint $table) {
            $table->dropColumn([
                'preferred_locations',
                'preferred_job_category_ids',
                'preferred_employment_type_ids',
            ]);
        });
    }
};
