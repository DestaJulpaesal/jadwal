<?php

namespace App\Support;

use DateTimeImmutable;

/**
 * Menerjemahkan kalimat bebas ("bayar listrik besok 150rb", "minum obat jam 8 tiap hari")
 * menjadi isian terstruktur untuk tugas, kebiasaan, atau transaksi. Berbasis aturan, tanpa AI,
 * jadi instan dan gratis. Hasilnya selalu untuk dikonfirmasi pengguna sebelum disimpan.
 */
class QuickAdd
{
    private const DAYS = [
        'senin' => 'monday', 'selasa' => 'tuesday', 'rabu' => 'wednesday', 'kamis' => 'thursday',
        'jumat' => 'friday', 'sabtu' => 'saturday', 'minggu' => 'sunday',
    ];

    private const INCOME_WORDS = ['gaji', 'terima', 'dapat', 'bonus', 'pemasukan', 'jual', 'dibayar', 'honor', 'transferan masuk'];

    private const MONEY_WORDS = ['bayar', 'beli', 'jajan', 'belanja', 'transfer', 'isi', 'top up', 'topup', 'tarik', 'donasi', 'sedekah'];

    private const CALENDAR_WORDS = ['agenda', 'jadwal', 'rapat', 'meeting', 'acara', 'kelas', 'kuliah', 'konsultasi'];

    private const OBLIGATION_WORDS = ['tagihan', 'cicilan', 'subscription', 'langganan'];

    /**
     * @return array{kind: string, title: string, date: ?string, time: ?string, amount: ?int, direction: ?string, frequency: ?string, weekday: ?string}
     */
    public static function parse(string $input, ?DateTimeImmutable $now = null): array
    {
        $now ??= new DateTimeImmutable('now');
        $text = ' '.mb_strtolower(trim(preg_replace('/\s+/u', ' ', $input) ?? ''), 'UTF-8').' ';

        [$frequency, $weekday, $text] = self::extractRecurrence($text);
        [$amount, $text] = self::extractAmount($text);
        [$time, $text] = self::extractTime($text);
        [$date, $text] = self::extractDate($text, $now);

        $title = self::cleanTitle($text, $input);
        $words = ' '.mb_strtolower($title, 'UTF-8').' ';
        $isMoney = self::containsAny($words, self::MONEY_WORDS) || self::containsAny($words, self::INCOME_WORDS);
        $isFuture = $date !== null && $date > $now->format('Y-m-d');

        if ($frequency !== null) {
            $kind = 'habit';
        } elseif (self::containsAny($words, self::OBLIGATION_WORDS)) {
            $kind = 'obligation';
        } elseif (self::containsAny($words, self::CALENDAR_WORDS) && ($date !== null || $time !== null)) {
            $kind = 'calendar';
        } elseif ($amount !== null && $isMoney && ! $isFuture) {
            $kind = 'transaction';
        } else {
            $kind = 'task';
        }

        return [
            'kind' => $kind,
            'title' => $title,
            'date' => $kind === 'habit' ? null : $date,
            'time' => $time,
            'amount' => $amount,
            'direction' => $kind === 'transaction'
                ? (self::containsAny($words, self::INCOME_WORDS) ? 'income' : 'expense')
                : null,
            'frequency' => $frequency,
            'weekday' => $weekday,
        ];
    }

    /** @return array{0: ?string, 1: ?string, 2: string} */
    private static function extractRecurrence(string $text): array
    {
        $dayNames = implode('|', array_keys(self::DAYS));

        if (preg_match('/\s(?:tiap|setiap)\s+minggu\b|\smingguan\b|\sweekly\b/u', $text, $m)) {
            return ['weekly', null, str_replace($m[0], ' ', $text)];
        }
        if (preg_match('/\s(?:tiap|setiap|every)\s+(?:hari\s+)?('.$dayNames.')\b/u', $text, $m)) {
            return ['weekly', self::DAYS[$m[1]], str_replace($m[0], ' ', $text)];
        }
        if (preg_match('/\s(?:tiap|setiap)\s+hari\s+kerja\b|\sweekdays?\b/u', $text, $m)) {
            return ['weekdays', null, str_replace($m[0], ' ', $text)];
        }
        if (preg_match('/\s(?:tiap|setiap|every)\s+(?:hari|day)\b|\sharian\b|\sdaily\b/u', $text, $m)) {
            return ['daily', null, str_replace($m[0], ' ', $text)];
        }

        return [null, null, $text];
    }

    /** @return array{0: ?int, 1: string} */
    private static function extractAmount(string $text): array
    {
        if (preg_match('/\s(?:rp\.?\s*)?(\d+(?:[.,]\d+)?)\s*(rb|ribu|k|jt|juta)\b/u', $text, $m)) {
            $number = (float) str_replace(',', '.', $m[1]);
            $factor = in_array($m[2], ['jt', 'juta'], true) ? 1_000_000 : 1_000;

            return [(int) round($number * $factor), str_replace($m[0], ' ', $text)];
        }

        if (preg_match('/\s(?:rp\.?\s*)?(\d{1,3}(?:\.\d{3})+)\b/u', $text, $m)) {
            return [(int) str_replace('.', '', $m[1]), str_replace($m[0], ' ', $text)];
        }

        if (preg_match('/\srp\.?\s*(\d+)\b/u', $text, $m)) {
            return [(int) $m[1], str_replace($m[0], ' ', $text)];
        }

        return [null, $text];
    }

    /** @return array{0: ?string, 1: string} */
    private static function extractTime(string $text): array
    {
        if (! preg_match('/\s(?:jam|pukul|pkl)\s+(\d{1,2})(?:[.:](\d{2}))?(?:\s+(pagi|siang|sore|malam))?/u', $text, $m)) {
            return [null, $text];
        }

        $hour = (int) $m[1];
        $minute = (int) ($m[2] ?? 0);
        $period = $m[3] ?? null;

        if ($hour > 23 || $minute > 59) {
            return [null, $text];
        }
        if (in_array($period, ['sore', 'malam'], true) && $hour < 12) {
            $hour += 12;
        } elseif ($period === 'siang' && $hour < 11) {
            $hour += 12;
        }

        return [sprintf('%02d:%02d', $hour, $minute), str_replace($m[0], ' ', $text)];
    }

    /** @return array{0: ?string, 1: string} */
    private static function extractDate(string $text, DateTimeImmutable $now): array
    {
        $today = $now->setTime(0, 0);

        foreach (['hari ini' => 0, 'besok' => 1, 'lusa' => 2] as $word => $offset) {
            if (preg_match('/\s'.preg_quote($word, '/').'\b/u', $text, $m)) {
                return [$today->modify("+{$offset} day")->format('Y-m-d'), str_replace($m[0], ' ', $text)];
            }
        }

        if (preg_match('/\s(?:tgl|tanggal)\s+(\d{1,2})\b/u', $text, $m)) {
            $day = (int) $m[1];
            if ($day >= 1 && $day <= 31) {
                $date = $today->setDate((int) $today->format('Y'), (int) $today->format('n'), min($day, (int) $today->format('t')));
                if ($date < $today) {
                    $next = $today->modify('first day of next month');
                    $date = $next->setDate((int) $next->format('Y'), (int) $next->format('n'), min($day, (int) $next->format('t')));
                }

                return [$date->format('Y-m-d'), str_replace($m[0], ' ', $text)];
            }
        }

        $dayNames = implode('|', array_keys(self::DAYS));
        if (preg_match('/\s(?:hari\s+)?('.$dayNames.')(?:\s+depan)?\b/u', $text, $m)) {
            return [$today->modify('next '.self::DAYS[$m[1]])->format('Y-m-d'), str_replace($m[0], ' ', $text)];
        }

        return [null, $text];
    }

    private static function cleanTitle(string $text, string $original): string
    {
        $title = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        $title = trim((string) preg_replace('/^(?:untuk|buat|ingatkan saya|ingatkan|tolong)\s+|\s+(?:di|pada|sekitar|sebesar|seharga)$/u', '', $title));

        if ($title === '') {
            $title = trim($original);
        }

        return mb_strtoupper(mb_substr($title, 0, 1, 'UTF-8'), 'UTF-8').mb_substr($title, 1, null, 'UTF-8');
    }

    private static function containsAny(string $haystack, array $needles): bool
    {
        foreach ($needles as $needle) {
            if (str_contains($haystack, ' '.$needle.' ') || str_contains($haystack, ' '.$needle)) {
                return true;
            }
        }

        return false;
    }
}
