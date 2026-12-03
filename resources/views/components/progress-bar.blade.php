@props(['value', 'label', 'description' => null, 'color' => 'bg-primary-700'])

@php
    $actualPercentage = max(0, min(999, (int) round($value)));
    $percentage = min(100, $actualPercentage);
@endphp
<div {{ $attributes }}>
    <div class="mb-1 flex items-center justify-between gap-3 text-sm">
        <span class="font-medium">{{ $label }}</span>
        <span>{{ $actualPercentage }}%</span>
    </div>
    <div class="h-2.5 overflow-hidden rounded-full bg-gray-100" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}">
        <div class="h-full rounded-full {{ $color }} transition-[width]" style="width: {{ $percentage }}%"></div>
    </div>
    @if ($description)
        <p class="mt-1 text-sm text-muted">{{ $description }}</p>
    @endif
</div>
