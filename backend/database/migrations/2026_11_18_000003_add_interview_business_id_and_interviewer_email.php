<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interviews', function (Blueprint $table) {
            $table->string('interview_id', 20)->nullable()->unique()->after('id');
            $table->string('interviewer_email', 191)->nullable()->after('interviewer_name');
        });

        DB::table('interviews')->orderBy('id')->each(function (object $interview) {
            DB::table('interviews')
                ->where('id', $interview->id)
                ->update([
                    'interview_id' => 'INTV-'.str_pad((string) $interview->id, 6, '0', STR_PAD_LEFT),
                ]);
        });

        DB::table('id_sequences')->updateOrInsert(
            ['entity' => 'interview'],
            ['last_value' => (int) (DB::table('interviews')->max('id') ?? 0)]
        );

        Schema::table('interviews', function (Blueprint $table) {
            $table->string('interview_id', 20)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('interviews', function (Blueprint $table) {
            $table->dropUnique(['interview_id']);
            $table->dropColumn(['interview_id', 'interviewer_email']);
        });
    }
};
