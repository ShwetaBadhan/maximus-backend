<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->string('avatar_path', 255)->nullable()->after('summary');
            $table->index('created_at');
            $table->index('location');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
        });

        Schema::table('candidates', function (Blueprint $table) {
            $table->dropIndex(['location']);
            $table->dropIndex(['created_at']);
            $table->dropColumn('avatar_path');
        });
    }
};
