<div class="navigation-skeleton" data-navigation-skeleton-screen aria-hidden="true">
    <div class="navigation-skeleton-content" data-skeleton-for="dashboard">
        <x-skeleton.card class="skeleton-card--hero">
            <x-skeleton.text-line width="w-1/3" height="h-4" />
            <x-skeleton.text-line width="w-2/3" height="h-8" class="mt-3" />
            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
                <x-skeleton width="w-full" height="h-20" class="rounded-xl" />
                <x-skeleton width="w-full" height="h-20" class="rounded-xl" />
                <x-skeleton width="w-full" height="h-20" class="col-span-2 rounded-xl sm:col-span-1" />
            </div>
        </x-skeleton.card>
        <div class="mt-5 grid gap-5 lg:grid-cols-2">
            <x-skeleton.card><x-skeleton.text-line width="w-1/2" height="h-5" /><x-skeleton.list-item class="mt-4" /><x-skeleton.list-item class="mt-2" /></x-skeleton.card>
            <x-skeleton.card><x-skeleton.text-line width="w-1/2" height="h-5" /><x-skeleton.list-item class="mt-4" /><x-skeleton.list-item class="mt-2" /></x-skeleton.card>
        </div>
    </div>

    <div class="navigation-skeleton-content" data-skeleton-for="tasks">
        <x-skeleton.text-line width="w-1/3" height="h-8" class="mb-5" />
        <x-skeleton.card>
            <div class="flex flex-wrap gap-2"><x-skeleton width="w-20" height="h-11" class="rounded-full" /><x-skeleton width="w-24" height="h-11" class="rounded-full" /><x-skeleton width="w-24" height="h-11" class="rounded-full" /></div>
        </x-skeleton.card>
        <x-skeleton.card class="mt-4">
            <x-skeleton.list-item with-action />
            <x-skeleton.list-item with-action class="mt-3 border-t border-line pt-3" />
            <x-skeleton.list-item with-action class="mt-3 border-t border-line pt-3" />
        </x-skeleton.card>
    </div>

    <div class="navigation-skeleton-content" data-skeleton-for="habits">
        <x-skeleton.card class="skeleton-card--hero">
            <x-skeleton.text-line width="w-1/3" height="h-4" />
            <x-skeleton.text-line width="w-1/2" height="h-8" class="mt-3" />
        </x-skeleton.card>
        <x-skeleton.card class="mt-4">
            <x-skeleton.list-item with-action />
            <x-skeleton.list-item with-action class="mt-3 border-t border-line pt-3" />
            <x-skeleton.list-item with-action class="mt-3 border-t border-line pt-3" />
        </x-skeleton.card>
    </div>

    <div class="navigation-skeleton-content" data-skeleton-for="money">
        <x-skeleton.text-line width="w-1/3" height="h-8" class="mb-5" />
        <div class="mb-4 grid gap-3 sm:grid-cols-3">
            <x-skeleton.card><x-skeleton.text-line width="w-1/2" /><x-skeleton.text-line width="w-2/3" height="h-6" class="mt-3" /></x-skeleton.card>
            <x-skeleton.card><x-skeleton.text-line width="w-1/2" /><x-skeleton.text-line width="w-2/3" height="h-6" class="mt-3" /></x-skeleton.card>
            <x-skeleton.card><x-skeleton.text-line width="w-1/2" /><x-skeleton.text-line width="w-2/3" height="h-6" class="mt-3" /></x-skeleton.card>
        </div>
        <x-skeleton.card>
            <x-skeleton.list-item with-action />
            <x-skeleton.list-item with-action class="mt-3 border-t border-line pt-3" />
            <x-skeleton.list-item with-action class="mt-3 border-t border-line pt-3" />
        </x-skeleton.card>
    </div>

    <div class="navigation-skeleton-content" data-skeleton-for="search">
        <x-skeleton.text-line width="w-1/3" height="h-8" class="mb-5" />
        @foreach (range(1, 2) as $section)
            <x-skeleton.card class="mb-4">
                <x-skeleton.text-line width="w-1/4" height="h-5" />
                <x-skeleton.list-item class="mt-3 border-t border-line pt-3" />
                <x-skeleton.list-item class="mt-3 border-t border-line pt-3" />
            </x-skeleton.card>
        @endforeach
    </div>

    <div class="navigation-skeleton-content" data-skeleton-for="generic">
        <x-skeleton.text-line width="w-1/3" height="h-8" class="mb-5" />
        <x-skeleton.card>
            <x-skeleton.list-item />
            <x-skeleton.list-item class="mt-3 border-t border-line pt-3" />
            <x-skeleton.list-item class="mt-3 border-t border-line pt-3" />
        </x-skeleton.card>
    </div>
</div>
