<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('weekly_summary_enabled')->default(false);
            $table->unsignedTinyInteger('weekly_summary_day')->default(1);
            $table->string('weekly_summary_time', 5)->default('09:00');
            $table->date('weekly_summary_last_sent_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'weekly_summary_enabled',
                'weekly_summary_day',
                'weekly_summary_time',
                'weekly_summary_last_sent_on',
            ]);
        });
    }
};
