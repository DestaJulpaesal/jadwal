@extends('layouts.user')

@section('title', 'Tambah kebiasaan')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.habits.index') }}" variant="ghost" icon="kembali" class="mb-3">Kembali</x-button>
        <div class="surface-card habit-form-shell mt-4 p-5 sm:p-8">
            <div class="habit-form-heading">
                <span class="habit-form-icon" data-icon-rules="{{ json_encode(\App\Support\ItemIcon::rules()) }}"><x-icon :name="'hb'" class="h-8 w-8" data-icon-preview /></span>
                <div><p class="k">Mulai dari hal kecil</p><h1>Tambah kebiasaan</h1><p class="habit-form-subtitle">Atur ritmemu sekali, lalu cukup catat saat selesai.</p></div>
            </div>
            @include('user.partials.habits-subnav')
            <x-error-summary :errors="$errors->messages()" title="Kebiasaan belum tersimpan. Periksa isian berikut:" />
            <form method="POST" action="{{ route('user.habits.store') }}" class="habit-form" data-dirty-guard data-icon-preview-form>
                @csrf
                @include('user.habits.form')
                @if (\App\Support\ItemIcon::habitPickerAvailable())
                    @include('user.habits.icon-picker', ['selected' => old('icon'), 'title' => old('title')])
                @endif
                <x-form-actions :cancel-url="route('user.habits.index')" submit-label="Simpan kebiasaan" submit-icon="kebiasaan" loading-label="Menyimpan kebiasaan…" />
            </form>
        </div>
    </div>
@endsection
