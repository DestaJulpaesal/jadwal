<x-guest-layout>
    <section class="c hero-card guest-auth-hero">
        <svg class="hero-mascot stk bobf" viewBox="0 0 110 100" aria-hidden="true"><use href="#mascot" /></svg>
        <p class="k">Satu langkah lagi</p>
        <h1 class="mt-1">Periksa<br>emailmu.</h1>
        <span class="chip">Keamanan akun</span>
    </section>
    <section class="c login-form guest-auth-form">
        <h2 class="mb-2">Verifikasi email</h2>
        @if (config('auth.email_verification'))
            <p class="text-sm leading-6 text-muted">Klik tautan verifikasi yang kami kirim ke emailmu. Jika belum menerimanya, kamu bisa meminta tautan baru.</p>
        @else
            <p class="text-sm leading-6 text-muted">Verifikasi email tidak diaktifkan. Kamu bisa melanjutkan menggunakan akun.</p>
        @endif
        <div class="mt-5 flex flex-col gap-3">
            @if (config('auth.email_verification'))
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <x-button type="submit" data-loading-text="Mengirim..." variant="primary" class="w-full">Kirim ulang tautan</x-button>
                </form>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="secondary" class="w-full">Keluar</x-button>
            </form>
        </div>
    </section>
</x-guest-layout>
