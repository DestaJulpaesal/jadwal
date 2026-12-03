@props(['name', 'days', 'selected' => []])

@php
    $previousDays = old($name, $selected);
    $selectedDays = is_array($previousDays) ? array_map('strval', $previousDays) : [];
@endphp

<fieldset class="space-y-2">
    <legend class="field-label">{{ $slot }}</legend>
    <div class="flex flex-wrap gap-2">
        @foreach ($days as $value => $label)
            <label class="day-pill inline-flex min-h-11 cursor-pointer items-center justify-center">
                <input class="peer sr-only" type="checkbox" name="{{ $name }}[]" value="{{ $value }}" @checked(in_array((string) $value, $selectedDays, true))>
                <span class="day-pill-face flex h-11 min-w-11 items-center justify-center rounded-full px-3 text-sm font-bold">{{ $label }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
