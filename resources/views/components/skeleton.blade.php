@props(['width' => 'w-full', 'height' => 'h-4'])

<span aria-hidden="true" {{ $attributes->class(['block skeleton-pulse animate-pulse rounded-md bg-primary-100', $width, $height]) }}></span>
