<details class="surface-card dashboard-collapsible" data-dashboard-persist="week">
    <summary class="dashboard-collapsible-summary">
        <x-icon name="moon" class="h-7 w-7" />
        <span class="min-w-0 flex-1">
            <span class="block font-semibold">7 hari mendatang</span>
            <span class="block text-sm text-muted">Tugas yang akan datang</span>
        </span>
        <span class="dashboard-disclosure-icon" aria-hidden="true"></span>
    </summary>
    <div id="dashboard-week-content" class="dashboard-collapsible-content">
        @forelse ($upcomingTasks as $task)
            @include('user.partials.dashboard.task-row', ['task' => $task, 'timezone' => auth()->user()->timezone, 'showDate' => true, 'isOverdue' => false])
        @empty
            <div class="dashboard-inline-empty">
                <p class="font-medium">Belum ada tugas dalam 7 hari mendatang.</p>
                <p class="mt-1 text-sm text-muted">Tugas baru akan muncul di sini setelah kamu menambahkannya.</p>
                <a href="{{ route('user.tasks.create') }}" class="dashboard-action-link mt-3"><x-icon name="tambah" class="h-5 w-5" />Tambah tugas</a>
            </div>
        @endforelse
    </div>
</details>
