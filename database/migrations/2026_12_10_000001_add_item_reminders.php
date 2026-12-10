<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedSmallInteger('reminder_minutes_before')->nullable()->after('ends_at');
        });

        Schema::table('habits', function (Blueprint $table) {
            $table->boolean('reminder_enabled')->default(false)->after('preferred_time');
        });

        Schema::table('obligations', function (Blueprint $table) {
            $table->boolean('reminder_enabled')->default(false)->after('remind_days_before');
            $table->string('reminder_time', 5)->nullable()->after('reminder_enabled');
        });

        Schema::create('reminder_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('remindable_type', 30);
            $table->unsignedBigInteger('remindable_id');
            $table->string('occurrence_key', 120);
            $table->dateTime('scheduled_at');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('snoozed_until')->nullable();
            $table->timestamps();
            $table->unique(['remindable_type', 'remindable_id', 'occurrence_key'], 'reminder_occurrence_unique');
            $table->index(['user_id', 'sent_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_deliveries');

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('reminder_minutes_before');
        });

        Schema::table('habits', function (Blueprint $table) {
            $table->dropColumn('reminder_enabled');
        });

        Schema::table('obligations', function (Blueprint $table) {
            $table->dropColumn(['reminder_enabled', 'reminder_time']);
        });
    }
};
