@extends('layouts.user')

@section('title', 'Ubah kebiasaan')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.habits.index') }}" variant="ghost" icon="kembali" class="mb-3">Kembali</x-button>
        <div class="surface-card habit-form-shell mt-4 p-5 sm:p-8">
            <div class="habit-form-heading">
                <span class="habit-form-icon" data-icon-rules="{{ json_encode(\App\Support\ItemIcon::rules()) }}"><x-icon :name="\App\Support\ItemIcon::resolve($habit->title, 'hb', $habit->icon)" class="h-8 w-8" data-icon-preview /></span>
                <div><p class="k">Perbarui ritmemu</p><h1>Ubah kebiasaan</h1><p class="habit-form-subtitle">Sesuaikan jadwal dan target agar tetap realistis.</p></div>
            </div>
            @include('user.partials.habits-subnav')
            <x-error-summary :errors="$errors->messages()" title="Perubahan kebiasaan belum tersimpan. Periksa isian berikut:" />
            <form method="POST" action="{{ route('user.habits.update', $habit) }}" class="habit-form" data-dirty-guard data-icon-preview-form>
                @csrf
                @method('PUT')
                @include('user.habits.form')
                @if (\App\Support\ItemIcon::habitPickerAvailable())
                    @include('user.habits.icon-picker', ['selected' => old('icon', $habit->icon), 'title' => old('title', $habit->title)])
                @endif
                <x-form-actions :cancel-url="route('user.habits.index')" submit-label="Simpan perubahan" submit-icon="kebiasaan" loading-label="Menyimpan perubahan…" />
            </form>
        </div>
    </div>
@endsection
