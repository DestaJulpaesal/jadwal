@props(['title', 'description' => null, 'eyebrow' => null])

<header {{ $attributes->merge(['class' => 'user-page-header mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="user-page-header-copy">
        @if ($eyebrow)
            <p class="text-sm font-semibold text-primary-800">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 text-muted">{{ $description }}</p>
        @endif
    </div>
    @if (trim($slot))
        <div class="flex flex-wrap gap-2">{{ $slot }}</div>
    @endif
    <span class="page-header-doodle" aria-hidden="true"><x-concept-icon name="spark" class="h-6 w-6" /></span>
</header>
