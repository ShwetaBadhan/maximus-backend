<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('company_id', 20)->unique();
            $table->string('name', 200);
            $table->string('logo_path', 255)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('email', 191)->nullable();
            $table->string('contact_number', 50)->nullable();
            $table->text('address')->nullable();
            $table->string('industry', 150)->nullable();
            $table->foreignId('industry_id')->nullable()->constrained('industries')->nullOnDelete();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'name']);
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
