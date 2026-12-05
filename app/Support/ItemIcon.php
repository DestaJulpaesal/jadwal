<?php

namespace App\Support;

/**
 * Memilih ikon dari pustaka bawaan berdasarkan teks judul (kebiasaan, tugas, target, dsb).
 *
 * Aturan dicek berurutan dan yang pertama cocok menang, jadi frasa yang lebih spesifik
 * ("minum obat", "sikat gigi", "buka puasa") harus berada di atas yang umum ("minum", "gigi").
 * Kata kunci pendek (maks. 3 huruf) harus cocok utuh sebagai satu kata; kata yang lebih panjang
 * boleh punya awalan Indonesia (me-, ber-, di-, pe-, ...) sehingga "meminum" dan "membaca" tetap terbaca.
 */
class ItemIcon
{
    /** @var array<string, list<string>> urutan = prioritas */
    private const RULES = [
        'ic-tooth' => ['sikat gigi', 'gosok gigi', 'dokter gigi', 'dentist', 'gigi', 'flossing', 'kumur'],
        'ic-pill' => ['obat', 'vitamin', 'suplemen', 'supplement', 'apotek', 'imunisasi', 'terapi', 'cek kesehatan', 'medical', 'dokter', 'kontrol'],
        'ic-meal' => ['buka puasa', 'sahur', 'sarapan', 'makan', 'masak', 'memasak', 'lunch', 'dinner', 'breakfast', 'diet', 'sayur', 'buah', 'nasi', 'kuliner', 'meal prep', 'camilan'],
        'ic-pray' => ['sholat', 'shalat', 'salat', 'solat', 'ngaji', 'mengaji', 'quran', 'alquran', 'doa', 'dzikir', 'zikir', 'ibadah', 'tahajud', 'dhuha', 'puasa', 'sedekah', 'gereja', 'pray', 'wirid', 'tadarus'],
        'ic-bottle' => ['minum', 'air putih', 'hidrasi', 'hydrate', 'water', 'drink', 'gelas', 'botol', 'galon'],
        'ic-gym' => ['olahraga', 'gym', 'workout', 'fitness', 'angkat beban', 'push up', 'pushup', 'sit up', 'situp', 'plank', 'senam', 'jogging', 'lari', 'run', 'jalan kaki', 'jalan pagi', 'renang', 'sepeda', 'badminton', 'futsal', 'basket', 'stretching', 'peregangan', 'latihan fisik', 'cardio', 'kardio'],
        'ic-book' => ['baca', 'buku', 'belajar', 'kuliah', 'kursus', 'kelas', 'study', 'read', 'materi', 'ujian', 'skripsi', 'tesis', 'hafalan', 'hafal', 'bahasa inggris', 'english', 'les'],
        'ic-sleep' => ['tidur', 'sleep', 'istirahat', 'rebahan', 'begadang', 'power nap', 'tidur siang'],
        'ic-sun' => ['bangun', 'wake up', 'sunrise', 'jemur', 'matahari', 'pagi'],
        'ic-clean' => ['bersih', 'cuci', 'nyuci', 'laundry', 'sapu', 'pel', 'rapi', 'rapikan', 'beres', 'setrika', 'sampah', 'mandi', 'kamar', 'merapikan', 'declutter'],
        'ic-chart' => ['anggaran', 'budget', 'investasi', 'saham', 'reksa dana', 'statistik', 'grafik', 'kpi', 'analisis', 'laporan keuangan', 'rekap', 'evaluasi keuangan'],
        'ic-laptop' => ['kerja', 'kantor', 'meeting', 'rapat', 'laporan', 'koding', 'coding', 'program', 'proyek', 'project', 'presentasi', 'deadline', 'desain', 'design', 'revisi', 'website', 'laptop', 'freelance', 'klien'],
        'ic-cart' => ['belanja', 'beli', 'shopping', 'groceries', 'warung', 'pasar', 'supermarket', 'checkout', 'restock', 'titipan'],
        'ic-phone' => ['telepon', 'telpon', 'telp', 'hubungi', 'call', 'wa', 'whatsapp', 'video call', 'kabari', 'sms', 'dm'],
        'ic-mail' => ['email', 'surat', 'kirim', 'balas', 'inbox', 'mail', 'undangan'],
        'ic-car' => ['mobil', 'motor', 'servis', 'service', 'bensin', 'bengkel', 'perjalanan', 'travel', 'mudik', 'liburan', 'parkir', 'stnk', 'ojek', 'kereta', 'pesawat', 'bandara', 'tiket', 'antar', 'jemput'],
        'ic-music' => ['musik', 'music', 'gitar', 'piano', 'nyanyi', 'bernyanyi', 'lagu', 'podcast', 'drum', 'ukulele', 'vokal'],
        'ic-note' => ['catat', 'catatan', 'jurnal', 'journal', 'diary', 'nulis', 'menulis', 'write', 'refleksi', 'notes', 'rencana', 'planning', 'review', 'to do', 'todo', 'syukur', 'gratitude'],
        'wl' => ['tabung', 'nabung', 'tabungan', 'dompet', 'gaji', 'uang', 'dana darurat', 'saving', 'dana'],
        'rc' => ['bayar', 'tagihan', 'listrik', 'cicilan', 'kos', 'kontrakan', 'sewa', 'pulsa', 'wifi', 'internet', 'pajak', 'spp', 'asuransi', 'pln', 'pdam'],
        'heart' => ['keluarga', 'teman', 'kumpul', 'arisan', 'ortu', 'orang tua', 'anak', 'pacar', 'kencan', 'silaturahmi', 'ulang tahun', 'hadiah', 'kado', 'pasangan', 'sahabat'],
        'leaf' => ['tanam', 'siram', 'kebun', 'tanaman', 'meditasi', 'mindful', 'napas', 'yoga', 'hijau', 'alam', 'hiking', 'camping'],
        'drop' => ['skincare', 'wajah', 'sunscreen', 'serum', 'pelembap', 'masker wajah'],
        'trophy' => ['lomba', 'juara', 'kompetisi', 'turnamen', 'sertifikat', 'prestasi'],
        'star' => ['target', 'goal', 'capai', 'wishlist', 'impian'],
        'bl' => ['ingatkan', 'reminder', 'alarm', 'notifikasi'],
        'cl' => ['kalender', 'jadwal', 'agenda', 'acara', 'event'],
    ];

    /** @var array<string, string> ikon yang bisa dipilih manual (nama simbol => label) */
    private const PICKABLE = [
        'hb' => 'Tunas', 'ic-bottle' => 'Minum', 'ic-gym' => 'Olahraga', 'ic-book' => 'Belajar', 'ic-sleep' => 'Tidur',
        'ic-meal' => 'Makan', 'ic-pill' => 'Obat', 'ic-pray' => 'Ibadah', 'ic-clean' => 'Bersih-bersih', 'ic-laptop' => 'Kerja',
        'ic-cart' => 'Belanja', 'ic-phone' => 'Telepon', 'ic-mail' => 'Surat', 'ic-car' => 'Perjalanan', 'ic-music' => 'Musik',
        'ic-tooth' => 'Gigi', 'ic-note' => 'Catatan', 'ic-sun' => 'Pagi', 'ic-chart' => 'Grafik', 'wl' => 'Dompet',
        'heart' => 'Keluarga', 'leaf' => 'Daun', 'drop' => 'Tetes', 'star' => 'Bintang', 'trophy' => 'Piala', 'spark' => 'Kilau',
    ];

    /** @var array<string, string>|null pola regex per ikon, dibangun sekali */
    private static ?array $patterns = null;

    /**
     * Nama simbol ikon untuk <x-icon>, atau $fallback bila tidak ada yang cocok.
     */
    public static function for(?string $text, string $fallback = 'spark'): string
    {
        $normalized = self::normalize((string) $text);
        if ($normalized === '') {
            return $fallback;
        }

        foreach (self::patterns() as $icon => $pattern) {
            if (preg_match($pattern, $normalized) === 1) {
                return $icon;
            }
        }

        return $fallback;
    }

    /**
     * Ikon untuk tampilan: pilihan manual pengguna menang bila valid, kalau tidak dicocokkan dari judul.
     */
    public static function resolve(?string $text, string $fallback = 'spark', ?string $override = null): string
    {
        if ($override !== null && self::isValid($override)) {
            return $override;
        }

        return self::for($text, $fallback);
    }

    /** Semua nama ikon yang bisa dihasilkan (untuk whitelist dan tes). */
    public static function icons(): array
    {
        return array_keys(self::RULES);
    }

    /** Aturan kata kunci mentah, dipakai pratinjau JS di form agar hasilnya sama dengan server. */
    public static function rules(): array
    {
        return self::RULES;
    }

    /** Ikon yang boleh dipilih manual: nama simbol => label. Dipakai pemilih ikon dan validasi. */
    public static function pickable(): array
    {
        return self::PICKABLE;
    }

    public static function isValid(string $name): bool
    {
        return array_key_exists($name, self::PICKABLE) || in_array($name, self::icons(), true);
    }

    /**
     * Pemilih ikon baru aktif hanya bila kolom `icon` ada dan model Habit mengizinkan pengisiannya,
     * supaya tidak menampilkan pilihan yang tidak akan tersimpan.
     */
    public static function habitPickerAvailable(): bool
    {
        static $available = null;

        if ($available === null) {
            $model = \App\Models\Habit::class;
            $available = class_exists($model)
                && (new $model)->isFillable('icon')
                && \Illuminate\Support\Facades\Schema::hasColumn((new $model)->getTable(), 'icon');
        }

        return $available;
    }

    private static function normalize(string $text): string
    {
        $text = mb_strtolower($text, 'UTF-8');
        $text = preg_replace('/[^a-z0-9]+/u', ' ', $text) ?? '';

        return trim($text);
    }

    private static function patterns(): array
    {
        if (self::$patterns !== null) {
            return self::$patterns;
        }

        foreach (self::RULES as $icon => $keywords) {
            $parts = array_map(function (string $keyword): string {
                $quoted = preg_quote($keyword, '/');

                // Kata pendek harus utuh; kata panjang boleh berawalan (me-, mem-, ber-, ...).
                return strlen($keyword) <= 3
                    ? '(?<![a-z0-9])'.$quoted.'(?![a-z0-9])'
                    : '(?<![a-z0-9])[a-z]{0,4}'.$quoted;
            }, $keywords);

            self::$patterns[$icon] = '/'.implode('|', $parts).'/';
        }

        return self::$patterns;
    }
}
