<x-form-section title="Rincian tugas" description="Tuliskan rencana dengan singkat agar mudah ditemukan dan diselesaikan." icon="tk" tone="violet">
    <x-field id="title" label="Judul tugas" help="Tulis apa yang harus dikerjakan, singkat saja." :error="$errors->first('title')" required>
        <input id="title" name="title" type="text" value="{{ old('title', $task->title ?? ($quickAdd['title'] ?? '')) }}" required maxlength="255"
            autocapitalize="sentences" enterkeyhint="next" data-validate-on-blur
            aria-invalid="{{ $errors->has('title') ? 'true' : 'false' }}"
            aria-describedby="title-help @if ($errors->has('title')) title-error @endif" class="form-control">
        <p class="mt-1 text-right text-xs text-muted" data-character-count-for="title">{{ strlen(old('title', $task->title ?? ($quickAdd['title'] ?? ''))) }}/255</p>
    </x-field>

    <x-textarea id="description" name="description" label="Catatan" help="Tambahkan detail, tautan, atau langkah-langkah (opsional)."
        :error="$errors->first('description')" :value="old('description', $task->description ?? ($quickAdd['description'] ?? ''))" rows="3" maxlength="1000" optional
        autocomplete="off" enterkeyhint="next" />

    <div class="grid gap-4 sm:grid-cols-2">
        <x-select id="category_id" label="Kategori" help="Kategori membantu mengelompokkan tugas." :error="$errors->first('category_id')" optional name="category_id">
            <option value="">{{ __('ui.money.uncategorized') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected(old('category_id', $task->category_id ?? '') == $category->id)>{{ $category->name }}</option>
            @endforeach
        </x-select>
        <x-select id="task_status_id" label="Status" help="Pilih status yang paling sesuai saat ini." :error="$errors->first('task_status_id')" optional name="task_status_id">
            <option value="">{{ __('ui.task_status.no_status') }}</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}" @selected(old('task_status_id', $task->task_status_id ?? '') == $status->id)>{{ $status->name }}</option>
            @endforeach
        </x-select>
    </div>

    <x-segmented
        name="priority"
        :label="__('ui.task.priority')"
        :options="[
            \App\Enums\TaskPriority::Low->value => \App\Enums\TaskPriority::Low->label(),
            \App\Enums\TaskPriority::Medium->value => \App\Enums\TaskPriority::Medium->label(),
            \App\Enums\TaskPriority::High->value => \App\Enums\TaskPriority::High->label(),
        ]"
        :value="old('priority', isset($task) ? $task->priority->value : \App\Enums\TaskPriority::Medium->value)"
        :error="$errors->first('priority')"
        required
    />
</x-form-section>

<x-form-section title="Waktu tugas" description="Waktu mengikuti zona waktu yang tersimpan di profil." icon="cl" tone="orange">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-datetime-quick id="starts_at" name="starts_at" label="Waktu mulai" type="datetime-local"
            :value="old('starts_at', isset($task) && $task->starts_at ? $task->starts_at->timezone(auth()->user()->timezone)->format('Y-m-d\TH:i') : ($quickAddStartsAt ?? (isset($defaultDate) && $defaultDate ? $defaultDate.'T09:00' : '')))"
            help="Pilih tanggal dan jam mulai; waktu ini juga dipakai untuk pintasan durasi."
            :error="$errors->first('starts_at')" optional
            :time-shortcuts="['08:00' => 'Pagi 08.00', '12:00' => 'Siang 12.00', '16:00' => 'Sore 16.00', '20:00' => 'Malam 20.00']"
            autocomplete="off" />
        <x-datetime-quick id="ends_at" name="ends_at" label="Waktu selesai" type="datetime-local"
            :value="isset($task) && $task->ends_at ? $task->ends_at->timezone(auth()->user()->timezone)->format('Y-m-d\TH:i') : ''"
            help="Waktu selesai harus setelah waktu mulai."
            :error="$errors->first('ends_at')" optional
            duration-start="starts_at" duration-end="ends_at" autocomplete="off" />
        <div class="sm:col-span-2">
            <x-datetime-quick id="due_date" name="due_date" :label="__('ui.agenda.due')" type="datetime-local"
                :value="old('due_date', isset($task) && $task->due_date ? $task->due_date->timezone(auth()->user()->timezone)->format('Y-m-d\TH:i') : (! empty($quickAdd['time']) ? '' : (isset($defaultDate) && $defaultDate ? $defaultDate.'T17:00' : '')))"
                help="Pilih batas waktu jika tugas perlu selesai sebelum waktu tertentu."
                :error="$errors->first('due_date')" optional autocomplete="off" />
        </div>
        <div class="sm:col-span-2">
            <x-select id="reminder_minutes_before" name="reminder_minutes_before" label="Pengingat push"
                help="Kirim notifikasi sebelum waktu mulai atau jatuh tempo tugas."
                :error="$errors->first('reminder_minutes_before')" optional>
                <option value="">Tanpa pengingat</option>
                @foreach ([0 => 'Saat waktu tiba', 15 => '15 menit sebelumnya', 30 => '30 menit sebelumnya', 60 => '1 jam sebelumnya', 1440 => '1 hari sebelumnya', 10080 => '1 minggu sebelumnya'] as $minutes => $label)
                    <option value="{{ $minutes }}" @selected((string) old('reminder_minutes_before', $task->reminder_minutes_before ?? '') === (string) $minutes)>{{ $label }}</option>
                @endforeach
            </x-select>
        </div>
    </div>
    <div id="schedule-conflict-panel" class="mt-4 hidden rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm dark:border-amber-900/50 dark:bg-amber-950/30" role="status" aria-live="polite" data-schedule-conflict-panel>
        <p class="font-semibold text-amber-900 dark:text-amber-100" data-schedule-conflict-title>Jadwal bertabrakan</p>
        <ul class="mt-2 list-disc space-y-1 ps-5 text-amber-800 dark:text-amber-200" data-schedule-conflict-list></ul>
        <div class="mt-3 hidden" data-schedule-suggestions-wrap>
            <p class="font-semibold text-amber-900 dark:text-amber-100">Slot terdekat yang tersedia:</p>
            <div class="mt-2 flex flex-wrap gap-2" data-schedule-suggestions></div>
        </div>
    </div>
</x-form-section>

<x-form-section :title="__('ui.task.recurrence.section_title')" :description="__('ui.task.recurrence.section_description')" icon="leaf" tone="mint">
    <x-segmented
        name="recurrence"
        :label="__('ui.task.recurrence.label')"
        :options="$recurrenceOptions"
        :value="old('recurrence', $task->recurrence ?? 'none')"
        :help="__('ui.task.recurrence.help')"
    />

    <div data-conditional-field data-condition-name="recurrence" data-condition-value="weekly" hidden>
        <x-day-pills name="recurrence_days" :days="$weekdays" :selected="$task->recurrence_days ?? []">
            {{ __('ui.task.recurrence.weekdays') }}
        </x-day-pills>

        @error('recurrence_days')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>

    <div data-conditional-field data-condition-name="recurrence" data-condition-except="none" hidden>
        <label for="recurrence_until" class="field-label">{{ __('ui.task.recurrence.until') }}</label>
        <input id="recurrence_until" name="recurrence_until" type="date"
            value="{{ old('recurrence_until', isset($task) && $task->recurrence_until ? $task->recurrence_until->toDateString() : '') }}"
            class="form-control">
        <p class="field-help">{{ __('ui.task.recurrence.until_help') }}</p>
        @error('recurrence_until')
            <p class="field-error" role="alert">{{ $message }}</p>
        @enderror
    </div>
</x-form-section>
