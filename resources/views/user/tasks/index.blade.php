@extends('layouts.user')

@section('title', 'Tugas')

@section('content')
    <div class="mx-auto max-w-6xl">
        <x-page-header class="mb-5" eyebrow="Ruang kerja pribadi" title="Daftar tugas" description="Fokus pada yang harus dikerjakan sekarang.">
            @if ($deletedTaskCount > 0)
                <x-button href="{{ route('user.tasks.trash') }}" variant="secondary" class="min-h-11">
                    Sampah <span class="ml-1 rounded-full bg-surface px-2 py-0.5 text-sm">{{ $deletedTaskCount }}</span>
                </x-button>
            @endif
            <x-button href="{{ route('user.tasks.create') }}" variant="primary" class="min-h-11 md:inline-flex"><x-icon name="tk" class="h-5 w-5" />Tambah tugas</x-button>
        </x-page-header>

        @if (session('schedule_conflicts'))
            <x-alert type="warning" class="mb-5">
                <p class="font-semibold">Perhatian: jadwal berhasil disimpan, tetapi bertabrakan dengan:</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach (session('schedule_conflicts') as $conflict)
                        <li>{{ $conflict['title'] }} ({{ $conflict['starts_at'] }}–{{ $conflict['ends_at'] }})</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <nav class="mb-4 overflow-x-auto" aria-label="Filter cepat tugas">
            <div class="flex min-w-max gap-2">
                <x-button href="{{ route('user.tasks.index') }}" variant="{{ ! request()->hasAny(['due', 'schedule', 'status_id', 'search', 'category_id', 'priority']) ? 'primary' : 'secondary' }}" class="min-h-11">Semua {{ $taskCounts['all'] }}</x-button>
                <x-button href="{{ route('user.tasks.index', ['due' => 'today']) }}" variant="{{ ($filters['due'] ?? '') === 'today' ? 'primary' : 'secondary' }}" class="min-h-11">Hari ini {{ $taskCounts['today'] }}</x-button>
                <x-button href="{{ route('user.tasks.index', ['due' => 'upcoming']) }}" variant="{{ ($filters['due'] ?? '') === 'upcoming' ? 'primary' : 'secondary' }}" class="min-h-11">Akan datang {{ $taskCounts['upcoming'] }}</x-button>
                <x-button href="{{ route('user.tasks.index', ['due' => 'overdue']) }}" variant="{{ ($filters['due'] ?? '') === 'overdue' ? 'primary' : 'secondary' }}" class="min-h-11">Terlambat {{ $taskCounts['overdue'] }}</x-button>
                @if ($completedStatus)
                    <x-button href="{{ route('user.tasks.index', ['status_id' => $completedStatus->id]) }}" variant="{{ (string) ($filters['status_id'] ?? '') === (string) $completedStatus->id ? 'primary' : 'secondary' }}" class="min-h-11">Selesai {{ $taskCounts['completed'] }}</x-button>
                @endif
            </div>
        </nav>

        <details class="surface-card mb-4" @if (request()->hasAny(['search', 'status_id', 'due', 'schedule', 'category_id', 'priority', 'sort'])) open @endif>
            <summary class="flex min-h-12 cursor-pointer items-center justify-between gap-3 px-4 py-3 font-semibold">
                <span class="inline-flex items-center gap-2"><x-icon name="sc" class="h-5 w-5" />Cari & filter</span>
                <span class="text-sm font-normal text-muted">{{ request()->hasAny(['search', 'status_id', 'due', 'category_id', 'priority', 'sort']) ? 'Filter aktif' : 'Judul, status, jadwal, kategori, prioritas' }}</span>
            </summary>
            <form method="GET" action="{{ route('user.tasks.index') }}" class="grid gap-4 border-t border-line p-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="search" class="field-label">Cari tugas</label>
                    <input id="search" name="search" value="{{ $filters['search'] ?? '' }}" type="search" autocomplete="off" placeholder="Judul atau catatan" class="form-control">
                </div>
                <div>
                    <label for="status_id" class="field-label">Status</label>
                    <select id="status_id" name="status_id" class="form-control">
                        <option value="">Semua status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}" @selected((string) ($filters['status_id'] ?? '') === (string) $status->id)>{{ $status->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="due" class="field-label">Waktu tugas</label>
                    <select id="due" name="due" class="form-control">
                        <option value="">Semua jadwal</option>
                        <option value="today" @selected(($filters['due'] ?? '') === 'today')>Hari ini</option>
                        <option value="upcoming" @selected(($filters['due'] ?? '') === 'upcoming')>Akan datang</option>
                        <option value="overdue" @selected(($filters['due'] ?? '') === 'overdue')>{{ __('ui.agenda.overdue') }}</option>
                        <option value="none" @selected(($filters['due'] ?? '') === 'none')>Tanpa tenggat</option>
                    </select>
                </div>
                <div>
                    <label for="schedule" class="field-label">Penjadwalan</label>
                    <select id="schedule" name="schedule" class="form-control">
                        <option value="">Semua tugas</option>
                        <option value="unscheduled" @selected(($filters['schedule'] ?? '') === 'unscheduled')>Belum dijadwalkan</option>
                    </select>
                </div>
                <div>
                    <label for="category_id" class="field-label">{{ __('ui.task.filters.category') }}</label>
                    <select id="category_id" name="category_id" class="form-control">
                        <option value="">{{ __('ui.task.filters.all_categories') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) ($filters['category_id'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="priority" class="field-label">{{ __('ui.task.priority') }}</label>
                    <select id="priority" name="priority" class="form-control">
                        <option value="">{{ __('ui.task.filters.all_priorities') }}</option>
                        @foreach (\App\Enums\TaskPriority::cases() as $priority)
                            <option value="{{ $priority->value }}" @selected(($filters['priority'] ?? '') === $priority->value)>{{ $priority->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort" class="field-label">{{ __('ui.task.filters.sort') }}</label>
                    <select id="sort" name="sort" class="form-control">
                        <option value="due" @selected(($filters['sort'] ?? 'due') === 'due')>{{ __('ui.task.filters.sort_due') }}</option>
                        <option value="created" @selected(($filters['sort'] ?? '') === 'created')>{{ __('ui.task.filters.sort_created') }}</option>
                        <option value="title" @selected(($filters['sort'] ?? '') === 'title')>{{ __('ui.task.filters.sort_title') }}</option>
                        <option value="priority" @selected(($filters['sort'] ?? '') === 'priority')>{{ __('ui.task.filters.sort_priority') }}</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <x-button type="submit" variant="primary" class="min-h-11 flex-1">Terapkan</x-button>
                    <x-button href="{{ route('user.tasks.index') }}" variant="secondary" class="min-h-11 flex-1">Reset</x-button>
                </div>
            </form>
        </details>

        <div class="surface-card sticky bottom-4 z-20 mb-5 flex flex-wrap items-end gap-3 p-4" data-bulk-actions hidden>
            <form id="bulk-task-form" method="POST" action="{{ route('user.tasks.bulk') }}" class="flex flex-wrap items-end gap-3" x-data="{ action: 'complete' }">
                @csrf
                @method('PATCH')
                <div>
                    <label for="bulk-action" class="field-label">{{ __('ui.task.bulk.action') }}</label>
                    <select id="bulk-action" name="action" class="form-control" x-model="action">
                        <option value="complete">{{ __('ui.task.bulk.complete') }}</option>
                        <option value="status">{{ __('ui.task.bulk.change_status') }}</option>
                    </select>
                </div>
                <div x-show="action === 'status'" x-cloak>
                    <label for="bulk-status" class="field-label">{{ __('ui.task.bulk.new_status') }}</label>
                    <select id="bulk-status" name="task_status_id" class="form-control">
                        <option value="">{{ __('ui.task.bulk.choose_status') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}">{{ $status->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-button type="submit" variant="secondary" disabled data-bulk-action-submit>{{ __('ui.task.bulk.apply') }}</x-button>
                <span class="text-sm text-muted" aria-live="polite" data-bulk-selected-count
                    data-selected-count-template="{{ __('ui.task.bulk.selected_count', ['count' => ':count']) }}">
                    {{ __('ui.task.bulk.selected_count', ['count' => 0]) }}
                </span>
            </form>
            <form id="bulk-delete-form" method="POST" action="{{ route('user.tasks.bulk') }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="action" value="delete">
                <x-button type="submit" variant="danger" disabled data-bulk-delete-submit loading-text="Menghapus...">
                    {{ __('ui.task.bulk.delete_selected') }}
                </x-button>
            </form>
        </div>

        <section class="surface-card overflow-hidden">
            @if ($tasks->isEmpty())
                <div class="px-5 py-12 text-center sm:px-8">
                    <span class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-primary-50 text-primary-800"><x-icon name="tk" class="h-7 w-7" /></span>
                    <h2 class="text-lg font-semibold">{{ request()->hasAny(['search', 'status_id', 'due', 'schedule', 'category_id', 'priority']) ? 'Tidak ada tugas yang cocok.' : 'Belum ada tugas.' }}</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-muted">{{ request()->hasAny(['search', 'status_id', 'due', 'schedule', 'category_id', 'priority']) ? 'Coba ubah kata pencarian atau filter, atau tampilkan semua tugas.' : 'Tambahkan tugas pertamamu agar rencana mudah diingat dan diatur.' }}</p>
                    <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
                        @if (request()->hasAny(['search', 'status_id', 'due', 'schedule', 'category_id', 'priority']))
                            <x-button href="{{ route('user.tasks.index') }}" variant="secondary">Tampilkan semua tugas</x-button>
                        @endif
                        <x-button href="{{ route('user.tasks.create') }}" variant="primary">Tambah tugas</x-button>
                    </div>
                </div>
            @else
                <div class="border-b border-line px-4 py-3">
                    <label class="inline-flex min-h-11 cursor-pointer items-center gap-3 font-medium">
                        <input type="checkbox" data-bulk-select-all aria-label="Pilih semua tugas di halaman ini"
                            class="h-5 w-5 rounded border-line text-primary-700 focus:ring-primary-700">
                        <span>Pilih semua tugas di halaman ini</span>
                    </label>
                </div>
                <ul class="grid gap-3 p-3 sm:p-4">
                    @foreach ($tasks as $task)
                        @php
                            $startsAt = $task->starts_at?->timezone(auth()->user()->timezone);
                            $endsAt = $task->ends_at?->timezone(auth()->user()->timezone);
                            $dueDate = $task->due_date?->timezone(auth()->user()->timezone);
                            $isComplete = (bool) $task->status?->is_completed;
                        @endphp
                        <li @class([
                            'flex flex-col gap-3 rounded-xl border border-line bg-surface p-3 sm:p-4 lg:flex-row lg:items-center lg:justify-between',
                        ])>
                            <div class="flex min-w-0 items-start gap-3">
                                <label class="inline-flex min-h-11 min-w-11 cursor-pointer items-center justify-center">
                                    <input type="checkbox" value="{{ $task->id }}" data-bulk-task-checkbox
                                        aria-label="{{ __('ui.task.bulk.select_task', ['title' => $task->title]) }}"
                                        class="h-5 w-5 rounded border-line text-primary-700 focus:ring-primary-700">
                                    <span class="sr-only">{{ __('ui.task.bulk.select_task', ['title' => $task->title]) }}</span>
                                </label>
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-info-soft text-info" aria-hidden="true">
                                    <x-icon name="tugas" class="h-5 w-5" />
                                </span>
                                <div class="min-w-0">
                                    <h2 @class(['break-words font-semibold', 'line-through text-muted' => $isComplete])>{{ $task->title }}</h2>
                                    <div class="mt-1 flex flex-wrap gap-2">
                                        <x-task-priority-badge :priority="$task->priority" />
                                        @if ($isComplete)
                                            <span class="inline-flex min-h-8 items-center rounded-full bg-success-soft px-2.5 py-1 text-xs font-semibold text-success">
                                                <x-icon name="selesai" class="mr-1 h-4 w-4" />Selesai
                                            </span>
                                        @endif
                                    </div>
                                    @if ($task->description)
                                        <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-muted">{{ $task->description }}</p>
                                    @endif
                                    <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                                    @if ($task->recurrence !== 'none')
                                        <span class="inline-flex items-center gap-1" aria-label="{{ __('ui.task.recurrence.label') }}">
                                            <x-icon name="ui-repeat" class="h-4 w-4" />
                                            {{ __('ui.task.recurrence.label') }}
                                        </span>
                                    @endif
                                    @if ($task->category)
                                        <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full" style="background-color: {{ $task->category->displayColor() }}" aria-hidden="true"></span>{{ $task->category->name }}</span>
                                    @else
                                        <span>{{ __('ui.money.uncategorized') }}</span>
                                    @endif
                                    @unless ($isComplete)
                                        <span class="rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-ink">{{ $task->status->name ?? __('ui.task_status.no_status') }}</span>
                                    @endunless
                                    <span>
                                        @if ($startsAt)
                                            {{ $startsAt->translatedFormat('j M Y') }} · {{ $startsAt->format('H:i') }}@if ($endsAt)–{{ $endsAt->format('H:i') }}@endif
                                        @elseif ($dueDate)
                                            {{ __('ui.agenda.due') }} {{ $dueDate->translatedFormat('j M Y, H:i') }}
                                        @else
                                            Tanpa tenggat
                                        @endif
                                    </span>
                                </div>
                                </div>
                            </div>
                            <x-task-actions :task="$task" show-delete shared />
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="border-t border-line px-4 py-4 sm:px-5">{{ $tasks->links() }}</div>
        </section>
    </div>
@endsection
