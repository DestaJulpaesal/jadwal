@extends('layouts.user')

@section('title', 'Sampah tugas')

@section('content')
    <div class="mx-auto max-w-6xl">
        <x-page-header class="mb-5" eyebrow="Pemulihan tugas" title="Sampah" description="Tugas yang dihapus disimpan selama 30 hari sebelum dihapus permanen.">
            <x-button href="{{ route('user.tasks.index') }}" variant="secondary" icon="kembali" class="min-h-11">Kembali ke tugas</x-button>
        </x-page-header>

        <section class="surface-card overflow-hidden" aria-label="Tugas yang dihapus">
            @if ($tasks->isEmpty())
                <div class="px-5 py-12 text-center sm:px-8">
                    <span class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-primary-50 text-primary-800"><x-icon name="tk" class="h-7 w-7" /></span>
                    <h2 class="text-lg font-semibold">Sampah tugas kosong</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-6 text-muted">Tugas yang kamu hapus akan muncul di sini dan bisa dipulihkan sebelum masa simpannya berakhir.</p>
                </div>
            @else
                <ul class="grid gap-3 p-3 sm:p-4">
                    @foreach ($tasks as $task)
                        <li class="flex flex-col gap-3 rounded-xl border border-line bg-surface p-3 sm:flex-row sm:items-center sm:justify-between sm:p-4">
                            <div class="min-w-0">
                                <h2 class="break-words font-semibold">{{ $task->title }}</h2>
                                @if ($task->description)
                                    <p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-muted">{{ $task->description }}</p>
                                @endif
                                <p class="mt-2 text-sm text-muted">
                                    Dihapus {{ $task->deleted_at->timezone(auth()->user()->timezone)->translatedFormat('j M Y, H:i') }}
                                    · Disimpan sampai {{ $task->deleted_at->copy()->addDays(30)->timezone(auth()->user()->timezone)->translatedFormat('j M Y') }}
                                </p>
                            </div>
                            <form method="POST" action="{{ route('user.tasks.restore', ['task' => $task->id, 'from' => 'trash']) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" icon="kembali" class="min-h-11 w-full sm:w-auto">Pulihkan</x-button>
                            </form>
                        </li>
                    @endforeach
                </ul>
                <div class="border-t border-line px-4 py-4 sm:px-5">{{ $tasks->links() }}</div>
            @endif
        </section>
    </div>
@endsection
