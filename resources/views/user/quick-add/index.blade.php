@extends('layouts.user')

@section('title', 'Tambah cepat')

@section('content')
    <div class="mx-auto max-w-3xl">
        <x-button href="{{ route('user.dashboard') }}" variant="ghost" icon="kembali" class="mb-3">Kembali</x-button>
        <div class="surface-card mt-3 p-5 sm:p-8">
            <x-form-hero eyebrow="Catat dalam satu kalimat" title="Tambah cepat" description="Tulis rencana atau transaksi seperti biasa. Periksa hasilnya sebelum melanjutkan." icon="spark" tone="violet" />
            <x-error-summary :errors="$errors->messages()" title="Kalimat belum bisa diproses:" />
            <form method="POST" action="{{ route('user.quick-add.parse') }}" class="mt-6 space-y-5" data-dirty-guard>
                @csrf
                <x-field id="sentence" label="Apa yang ingin dicatat?" help="Contoh: bayar listrik besok 150rb · minum obat jam 8 tiap hari · beli kopi 25k" :error="$errors->first('sentence')" required>
                    <textarea id="sentence" name="sentence" rows="3" maxlength="500" required autofocus
                        placeholder="Contoh: baca buku besok jam 8 malam"
                        class="form-control" autocapitalize="sentences" data-autoresize>{{ old('sentence') }}</textarea>
                </x-field>
                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <x-button href="{{ route('user.dashboard') }}" variant="secondary" icon="kembali">Batal</x-button>
                    <x-button type="submit" variant="primary" icon="spark" loading-text="Membaca kalimat…">Lihat hasil</x-button>
                </div>
            </form>
        </div>
    </div>
@endsection
