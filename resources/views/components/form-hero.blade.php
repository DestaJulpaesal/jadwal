@props(['title', 'eyebrow' => null, 'description' => null, 'icon' => 'tk', 'tone' => 'violet', 'mascot' => 'mascot'])

<header {{ $attributes->class(['form-hero', 'tone-'.$tone]) }}>
    <span class="form-hero-badge" aria-hidden="true"><x-concept-icon :name="$icon" class="h-8 w-8" /></span>
    <div class="form-hero-copy">
        @if ($eyebrow)
            <p class="form-hero-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1>{{ $title }}</h1>
        @if ($description)
            <p class="form-hero-desc">{{ $description }}</p>
        @endif
    </div>
    <div class="form-hero-art" aria-hidden="true">
        <x-concept-icon :name="$mascot" class="form-hero-mascot" />
        <x-concept-icon name="spark" class="form-hero-spark form-hero-spark--a" />
        <x-concept-icon name="star" class="form-hero-spark form-hero-spark--b" />
    </div>
</header>
