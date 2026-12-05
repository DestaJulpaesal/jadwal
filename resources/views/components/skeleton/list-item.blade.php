@props(['withIcon' => true, 'withAction' => false])

<div {{ $attributes->class(['skeleton-list-item']) }}>
    @if ($withIcon)
        <x-skeleton width="w-11" height="h-11" class="shrink-0 rounded-full bg-primary-100" />
    @endif
    <div class="min-w-0 flex-1 space-y-2">
        <x-skeleton.text-line width="w-2/3" />
        <x-skeleton.text-line width="w-1/2" height="h-3" />
    </div>
    @if ($withAction)
        <x-skeleton width="w-24" height="h-10" class="hidden rounded-full sm:block" />
    @endif
</div>
