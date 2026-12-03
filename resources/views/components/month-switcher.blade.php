@props(['month', 'route', 'query' => [], 'currentMonth' => null])

@php
    $monthRange = \App\Support\MonthRange::fromString($month);
    $currentMonth ??= now(auth()->user()->timezone)->format('Y-m');
    $previousMonth = $monthRange->previous()->key();
    $nextMonth = $monthRange->next()->key();
@endphp

<nav class="flex flex-wrap items-center gap-2" aria-label="Navigasi bulan">
    <x-button :href="route($route, array_merge($query, ['month' => $previousMonth]))" variant="secondary" class="min-h-11 min-w-11 px-3" aria-label="Bulan sebelumnya">
        <span aria-hidden="true">‹</span><span class="sr-only">Bulan sebelumnya</span>
    </x-button>
    <span class="min-w-32 text-center font-semibold" aria-live="polite">{{ $monthRange->start->translatedFormat('F Y') }}</span>
    <x-button :href="route($route, array_merge($query, ['month' => $nextMonth]))" variant="secondary" class="min-h-11 min-w-11 px-3" aria-label="Bulan berikutnya">
        <span aria-hidden="true">›</span><span class="sr-only">Bulan berikutnya</span>
    </x-button>
    @if ($month === $currentMonth)
        <x-button type="button" variant="secondary" class="min-h-11" disabled>Bulan ini</x-button>
    @else
        <x-button :href="route($route, array_merge($query, ['month' => $currentMonth]))" variant="secondary" class="min-h-11">Bulan ini</x-button>
    @endif
</nav>
