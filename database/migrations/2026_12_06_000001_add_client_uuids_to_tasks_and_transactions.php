<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['tasks', 'transactions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->uuid('client_uuid')->nullable();
                $table->unique(['user_id', 'client_uuid']);
            });
        }
    }

    public function down(): void
    {
        foreach (['transactions', 'tasks'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropUnique(['user_id', 'client_uuid']);
                $table->dropColumn('client_uuid');
            });
        }
    }
};
