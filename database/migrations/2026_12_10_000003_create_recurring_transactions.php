<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('type', 20);
            $table->unsignedBigInteger('amount');
            $table->foreignId('wallet_id')->constrained()->restrictOnDelete();
            $table->foreignId('to_wallet_id')->nullable()->constrained('wallets')->restrictOnDelete();
            $table->foreignId('money_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('frequency', 20);
            $table->unsignedTinyInteger('interval')->default(1);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->date('next_occurrence');
            $table->date('last_generated_on')->nullable();
            $table->string('note', 255)->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'archived_at', 'next_occurrence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_transactions');
    }
};
