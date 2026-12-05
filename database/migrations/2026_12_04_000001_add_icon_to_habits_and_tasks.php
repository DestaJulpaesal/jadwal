<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['habits', 'tasks'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'icon')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->string('icon', 32)->nullable());
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'icon')) {
                Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropColumn('icon'));
            }
        }
    }
};
