<x-guest-layout>
    <section class="c hero-card guest-auth-hero">
        <x-icon name="mascot" class="hero-mascot stk bobf" />
        <p class="k">Pemeriksaan keamanan</p>
        <h1 class="mt-1">Konfirmasi<br>kata sandi.</h1>
        <span class="chip">Satu langkah untuk melanjutkan</span>
    </section>
    <form method="POST" action="{{ route('password.confirm') }}" class="c login-form guest-auth-form">
        @csrf
        <h2 class="mb-2">Konfirmasi akses</h2>
        <p class="mb-3 text-sm leading-6 text-muted">Untuk melanjutkan ke bagian aman ini, masukkan kata sandi akunmu.</p>
        <x-error-summary :errors="$errors->messages()" title="Konfirmasi gagal. Periksa isian berikut:" />
        <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> perlu diisi.</p>
        <label class="k login-label" for="password">Kata sandi <span class="required-mark" aria-hidden="true">*</span></label>
        <div class="fld">
            <span class="ic" aria-hidden="true"><x-icon name="lk" class="" /></span>
            <input id="password" name="password" type="password" required autofocus autocomplete="current-password" data-password-field
                aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-help password-error">
            <x-button type="button" class="ic password-toggle" data-password-toggle data-password-show-icon="#ey" data-password-hide-icon="#ui-eye-off" aria-label="Tampilkan kata sandi">
                <x-icon name="lihat-password" class="h-6 w-6" data-password-icon />
                <span class="sr-only" data-password-label>Tampilkan</span>
            </x-button>
        </div>
        <p id="password-help" class="field-help">Masukkan kata sandi akunmu untuk melanjutkan.</p>
        <x-input-error id="password-error" :messages="$errors->get('password')" />
        <x-button type="submit" data-loading-text="Memeriksa..." variant="primary" class="w-full">Konfirmasi</x-button>
    </form>
</x-guest-layout>
