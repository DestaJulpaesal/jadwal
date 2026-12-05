@php
    $selected = (string) ($selected ?? '');
    $auto = \App\Support\ItemIcon::for($title ?? '', 'hb');
@endphp

<fieldset class="icon-picker">
    <legend class="icon-picker-legend">Ikon <span>Otomatis dari judul, atau pilih sendiri.</span></legend>
    <div class="icon-picker-grid">
        <label class="icon-picker-option">
            <input type="radio" name="icon" value="" @checked($selected === '' || ! array_key_exists($selected, \App\Support\ItemIcon::pickable()))>
            <span class="icon-picker-tile">
                <x-icon :name="$auto" class="h-7 w-7" data-icon-auto />
                <small>Otomatis</small>
            </span>
        </label>
        @foreach (\App\Support\ItemIcon::pickable() as $name => $label)
            <label class="icon-picker-option">
                <input type="radio" name="icon" value="{{ $name }}" @checked($selected === $name)>
                <span class="icon-picker-tile">
                    <x-icon :name="$name" class="h-7 w-7" />
                    <small>{{ $label }}</small>
                </span>
            </label>
        @endforeach
    </div>
</fieldset>
