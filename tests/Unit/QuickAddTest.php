<?php

namespace Tests\Unit;

use App\Support\QuickAdd;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuickAddTest extends TestCase
{
    #[DataProvider('sentences')]
    public function test_parses_sentence(string $input, array $expected): void
    {
        $result = QuickAdd::parse($input, new DateTimeImmutable('2026-12-04 10:00')); // Jumat

        foreach ($expected as $key => $value) {
            $this->assertSame($value, $result[$key], "{$input} -> {$key}");
        }
    }

    public static function sentences(): array
    {
        return [
            ['bayar listrik besok 150rb', ['kind' => 'task', 'title' => 'Bayar listrik', 'date' => '2026-12-05', 'amount' => 150000]],
            ['minum obat jam 8 tiap hari', ['kind' => 'habit', 'title' => 'Minum obat', 'time' => '08:00', 'frequency' => 'daily']],
            ['beli kopi 25k', ['kind' => 'transaction', 'direction' => 'expense', 'amount' => 25000]],
            ['terima gaji 5jt', ['kind' => 'transaction', 'direction' => 'income', 'amount' => 5000000]],
            ['meeting klien senin jam 9 pagi', ['kind' => 'calendar', 'date' => '2026-12-07', 'time' => '09:00']],
            ['olahraga tiap senin', ['kind' => 'habit', 'frequency' => 'weekly', 'weekday' => 'monday']],
            ['olahraga tiap minggu', ['kind' => 'habit', 'frequency' => 'weekly', 'weekday' => null]],
            ['jalan tiap hari minggu', ['kind' => 'habit', 'frequency' => 'weekly', 'weekday' => 'sunday']],
            ['telepon ibu hari ini jam 7 malam', ['date' => '2026-12-04', 'time' => '19:00']],
            ['bayar kos 1.200.000', ['kind' => 'transaction', 'amount' => 1200000]],
            ['servis motor tgl 2', ['date' => '2027-01-02']],
            ['jajan 12,5rb', ['amount' => 12500]],
            ['baca buku', ['kind' => 'task', 'title' => 'Baca buku', 'date' => null, 'amount' => null]],
            ['rapat tim besok jam 9 pagi', ['kind' => 'calendar', 'title' => 'Rapat tim', 'date' => '2026-12-05', 'time' => '09:00']],
            ['tagihan listrik 500rb tanggal 20', ['kind' => 'obligation', 'title' => 'Tagihan listrik', 'amount' => 500000, 'date' => '2026-12-20']],
        ];
    }
}
