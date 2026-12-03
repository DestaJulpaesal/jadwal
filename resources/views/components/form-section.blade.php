@props(['title', 'description' => null, 'icon' => null, 'tone' => 'violet'])

<fieldset {{ $attributes->class(['form-card', 'tone-'.$tone]) }}>
    <legend class="sr-only">{{ $title }}</legend>
    <div class="form-card-head" aria-hidden="true">
        <span class="form-card-badge">
            @if ($icon)
                <x-concept-icon :name="$icon" class="h-6 w-6" />
            @else
                <span class="form-card-step"></span>
            @endif
        </span>
        <div class="min-w-0">
            <p class="form-card-title">{{ $title }}</p>
            @if ($description)
                <p class="form-card-desc">{{ $description }}</p>
            @endif
        </div>
    </div>
    <div class="form-card-body space-y-4">
        {{ $slot }}
    </div>
</fieldset>
