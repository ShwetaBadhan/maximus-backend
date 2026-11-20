<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->text('short_introduction')->nullable()->after('address');
        });

        DB::table('companies')->update([
            'short_introduction' => DB::raw('description'),
        ]);

        Schema::table('companies', function (Blueprint $table) {
            $table->dropForeign(['industry_id']);
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['industry', 'industry_id', 'description']);
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->string('industry', 150)->nullable()->after('address');
            $table->foreignId('industry_id')->nullable()->after('industry')->constrained('industries')->nullOnDelete();
            $table->text('description')->nullable()->after('industry_id');
        });

        DB::table('companies')->update([
            'description' => DB::raw('short_introduction'),
        ]);

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('short_introduction');
        });
    }
};
