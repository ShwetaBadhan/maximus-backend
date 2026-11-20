<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->foreignId('professional_category_id')->nullable()->constrained('job_categories')->nullOnDelete();
            $table->string('headline', 160)->nullable();
            $table->text('summary')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('address_line', 255)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('region', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('location', 150)->nullable();
            $table->decimal('expected_salary', 12, 2)->nullable();
            $table->char('salary_currency', 3)->default('USD');
            $table->string('salary_period', 10)->default('year');
            $table->string('availability', 30)->nullable();
            $table->string('cv_path', 255)->nullable();
            $table->string('cv_original_name', 255)->nullable();
            $table->string('cv_mime', 100)->nullable();
            $table->unsignedInteger('cv_size')->nullable();
            $table->timestamp('cv_uploaded_at')->nullable();
            $table->decimal('profile_completion', 5, 2)->default(0);
            $table->timestamp('archived_at')->nullable();
            $table->foreignId('archived_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('professional_category_id');
            $table->index('city');
            $table->index('archived_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
