<x-guest-layout>
    <section class="c hero-card">
        <x-icon name="mascot" class="hero-mascot stk bobf" />
        <x-icon name="spark" class="hero-spark stk" />
        <x-icon name="cl" class="hero-calendar stk bobf" />
        <x-icon name="wl" class="hero-wallet stk bobf" />
        <p class="k">Jadwal Harian</p>
        <h1 style="margin-top: 4px">Masuk dulu,<br>Pahlawan!</h1>
        <span class="chip hero-chip">Rencanamu tertata</span>
    </section>

    <form method="POST" action="{{ route('login') }}" class="c login-form" id="login-form">
        @csrf
        @php
            $loginErrors = $errors->messages();
            unset($loginErrors['credentials'], $loginErrors['throttle']);
        @endphp
        <x-error-summary :errors="$loginErrors" title="Belum bisa masuk. Periksa isian berikut:" />
        @if ($errors->has('credentials'))
            <p class="msg" role="alert" aria-live="assertive">
                {{ $errors->first('credentials') }}
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}">Atur ulang kata sandi.</a>
                @endif
            </p>
        @endif
        @if ($errors->has('throttle'))
            @php
                preg_match('/(\d+):(\d{2})/', $errors->first('throttle'), $throttleParts);
                $throttleSeconds = isset($throttleParts[1], $throttleParts[2])
                    ? ((int) $throttleParts[1] * 60) + (int) $throttleParts[2]
                    : 0;
            @endphp
            <p class="msg" role="alert" aria-live="assertive" data-login-throttle data-throttle-seconds="{{ $throttleSeconds }}">
                {{ $errors->first('throttle') }}
            </p>
        @endif
        <p class="required-note">Kolom bertanda <span class="required-mark" aria-hidden="true">*</span> perlu diisi.</p>
        <label class="k login-label" for="email">Email <span class="required-mark" aria-hidden="true">*</span></label>
        <div class="fld">
            <span class="ic" aria-hidden="true"><x-icon name="ml" class="" /></span>
            <input id="email" name="email" type="email" inputmode="email" autocapitalize="none" enterkeyhint="next" autocomplete="username" value="{{ old('email') }}" placeholder="nama@email.com" aria-describedby="login-email-error" aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" maxlength="255" required>
        </div>
        <x-input-error id="login-email-error" :messages="$errors->get('email')" />

        <div class="password-heading">
            <label class="k" for="password">Kata sandi <span class="required-mark" aria-hidden="true">*</span></label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="forgot-link">Lupa kata sandi?</a>
            @endif
        </div>
        <div class="fld">
            <span class="ic" aria-hidden="true"><x-icon name="lk" class="" /></span>
            <input id="password" name="password" type="password" enterkeyhint="done" autocomplete="current-password" data-password-field data-caps-lock placeholder="Masukkan kata sandi" aria-describedby="login-caps-lock" aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if ($errors->has('credentials')) autofocus @endif required>
            <x-button type="button" class="ic password-toggle" data-password-toggle data-password-show-icon="#ey" data-password-hide-icon="#ui-eye-off" aria-label="Tampilkan kata sandi">
                <x-icon name="lihat-password" class="h-6 w-6" data-password-icon />
                <span class="sr-only" data-password-label>Tampilkan</span>
            </x-button>
        </div>
        <p id="login-caps-lock" class="field-help" data-caps-lock-hint hidden>Caps Lock sedang aktif.</p>
        <x-input-error id="login-password-error" :messages="$errors->get('password')" />

        <div class="login-actions">
            <x-button type="submit" variant="primary" icon="kelola-akun" id="lg" data-loading-text="Memeriksa...">Masuk</x-button>
            <label for="remember_me" class="remember">
                <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))>
                Ingat saya
            </label>
        </div>
        <div class="lnk">
            @if (config('auth.registration_enabled'))
                <a href="{{ route('register') }}">Buat akun baru</a>
            @endif
        </div>
    </form>

</x-guest-layout>
