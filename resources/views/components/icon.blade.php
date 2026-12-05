@props([
    'name' => null,
    'text' => null,
    'fallback' => 'spark',
    'override' => null,
    'class' => 'h-6 w-6',
])

@php
    $aliases = [
        'beranda' => 'home',
        'tugas' => 'tk',
        'kalender' => 'cl',
        'profil' => 'pr',
        'menu' => 'ui-menu',
        'kembali' => 'ui-arrow-left',
        'sebelumnya' => 'ui-arrow-left',
        'berikutnya' => 'ui-arrow-right',
        'tambah' => 'ui-plus',
        'ubah' => 'ui-edit',
        'hapus' => 'ui-trash',
        'belum-selesai' => 'ui-circle',
        'selesai' => 'ui-check',
        'cari' => 'sc',
        'filter' => 'ui-filter',
        'menu-aksi' => 'ui-more',
        'tutup' => 'ui-close',
        'lihat-password' => 'ey',
        'sembunyikan-password' => 'ui-eye-off',
        'keluar' => 'ui-logout',
        'terlambat' => 'ui-clock',
        'bentrok' => 'ui-alert',
        'galat' => 'ui-alert',
        'info' => 'ui-info',
        'kelola-akun' => 'us',
        'nonaktifkan' => 'ui-power',
        'zona-waktu' => 'cl',
        'kebiasaan' => 'hb',
        'keuangan' => 'wl',
        'target' => 'star',
        'tagihan' => 'rc',
        'utang' => 'dt',
        'notifikasi' => 'bl',
    ];

    $symbol = $text !== null || $override !== null
        ? \App\Support\ItemIcon::resolve($text, $fallback, $override)
        : ($aliases[$name] ?? $name);

    $symbols = [
        'tk', 'fl', 'hb', 'wl', 'cl', 'bl', 'home', 'bk', 'rc', 'us', 'ey', 'dt', 'sc', 'ml', 'lk', 'fp', 'pr',
        'mascot', 'mascot-frog', 'mascot-fox', 'spark',
        'heart', 'cloud', 'star', 'trophy', 'drop', 'moon', 'leaf',
        'ic-bottle', 'ic-gym', 'ic-book', 'ic-sleep', 'ic-meal', 'ic-pill', 'ic-pray', 'ic-clean', 'ic-laptop',
        'ic-cart', 'ic-phone', 'ic-mail', 'ic-car', 'ic-music', 'ic-tooth', 'ic-note', 'ic-sun', 'ic-chart', 'ic-gear',
        'ui-menu', 'ui-arrow-left', 'ui-arrow-right', 'ui-plus', 'ui-minus', 'ui-edit', 'ui-trash', 'ui-circle', 'ui-check',
        'ui-filter', 'ui-more', 'ui-close', 'ui-eye-off', 'ui-logout', 'ui-clock', 'ui-alert', 'ui-info', 'ui-power',
        'ui-repeat', 'ui-transfer',
    ];

    if (! in_array($symbol, $symbols, true)) {
        throw new InvalidArgumentException("Ikon [{$name}] tidak terdaftar.");
    }

    $viewBox = str_starts_with($symbol, 'mascot') ? '0 0 110 100' : '0 0 48 48';
    $iconClass = str_starts_with($symbol, 'ui-') ? 'ui-icon' : 'concept-icon';
@endphp

<svg {{ $attributes->class([$class, $iconClass, 'shrink-0']) }} aria-hidden="true" focusable="false" viewBox="{{ $viewBox }}">
    <use href="#{{ $symbol }}"></use>
</svg>
