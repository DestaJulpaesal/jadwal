@props(['priority'])

@php($tone = match ($priority->value) {
    'high' => 'bg-danger-soft text-danger',
    'low' => 'bg-info-soft text-info',
    default => 'bg-warning-soft text-warning',
})

<span {{ $attributes->class(['inline-flex min-h-8 items-center rounded-full px-2.5 py-1 text-xs font-semibold', $tone]) }}
    aria-label="{{ __('ui.task.priority') }}: {{ $priority->label() }}">
    {{ __('ui.task.priority') }}: {{ $priority->label() }}
</span>
