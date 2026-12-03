@extends('layouts.user')

@section('title', 'Ubah tagihan/cicilan')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.obligations.index') }}" variant="ghost" icon="kembali" class="mb-3">Kembali</x-button>
        <section class="surface-card p-5 sm:p-8">
            <x-form-hero eyebrow="Tagihan dan cicilan" :title="'Ubah '.$obligation->kind->label()" description="Data periode dikunci setelah pembayaran tercatat agar riwayat tetap konsisten." icon="bk" tone="sky" />
            @include('user.partials.finance-subnav')
            <x-error-summary :errors="$errors->messages()" title="Tagihan/cicilan belum diperbarui. Periksa isian berikut:" />
            <form method="POST" action="{{ route('user.obligations.update', $obligation) }}" class="space-y-5" data-dirty-guard>
                @csrf
                @method('PATCH')
                @include('user.obligations.form')
                <x-form-actions :cancel-url="route('user.obligations.index')" submit-label="Simpan perubahan" submit-icon="selesai" loading-label="Menyimpan perubahan…" />
            </form>
        </section>
    </div>
@endsection
