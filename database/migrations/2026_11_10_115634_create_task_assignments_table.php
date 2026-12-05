<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('farmer_id')->constrained('users');
            $table->foreignId('character_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_by')->constrained('users');
            $table->enum('status', ['belum_dikerjakan', 'sedang_dikerjakan', 'selesai'])
                  ->default('belum_dikerjakan');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_assignments');
    }
};