<section class="dashboard-summary-section border-t border-line pt-5" aria-labelledby="onboarding-heading">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 id="onboarding-heading" class="text-lg font-semibold">Mulai dari mana?</h2>
            <p class="mt-1 text-sm text-muted">Selesaikan tiga langkah ini untuk menyiapkan ruang harianmu.</p>
        </div>
        <form method="POST" action="{{ route('user.onboarding.dismiss') }}">
            @csrf
            <x-button class="dashboard-action dashboard-action-quiet">Tutup panduan</x-button>
        </form>
    </div>
    <ol class="mt-4 grid gap-3 sm:grid-cols-3">
        @foreach ($onboardingSteps as $index => $step)
            <li>
                <a href="{{ $step['url'] }}" class="flex min-h-14 items-center gap-3 rounded-lg border border-line p-3 font-medium hover:bg-gray-50">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $step['completed'] ? 'bg-success text-white' : 'bg-gray-100 text-muted' }}" role="img" aria-label="{{ $step['completed'] ? 'Selesai' : 'Belum selesai' }}">
                        @if ($step['completed'])
                            <x-icon name="selesai" class="h-4 w-4" />
                        @else
                            {{ $index + 1 }}
                        @endif
                    </span>
                    <span>{{ $step['label'] }}</span>
                    <span class="sr-only">{{ $step['completed'] ? 'Selesai' : 'Belum selesai' }}</span>
                </a>
            </li>
        @endforeach
    </ol>
</section>
