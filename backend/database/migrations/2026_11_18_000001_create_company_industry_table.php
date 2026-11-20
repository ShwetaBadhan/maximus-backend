<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_industry', function (Blueprint $table) {
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('industry_id')->constrained('industries')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['company_id', 'industry_id']);
            $table->index('industry_id');
        });

        $this->backfillCompanyIndustries();
    }

    public function down(): void
    {
        Schema::dropIfExists('company_industry');
    }

    private function backfillCompanyIndustries(): void
    {
        DB::table('companies')
            ->orderBy('id')
            ->each(function (object $company) {
                $industryIds = [];

                if ($company->industry_id !== null) {
                    $industryIds[] = (int) $company->industry_id;
                }

                $legacyName = trim((string) ($company->industry ?? ''));

                if ($legacyName !== '') {
                    $industryIds[] = $this->resolveLegacyIndustry($legacyName);
                }

                foreach (array_unique($industryIds) as $industryId) {
                    DB::table('company_industry')->insertOrIgnore([
                        'company_id' => $company->id,
                        'industry_id' => $industryId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    private function resolveLegacyIndustry(string $name): int
    {
        $existing = DB::table('industries')->where('name', $name)->first();

        if ($existing !== null) {
            return (int) $existing->id;
        }

        $baseSlug = Str::slug($name) ?: 'industry';
        $slug = $baseSlug;
        $suffix = 1;

        while (DB::table('industries')->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.(++$suffix);
        }

        return (int) DB::table('industries')->insertGetId([
            'name' => $name,
            'slug' => $slug,
            'is_active' => true,
            'sort_order' => 999,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
