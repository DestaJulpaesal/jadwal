<?php

namespace App\Support;

/**
 * Menentukan suasana hati maskot di dashboard dari kondisi hari ini.
 * Urutan penting: kondisi yang paling "bermakna" dicek lebih dulu.
 */
class MascotMood
{
    /** @return array{mood: string, message: string} */
    public static function for(int $totalHabits, int $doneHabits, int $overdueTasks, int $hour): array
    {
        if ($totalHabits > 0 && $doneHabits >= $totalHabits) {
            return ['mood' => 'happy', 'message' => 'Semua kebiasaan beres. Keren!'];
        }

        if ($hour >= 22 || $hour < 5) {
            return ['mood' => 'sleepy', 'message' => 'Sudah malam, istirahat ya.'];
        }

        if ($overdueTasks > 0) {
            return ['mood' => 'worried', 'message' => 'Ada tugas terlambat. Beresin satu dulu yuk.'];
        }

        if ($totalHabits > 0 && $doneHabits > 0) {
            return ['mood' => 'cheer', 'message' => "Sudah {$doneHabits} dari {$totalHabits}, lanjut!"];
        }

        if ($hour < 11) {
            return ['mood' => 'idle', 'message' => 'Pagi! Mulai dari yang kecil.'];
        }

        return ['mood' => 'idle', 'message' => 'Mulai dari yang kecil!'];
    }
}
