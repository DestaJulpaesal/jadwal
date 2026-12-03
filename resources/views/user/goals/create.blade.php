@extends('layouts.user')

@section('title', 'Buat target')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.goals.index') }}" variant="ghost" icon="kembali" class="mb-3">Kembali</x-button>
        @include('user.partials.habits-subnav')
        <section class="surface-card p-5 sm:p-8">
            <x-form-hero eyebrow="Langkah demi langkah" title="Buat target" description="Tentukan hasil akhir dan cara kamu ingin mengukur progres." icon="star" tone="sun" mascot="mascot-fox" />
            <x-error-summary :errors="$errors->messages()" title="Target belum tersimpan. Periksa isian berikut:" />
            <form method="POST" action="{{ route('user.goals.store') }}" class="space-y-5" data-dirty-guard>
                @csrf
                @include('user.goals.form')
                <x-form-actions :cancel-url="route('user.goals.index')" submit-label="Simpan target" submit-icon="target" loading-label="Menyimpan target…" />
            </form>
        </section>
    </div>
@endsection
