@if (($showOverdue && $overdueTasks->isNotEmpty()) || $attentionItems->isNotEmpty())
    <ul>
@endif

@if ($showOverdue)
    @foreach ($overdueTasks as $task)
        <li class="concept-item flex-wrap">
            <span class="cute-row-icon tone-pink"><x-icon :text="$task->title" fallback="bl" class="h-6 w-6" /></span>
            <span class="min-w-0 flex-1 break-words"><b>{{ $task->title }}</b><span class="block text-sm">Tugas terlambat</span></span>
            <a href="{{ route('user.tasks.edit', $task) }}" class="dashboard-action dashboard-action-secondary">Atur tugas</a>
        </li>
    @endforeach
@endif

@foreach ($attentionItems as $item)
    <li class="concept-item flex-wrap">
        <span class="cute-row-icon tone-sun"><x-icon name="notifikasi" class="h-6 w-6" /></span>
        <span class="min-w-0 flex-1 break-words"><b>{{ $item['title'] }}</b><span class="block text-sm">{{ $item['status'] }}</span></span>
        <a href="{{ $item['url'] }}" class="dashboard-action dashboard-action-secondary">Lihat detail</a>
    </li>
@endforeach

@if (($showOverdue && $overdueTasks->isNotEmpty()) || $attentionItems->isNotEmpty())
    </ul>
@endif

@if ((! $showOverdue || $overdueTasks->isEmpty()) && $attentionItems->isEmpty())
    <p class="dashboard-inline-empty">Tidak ada yang perlu dikejar sekarang.</p>
@endif
