@extends('layouts.user')

@section('title', 'Ubah tugas')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.tasks.index') }}" variant="ghost" icon="kembali" class="mb-3">Kembali</x-button>
        <div class="surface-card mt-3 p-5 sm:p-8">
            <x-form-hero eyebrow="Perbarui rencana" title="Ubah tugas" description="Rapikan detail rencanamu, lalu simpan." icon="tk" tone="violet" />
            <x-error-summary :errors="$errors->messages()" title="Perubahan belum tersimpan. Periksa isian berikut:" />
            <form method="POST" action="{{ route('user.tasks.update', $task) }}" class="space-y-5" data-dirty-guard data-offline-queue data-schedule-conflict-form data-schedule-check-url="{{ route('user.tasks.conflicts.check') }}" data-exclude-task-id="{{ $task->id }}">
                @csrf
                @method('PUT')
                <input type="hidden" name="base_updated_at" value="{{ $task->updated_at?->toIso8601String() }}">
                @include('user.tasks.form')
                <x-form-actions :cancel-url="route('user.tasks.index')" submit-label="Simpan perubahan" submit-icon="tugas" loading-label="Menyimpan perubahan…" />
            </form>
        </div>
    </div>
@endsection
