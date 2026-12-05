<x-guest-layout>
    <section class="c register-hero">
        <x-icon name="mascot" class="register-mascot stk bobf" />
        <x-icon name="spark" class="register-spark stk" />
        <p class="k">Jadwal Harian</p>
        <h1>Mulai dari<br>satu langkah!</h1>
        <span class="chip register-chip">Hari lebih tertata</span>
    </section>

    <form method="POST" action="{{ route('register') }}" class="c register-form" id="register-form">
        @csrf
        <x-error-summary :errors="$errors->messages()" title="Akun belum dibuat. Periksa isian berikut:" />
        <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> perlu diisi.</p>
        <div>
            <label class="k register-label" for="name">Nama lengkap <span class="required-mark" aria-hidden="true">*</span></label>
            <div class="fld">
                <span class="ic" aria-hidden="true"><x-icon name="us" class="" /></span>
                <input id="name" name="name" type="text" autocomplete="name" autocapitalize="words" enterkeyhint="next" value="{{ old('name') }}" placeholder="Nama yang ingin kami panggil" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" aria-describedby="name-help name-error" maxlength="255" required>
            </div>
            <p id="name-help" class="field-help">Nama ini akan ditampilkan di akunmu.</p>
            <x-input-error id="name-error" :messages="$errors->get('name')" />
        </div>
        <div>
            <label class="k register-label" for="email">Alamat email <span class="required-mark" aria-hidden="true">*</span></label>
            <div class="fld">
                <span class="ic" aria-hidden="true"><x-icon name="ml" class="" /></span>
                <input id="email" name="email" type="email" inputmode="email" autocapitalize="none" enterkeyhint="next" autocomplete="email" value="{{ old('email') }}" placeholder="nama@email.com" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" aria-describedby="email-help email-error" maxlength="255" required>
            </div>
            <p id="email-help" class="field-help">Gunakan alamat email aktif untuk masuk dan pemulihan akun.</p>
            <x-input-error id="email-error" :messages="$errors->get('email')" />
        </div>
        <div>
            <label class="k register-label" for="password">Kata sandi <span class="required-mark" aria-hidden="true">*</span></label>
            <div class="fld">
                <span class="ic" aria-hidden="true"><x-icon name="lk" class="" /></span>
                <input id="password" name="password" type="password" autocomplete="new-password" enterkeyhint="next" data-password-field placeholder="Buat kata sandi yang kuat" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" aria-describedby="password-checklist password-error" required>
                <x-button type="button" class="ic password-toggle" data-password-toggle data-password-show-icon="#ey" data-password-hide-icon="#ui-eye-off" aria-label="Tampilkan kata sandi">
                    <x-icon name="lihat-password" class="h-6 w-6" data-password-icon />
                    <span class="sr-only" data-password-label>Tampilkan</span>
                </x-button>
            </div>
            <div class="mt-2" data-password-strength-for="password" role="progressbar" aria-valuemin="0" aria-valuemax="4" aria-valuenow="0" aria-label="Kekuatan kata sandi" aria-live="polite">
                <div class="h-2 overflow-hidden rounded-full bg-canvas" aria-hidden="true">
                    <div class="h-full w-0 rounded-full bg-danger transition-all" data-password-strength-bar></div>
                </div>
                <p class="mt-1 text-xs text-muted" data-password-strength-label>Kata sandi belum diisi.</p>
            </div>
            <ul id="password-checklist" class="mt-2 space-y-1 text-xs text-muted" data-password-checklist aria-label="Syarat kata sandi">
                <li class="flex items-center gap-2" data-password-rule="length"><x-icon name="ui-circle" class="h-4 w-4" data-password-rule-icon />Minimal 8 karakter</li>
                <li class="flex items-center gap-2" data-password-rule="mixed"><x-icon name="ui-circle" class="h-4 w-4" data-password-rule-icon />Ada huruf besar dan kecil</li>
                <li class="flex items-center gap-2" data-password-rule="number"><x-icon name="ui-circle" class="h-4 w-4" data-password-rule-icon />Ada angka</li>
            </ul>
            <x-input-error id="password-error" :messages="$errors->get('password')" />
        </div>
        <div>
            <label class="k register-label" for="password_confirmation">Ulangi kata sandi <span class="required-mark" aria-hidden="true">*</span></label>
            <div class="fld">
                <span class="ic" aria-hidden="true"><x-icon name="lk" class="" /></span>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" enterkeyhint="done" placeholder="Ketik ulang kata sandi" aria-invalid="{{ $errors->has('password_confirmation') ? 'true' : 'false' }}" aria-describedby="password-confirmation-help password-confirmation-error" required>
                <x-button type="button" class="ic password-toggle" data-password-toggle data-password-show-icon="#ey" data-password-hide-icon="#ui-eye-off" aria-label="Tampilkan kata sandi">
                    <x-icon name="lihat-password" class="h-6 w-6" data-password-icon />
                    <span class="sr-only" data-password-label>Tampilkan</span>
                </x-button>
            </div>
            <p id="password-confirmation-help" class="field-help">Masukkan kata sandi yang sama untuk memastikan tidak ada salah ketik.</p>
            <x-input-error id="password-confirmation-error" :messages="$errors->get('password_confirmation')" />
        </div>
        <x-button type="submit" variant="primary" icon="tambah" class="register-go" data-loading-text="Menyiapkan ruangmu...">Buat akun</x-button>
        <p class="lnk register-links">Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
    </form>
</x-guest-layout>
