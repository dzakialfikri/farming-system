<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gold_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('game_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sold_by')->constrained('users');
            $table->string('buyer_name');
            $table->unsignedBigInteger('gold_amount');
            $table->unsignedInteger('unit_gold')->default(1000);
            $table->unsignedBigInteger('price');
            $table->unsignedBigInteger('total_price');
            $table->dateTime('sold_at');
            $table->enum('payment_status', ['belum_dibayar', 'lunas'])->default('belum_dibayar');
            $table->string('proof_path')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gold_sales');
    }
};