@props(['title', 'description', 'actionUrl' => null, 'actionLabel' => null, 'mascot' => 'mascot'])

<div {{ $attributes->class(['cute-empty px-5 py-10 text-center sm:px-8']) }}>
    <div class="cute-empty-art" aria-hidden="true">
        <span class="cute-empty-blob"></span>
        <x-concept-icon :name="$mascot" class="cute-empty-mascot" />
        <x-concept-icon name="spark" class="cute-empty-spark cute-empty-spark--a" />
        <x-concept-icon name="star" class="cute-empty-spark cute-empty-spark--b" />
        @if (isset($icon))
            <span class="cute-empty-badge">{{ $icon }}</span>
        @endif
    </div>
    <h2 class="cute-empty-title text-lg font-semibold">{{ $title }}</h2>
    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-muted">{{ $description }}</p>
    @if ($actionUrl && $actionLabel)
        <x-button href="{{ $actionUrl }}" variant="primary" class="mt-5">{{ $actionLabel }}</x-button>
    @endif
    {{ $slot }}
</div>
