@props(['title', 'actions'])

<x-button
    type="button"
    variant="secondary"
    icon="menu-aksi"
    data-shared-action-trigger
    data-shared-actions-title="{{ $title }}"
    data-shared-actions="{{ json_encode($actions, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) }}"
    data-shared-icon-prefix="{{ asset('icons/sprite.svg#icon-') }}"
    {{ $attributes }}
>
    Aksi
</x-button>

@once
    <x-shared-action-panel />
@endonce
