@extends('layouts.user')

@section('title', 'Tambah tugas')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.tasks.index') }}" variant="ghost" icon="kembali" class="mb-3">Kembali</x-button>
        <div class="surface-card mt-3 p-5 sm:p-8">
            <x-form-hero eyebrow="Rencana baru" title="Tambah tugas" description="Tambahkan detail yang membantumu mengingat rencana ini." icon="tk" tone="violet" />
            <x-error-summary :errors="$errors->messages()" title="Tugas belum tersimpan. Periksa isian berikut:" />
            <form method="POST" action="{{ route('user.tasks.store') }}" class="space-y-5" data-dirty-guard data-offline-queue data-schedule-conflict-form data-schedule-check-url="{{ route('user.tasks.conflicts.check') }}">
                @csrf
                @include('user.tasks.form')
                <x-form-actions :cancel-url="route('user.tasks.index')" submit-label="Simpan tugas" submit-icon="tugas" loading-label="Menyimpan tugas…" />
            </form>
        </div>
    </div>
@endsection
