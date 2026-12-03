@props(['label', 'title', 'message', 'action', 'method' => 'DELETE', 'tone' => 'danger', 'icon' => 'hapus'])

<x-button
    type="button"
    :variant="$tone"
    :icon="$icon"
    data-shared-confirm-trigger
    data-shared-action="{{ json_encode([
        'type' => 'confirm',
        'label' => $label,
        'title' => $title,
        'message' => $message,
        'action' => $action,
        'method' => $method,
        'tone' => $tone,
        'icon' => $icon,
    ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) }}"
    data-shared-icon-prefix="{{ asset('icons/sprite.svg#icon-') }}"
    {{ $attributes }}
>
    {{ $label }}
</x-button>

