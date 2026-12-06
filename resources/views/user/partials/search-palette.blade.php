<x-bottom-sheet name="global-search" title="Cari di semua data" class="search-palette" data-search-palette data-search-url="{{ route('user.search') }}">
    <form method="GET" action="{{ route('user.search') }}" role="search" data-search-form>
        <label for="quick-search-query" class="sr-only">Cari tugas, kebiasaan, uang, tagihan, utang-piutang, dan target</label>
        <div class="flex gap-2">
            <input
                id="quick-search-query"
                name="q"
                type="search"
                maxlength="100"
                autocomplete="off"
                value="{{ request('q') }}"
                placeholder="Ketik untuk mencari..."
                class="form-control min-h-11 flex-1"
                data-modal-autofocus
                data-search-input
                aria-controls="quick-search-results"
                aria-autocomplete="list"
            >
            <x-button type="submit" variant="primary" icon="cari" aria-label="Lihat semua hasil pencarian" title="Lihat semua hasil pencarian" />
        </div>
        <p class="mt-2 text-xs text-muted">Pintasan: <kbd>/</kbd> atau <kbd>Ctrl</kbd> + <kbd>K</kbd> · <kbd>Esc</kbd> untuk menutup</p>
    </form>

    <div class="mt-4 max-h-[50dvh] overflow-y-auto" data-search-results-container>
        <div data-search-loading hidden aria-hidden="true" class="space-y-3">
            <x-skeleton.list-item />
            <x-skeleton.list-item />
            <x-skeleton.list-item />
        </div>
        <p data-search-status role="status" aria-live="polite" class="py-4 text-center text-sm text-muted">Ketik minimal satu karakter untuk mencari.</p>
        <div id="quick-search-results" role="listbox" aria-label="Hasil pencarian" class="divide-y divide-line"></div>
    </div>
</x-bottom-sheet>
