<x-guest-layout>
    <section class="c hero-card guest-auth-hero">
        <svg class="hero-mascot stk bobf" viewBox="0 0 110 100" aria-hidden="true"><use href="#mascot" /></svg>
        <p class="k">Keamanan akun</p>
        <h1 class="mt-1">Kata sandi<br>yang baru.</h1>
        <span class="chip">Pilih sandi yang kuat</span>
    </section>
    <form method="POST" action="{{ route('password.store') }}" class="c login-form guest-auth-form">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <h2 class="mb-2">Perbarui kata sandi</h2>
        <p class="mb-3 text-sm text-muted">Gunakan kata sandi yang kuat dan tidak dipakai di akun lain.</p>
        <x-error-summary :errors="$errors->messages()" title="Kata sandi belum diperbarui. Periksa isian berikut:" />
        <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> perlu diisi.</p>
        <label class="k login-label" for="email">Alamat email <span class="required-mark" aria-hidden="true">*</span></label>
        <div class="fld">
            <span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#ml" /></svg></span>
            <input id="email" name="email" type="email" inputmode="email" autocapitalize="none" enterkeyhint="next"
                value="{{ old('email', $request->email) }}" required autofocus autocomplete="username" maxlength="255"
                aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-help email-error">
        </div>
        <p id="email-help" class="field-help">Gunakan email yang menerima tautan pengaturan ulang ini.</p>
        <x-input-error id="email-error" :messages="$errors->get('email')" />

        <label class="k login-label" for="password">Kata sandi baru <span class="required-mark" aria-hidden="true">*</span></label>
        <div class="fld">
            <span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#lk" /></svg></span>
            <input id="password" name="password" type="password" required autocomplete="new-password" enterkeyhint="next"
                data-password-field aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                aria-describedby="password-help password-error">
            <x-button type="button" class="ic password-toggle" data-password-toggle data-password-show-icon="{{ asset('icons/sprite.svg#icon-lihat-password') }}" data-password-hide-icon="{{ asset('icons/sprite.svg#icon-sembunyikan-password') }}" aria-label="Tampilkan kata sandi">
                <svg viewBox="0 0 24 24" data-password-icon aria-hidden="true"><use href="{{ asset('icons/sprite.svg#icon-lihat-password') }}" /></svg>
                <span class="sr-only" data-password-label>Tampilkan</span>
            </x-button>
        </div>
        <p id="password-help" class="field-help">Gunakan setidaknya 8 karakter dan hindari kata sandi dari akun lain.</p>
        <x-input-error id="password-error" :messages="$errors->get('password')" />

        <label class="k login-label" for="password_confirmation">Ulangi kata sandi <span class="required-mark" aria-hidden="true">*</span></label>
        <div class="fld">
            <span class="ic" aria-hidden="true"><svg viewBox="0 0 48 48"><use href="#lk" /></svg></span>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" enterkeyhint="done"
                aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}"
                aria-describedby="password-confirmation-help password-confirmation-error">
            <x-button type="button" class="ic password-toggle" data-password-toggle data-password-show-icon="{{ asset('icons/sprite.svg#icon-lihat-password') }}" data-password-hide-icon="{{ asset('icons/sprite.svg#icon-sembunyikan-password') }}" aria-label="Tampilkan kata sandi">
                <svg viewBox="0 0 24 24" data-password-icon aria-hidden="true"><use href="{{ asset('icons/sprite.svg#icon-lihat-password') }}" /></svg>
                <span class="sr-only" data-password-label>Tampilkan</span>
            </x-button>
        </div>
        <p id="password-confirmation-help" class="field-help">Masukkan kata sandi yang sama untuk memastikan tidak ada salah ketik.</p>
        <x-input-error id="password-confirmation-error" :messages="$errors->get('password_confirmation')" />
        <x-button type="submit" data-loading-text="Menyimpan..." variant="primary" class="w-full">Simpan kata sandi baru</x-button>
    </form>
</x-guest-layout>
