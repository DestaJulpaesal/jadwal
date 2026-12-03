@props(['name', 'title', 'show' => false])

<x-modal :name="$name" :show="$show" maxWidth="md" focusable>
    <section {{ $attributes }} class="fixed inset-x-0 bottom-0 max-h-[85dvh] overflow-y-auto rounded-t-2xl border border-line bg-white p-5 pb-[calc(1.25rem+env(safe-area-inset-bottom))] shadow-card sm:static sm:mx-auto sm:mt-[10vh] sm:rounded-2xl sm:p-6">
        <div class="mx-auto mb-4 h-1 w-10 touch-pan-x select-none rounded-full bg-line sm:hidden" style="touch-action: pan-x" data-bottom-sheet-handle aria-hidden="true"></div>
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-semibold" data-bottom-sheet-title>{{ $title }}</h2>
            <x-button variant="ghost" icon="tutup" icon-only aria-label="Tutup" title="Tutup" x-on:click="$dispatch('close')" />
        </div>
        {{ $slot }}
    </section>
</x-modal>
