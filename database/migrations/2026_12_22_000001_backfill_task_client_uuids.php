<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tasks')
            ->whereNull('client_uuid')
            ->orderBy('id')
            ->chunkById(500, function ($tasks): void {
                foreach ($tasks as $task) {
                    DB::table('tasks')
                        ->where('id', $task->id)
                        ->whereNull('client_uuid')
                        ->update(['client_uuid' => (string) Str::uuid()]);
                }
            });
    }

    public function down(): void
    {
        // Generated UUIDs are stable identifiers and must not be cleared on rollback.
    }
};
