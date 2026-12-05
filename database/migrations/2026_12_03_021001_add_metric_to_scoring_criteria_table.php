<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scoring_criteria', function (Blueprint $table) {
            $table->string('metric', 40)->nullable()->unique()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('scoring_criteria', function (Blueprint $table) {
            $table->dropUnique(['metric']);
            $table->dropColumn('metric');
        });
    }
};