<?php

namespace Tests\Unit;

use App\Support\ItemIcon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ItemIconTest extends TestCase
{
    #[DataProvider('titles')]
    public function test_picks_icon_from_title(string $title, string $expected): void
    {
        $this->assertSame($expected, ItemIcon::for($title));
    }

    public static function titles(): array
    {
        return [
            ['Minum air putih 2 liter', 'ic-bottle'],
            ['Meminum air', 'ic-bottle'],
            ['Minum obat', 'ic-pill'],
            ['Sikat gigi malam', 'ic-tooth'],
            ['Sarapan sehat', 'ic-meal'],
            ['Buka puasa bersama', 'ic-meal'],
            ['Baca Quran', 'ic-pray'],
            ['Membaca buku 20 halaman', 'ic-book'],
            ['Olahraga pagi', 'ic-gym'],
            ['Bangun pagi', 'ic-sun'],
            ['Tidur jam 10', 'ic-sleep'],
            ['Cuci piring', 'ic-clean'],
            ['Meeting dengan klien', 'ic-laptop'],
            ['Belanja bulanan', 'ic-cart'],
            ['Hubungi WA', 'ic-phone'],
            ['Balas email', 'ic-mail'],
            ['Servis motor', 'ic-car'],
            ['Menulis jurnal', 'ic-note'],
            ['Bayar listrik', 'rc'],
            ['Pair of shoes', 'spark'],
            ['', 'spark'],
        ];
    }

    public function test_uses_fallback_when_nothing_matches(): void
    {
        $this->assertSame('hb', ItemIcon::for('xyz', 'hb'));
        $this->assertSame('tk', ItemIcon::for(null, 'tk'));
    }

    public function test_manual_override_wins_when_valid(): void
    {
        $this->assertSame('ic-music', ItemIcon::resolve('Minum air', 'hb', 'ic-music'));
        $this->assertSame('ic-bottle', ItemIcon::resolve('Minum air', 'hb', 'bukan-ikon'));
        $this->assertSame('ic-bottle', ItemIcon::resolve('Minum air', 'hb', null));
    }

    public function test_pickable_icons_are_valid(): void
    {
        foreach (array_keys(ItemIcon::pickable()) as $name) {
            $this->assertTrue(ItemIcon::isValid($name), $name);
        }
        $this->assertFalse(ItemIcon::isValid('<script>'));
    }
}
