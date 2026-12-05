@php
    $startsAt = $task->starts_at?->timezone($timezone);
    $endsAt = $task->ends_at?->timezone($timezone);
    $dueDate = $task->due_date?->timezone($timezone);
@endphp

<article class="concept-item flex-col items-start sm:flex-row sm:items-center">
    <span class="cute-row-icon {{ $isOverdue ? 'tone-pink' : ($showDate ? 'tone-sky' : 'tone-mint') }}">
        <x-icon :text="$task->title" fallback="tk" class="h-6 w-6" />
    </span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-2">
            <h4 class="break-words font-semibold">{{ $task->title }}</h4>
            @if ($isOverdue)
                <span class="inline-flex items-center gap-1 text-sm font-semibold text-danger"><x-icon name="terlambat" class="h-4 w-4" />Terlambat</span>
            @endif
            <x-task-priority-badge :priority="$task->priority" />
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
            @if ($task->category)
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $task->category->displayColor() }}" aria-hidden="true"></span>{{ $task->category->name }}</span>
            @else
                <span>{{ __('ui.money.uncategorized') }}</span>
            @endif
            <span>{{ $task->status->name ?? __('ui.task_status.no_status') }}</span>
            <span>
                @if ($showDate)
                    {{ ($startsAt ?? $dueDate)?->translatedFormat('j M Y') }}
                    @if ($startsAt)
                        · {{ $startsAt->format('H:i') }}@if ($endsAt)–{{ $endsAt->format('H:i') }}@endif
                    @elseif ($dueDate)
                        · {{ __('ui.agenda.due') }} {{ $dueDate->format('H:i') }}
                    @endif
                @elseif ($startsAt)
                    {{ $startsAt->format('H:i') }}@if ($endsAt)–{{ $endsAt->format('H:i') }}@endif
                @elseif ($dueDate)
                    {{ __('ui.agenda.due') }} {{ $dueDate->format('H:i') }}
                @endif
            </span>
        </div>
    </div>
    <x-task-actions :task="$task" />
</article>
