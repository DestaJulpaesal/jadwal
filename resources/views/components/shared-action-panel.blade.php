<x-bottom-sheet name="shared-actions" title="Aksi" data-shared-action-sheet>
    <div class="space-y-3" data-shared-action-list></div>
</x-bottom-sheet>

<x-modal name="shared-action-confirm" focusable>
    <section class="p-5 sm:p-6">
        <h2 id="shared-action-confirm-title" class="text-lg font-semibold" data-shared-confirm-title></h2>
        <p class="mt-2 text-sm leading-6 text-muted" data-shared-confirm-message></p>
        <div class="mt-6 flex flex-col-reverse justify-end gap-2 sm:flex-row">
            <x-button type="button" variant="secondary" x-on:click="$dispatch('close')">Batal</x-button>
            <form method="POST" data-shared-confirm-form>
                @csrf
                <input type="hidden" name="_method" value="DELETE" data-shared-confirm-method>
                <x-button type="submit" variant="danger" data-shared-confirm-submit></x-button>
            </form>
        </div>
    </section>
</x-modal>
