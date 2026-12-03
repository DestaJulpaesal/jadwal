@props(['name', 'class' => 'h-6 w-6'])

@php
    $symbols = [
        'tk', 'fl', 'wl', 'cl', 'bl', 'home', 'bk', 'rc', 'us', 'ey', 'dt', 'sc', 'ml', 'lk', 'fp', 'pr',
        'mascot', 'mascot-frog', 'mascot-fox', 'spark',
        'heart', 'cloud', 'star', 'trophy', 'drop', 'moon', 'leaf',
    ];

    if (! in_array($name, $symbols, true)) {
        throw new InvalidArgumentException("Ikon konsep [{$name}] tidak terdaftar.");
    }

    $viewBox = str_starts_with($name, 'mascot') ? '0 0 110 100' : '0 0 48 48';
@endphp

<svg {{ $attributes->class([$class, 'concept-icon']) }} aria-hidden="true" focusable="false" viewBox="{{ $viewBox }}">
    <use href="#{{ $name }}"></use>
</svg>
