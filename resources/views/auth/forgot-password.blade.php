<x-guest-layout>
    <section class="c hero-card guest-auth-hero">
        <svg class="hero-mascot stk bobf" viewBox="0 0 110 100" aria-hidden="true"><use href="#mascot" /></svg>
        <p class="k">Bantuan akun</p>
        <h1 class="mt-1">Atur ulang<br>kata sandi.</h1>
        <span class="chip">Tautan aman dikirim lewat email</span>
    </section>
    <form method="POST" action="{{ route('password.email') }}" class="c login-form guest-auth-form">
        @csrf
        <h2 class="mb-2">Pulihkan akses</h2>
        <p class="mb-3 text-sm text-muted">Masukkan alamat email akunmu untuk menerima tautan pengaturan ulang kata sandi.</p>
        <x-error-summary :errors="$errors->messages()" title="Tautan belum dikirim. Periksa isian berikut:" />
        <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> perlu diisi.</p>
        <label class="k login-label" for="email">Alamat email <span class="required-mark" aria-hidden="true">*</span></label>
        <div class="fld">
            <span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#ml" /></svg></span>
            <input id="email" name="email" type="email" inputmode="email" autocapitalize="none" enterkeyhint="done"
                value="{{ old('email') }}" placeholder="nama@email.com" required autofocus autocomplete="email" maxlength="255"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-help email-error">
        </div>
        <p id="email-help" class="field-help">Tautan pengaturan ulang akan dikirim ke alamat email akunmu.</p>
        <x-input-error id="email-error" :messages="$errors->get('email')" />
        <x-button type="submit" data-loading-text="Mengirim..." data-reset-cooldown="{{ session()->has('feedback') ? 60 : 0 }}" variant="primary" class="w-full">Kirim tautan pengaturan ulang</x-button>
        <p class="lnk mt-2"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
    </form>
</x-guest-layout>
