<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Kartu "Target aktif" sekarang bisa disembunyikan lewat Pengaturan.
     * Pengguna lama yang sudah menyimpan pilihan section tetap melihat kartu itu.
     */
    public function up(): void
    {
        DB::table('users')->whereNotNull('dashboard_sections')->orderBy('id')->each(function ($user) {
            $sections = json_decode((string) $user->dashboard_sections, true);

            if (! is_array($sections) || in_array('goals', $sections, true)) {
                return;
            }

            $sections[] = 'goals';
            DB::table('users')->where('id', $user->id)->update(['dashboard_sections' => json_encode($sections)]);
        });
    }

    public function down(): void
    {
        DB::table('users')->whereNotNull('dashboard_sections')->orderBy('id')->each(function ($user) {
            $sections = json_decode((string) $user->dashboard_sections, true);

            if (! is_array($sections)) {
                return;
            }

            DB::table('users')->where('id', $user->id)->update([
                'dashboard_sections' => json_encode(array_values(array_diff($sections, ['goals']))),
            ]);
        });
    }
};
