@extends('layouts.user')

@section('title', 'Pengaturan')

@section('content')
    @php
        $timezones = [
            'Asia/Jakarta' => 'WIB — Jakarta',
            'Asia/Makassar' => 'WITA — Makassar',
            'Asia/Jayapura' => 'WIT — Jayapura',
            'Asia/Singapore' => 'Singapura',
            'Asia/Tokyo' => 'Tokyo',
            'Australia/Sydney' => 'Sydney',
            'Europe/London' => 'London',
            'America/New_York' => 'New York',
            'UTC' => 'UTC',
        ];
        $selectedTimezone = old('timezone', $user->timezone);
        $selectedDays = array_map('intval', old('digest_days', $user->digest_days ?? range(1, 7)));
        $selectedSections = old('dashboard_sections')
            ? array_keys(array_filter(old('dashboard_sections')))
            : ($user->dashboard_sections ?? array_keys($dashboardSectionLabels));
    @endphp

    <div class="mx-auto max-w-3xl space-y-5">
        <x-page-header eyebrow="Sesuaikan aplikasi" title="Pengaturan" description="Atur tampilan, pengingat, dan informasi yang muncul di dashboard." />
        @include('user.partials.profile-subnav')

        <section class="surface-card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-7" aria-labelledby="install-app-heading">
            <div>
                <h2 id="install-app-heading" class="text-lg font-semibold">Pasang di HP</h2>
                <p class="mt-1 text-sm text-muted">Tambahkan Jadwal Harian ke layar utama perangkatmu.</p>
            </div>
            <x-button href="{{ route('user.application') }}" variant="secondary">Petunjuk pemasangan</x-button>
        </section>

        <section class="surface-card flex flex-wrap items-center justify-between gap-4 p-5 sm:p-7" aria-labelledby="onboarding-heading">
            <div>
                <h2 id="onboarding-heading" class="text-lg font-semibold">Panduan awal</h2>
                <p class="mt-1 text-sm text-muted">Lihat kembali langkah untuk mulai memakai Jadwal Harian.</p>
            </div>
            <form method="POST" action="{{ route('user.onboarding.restart') }}">
                @csrf
                <x-button variant="secondary">Lihat panduan lagi</x-button>
            </form>
        </section>

        <x-error-summary :errors="$errors->messages()" title="Pengaturan belum disimpan. Periksa isian berikut:" />

        <form method="POST" action="{{ route('settings.update') }}" class="space-y-5" data-dirty-guard>
            @csrf
            @method('PATCH')

            <section class="surface-card space-y-5 p-5 sm:p-7" aria-labelledby="preferences-heading">
                <div>
                    <h2 id="preferences-heading" class="text-xl font-semibold">Preferensi aplikasi</h2>
                    <p class="mt-1 text-sm text-muted">Pilih zona waktu, awal minggu, dan tema yang nyaman buatmu.</p>
                </div>

                <div>
                    <label for="timezone" class="field-label">Zona waktu <span class="required-mark" aria-hidden="true">*</span></label>
                    <select id="timezone" name="timezone" class="form-control" required>
                        <optgroup label="Indonesia">
                            @foreach (['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'] as $timezone)
                                <option value="{{ $timezone }}" @selected($selectedTimezone === $timezone)>{{ $timezones[$timezone] }}</option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Pilihan lain">
                            @foreach (array_diff_key($timezones, array_flip(['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'])) as $timezone => $label)
                                <option value="{{ $timezone }}" @selected($selectedTimezone === $timezone)>{{ $label }}</option>
                            @endforeach
                            @if (! array_key_exists($selectedTimezone, $timezones))
                                <option value="{{ $selectedTimezone }}" selected>{{ $selectedTimezone }} · zona waktu saat ini</option>
                            @endif
                        </optgroup>
                    </select>
                    <p class="field-help">Waktu tugas dan jadwal email mengikuti zona waktu ini.</p>
                </div>

                <fieldset id="week_starts_on">
                    <legend class="field-label">Awal minggu <span class="required-mark" aria-hidden="true">*</span></legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (['monday' => 'Senin', 'sunday' => 'Minggu'] as $value => $label)
                            <label class="settings-choice">
                                <input type="radio" name="week_starts_on" value="{{ $value }}" @checked(old('week_starts_on', $user->week_starts_on) === $value) required>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="field-help">Mengubah urutan hari kalender dan hitungan kebiasaan mingguan.</p>
                </fieldset>

                <div>
                    <label for="theme" class="field-label">Tema <span class="required-mark" aria-hidden="true">*</span></label>
                    <select id="theme" name="theme" class="form-control" data-theme-preview required>
                        <option value="light" @selected(old('theme', $user->theme ?? 'light') === 'light')>Terang</option>
                        <option value="dark" @selected(old('theme', $user->theme) === 'dark')>Gelap</option>
                        <option value="system" @selected(old('theme', $user->theme ?? 'light') === 'system')>Ikuti pengaturan perangkat</option>
                    </select>
                    <p class="field-help">Tentukan apakah aplikasi memakai tampilan terang, gelap, atau mengikuti perangkat.</p>
                    <p class="field-help" data-theme-preview-status role="status" aria-live="polite"></p>
                </div>
            </section>

            <section class="surface-card space-y-5 p-5 sm:p-7" aria-labelledby="reminders-heading">
                <div>
                    <h2 id="reminders-heading" class="text-xl font-semibold">Pengingat &amp; email</h2>
                    <p class="mt-1 text-sm text-muted">Ringkasan berisi tugas, kebiasaan, dan agenda yang perlu diperhatikan.</p>
                </div>

                <label class="settings-toggle">
                    <span>
                        <span class="block font-semibold">Ringkasan harian lewat email</span>
                        <span class="mt-1 block text-sm text-muted">Email dikirim ke {{ $user->email }}.</span>
                    </span>
                    <input type="hidden" name="digest_enabled" value="0">
                    <input type="checkbox" name="digest_enabled" value="1" @checked(old('digest_enabled', $user->digest_enabled))>
                </label>

                <div>
                    <label for="digest_time" class="field-label">Jam pengiriman <span class="required-mark" aria-hidden="true">*</span></label>
                    <input id="digest_time" name="digest_time" type="time" value="{{ old('digest_time', $user->digest_time ?: '07:00') }}" class="form-control sm:max-w-xs" required>
                    <p class="field-help">Mengikuti zona waktu akun. Default: 07.00.</p>
                </div>

                <fieldset id="digest_days">
                    <legend class="field-label">Hari pengiriman <span class="required-mark" aria-hidden="true">*</span></legend>
                    <p class="field-help">Pilih setidaknya satu hari untuk menerima ringkasan harian.</p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $day => $label)
                            <label class="settings-choice">
                                <input type="checkbox" name="digest_days[]" value="{{ $day }}" @checked(in_array($day, $selectedDays, true))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('digest_days')
                        <p class="field-error">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="border-t border-border pt-5">
                    <label class="settings-toggle">
                        <span>
                            <span class="block font-semibold">Ringkasan mingguan</span>
                            <span class="mt-1 block text-sm text-muted">Tinjau tugas, kebiasaan, keuangan, dan target dari minggu sebelumnya.</span>
                        </span>
                        <input type="hidden" name="weekly_summary_enabled" value="0">
                        <input type="checkbox" name="weekly_summary_enabled" value="1" @checked(old('weekly_summary_enabled', $user->weekly_summary_enabled))>
                    </label>
                    <div class="mt-4 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="weekly_summary_day" class="field-label">Hari ringkasan</label>
                            <select id="weekly_summary_day" name="weekly_summary_day" class="form-control">
                                @foreach ([1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'] as $day => $label)
                                    <option value="{{ $day }}" @selected((int) old('weekly_summary_day', $user->weekly_summary_day) === $day)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="weekly_summary_time" class="field-label">Jam ringkasan</label>
                            <input id="weekly_summary_time" name="weekly_summary_time" type="time" value="{{ old('weekly_summary_time', $user->weekly_summary_time ?: '09:00') }}" class="form-control">
                        </div>
                    </div>
                </div>
            </section>

            <section class="surface-card space-y-4 p-5 sm:p-7" aria-labelledby="push-heading">
                <div>
                    <h2 id="push-heading" class="text-xl font-semibold">{{ __('ui.push.title') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('ui.push.description') }}</p>
                </div>
                @if ($webPushPublicKey)
                    <div
                        class="flex flex-wrap items-center gap-3"
                        data-push-settings
                        data-vapid-public-key="{{ $webPushPublicKey }}"
                        data-store-url="{{ route('settings.push-subscriptions.store') }}"
                        data-delete-url="{{ route('settings.push-subscriptions.destroy') }}"
                        data-csrf-token="{{ csrf_token() }}"
                        data-message-unsupported="{{ __('ui.push.unsupported') }}"
                        data-message-inactive="{{ __('ui.push.inactive') }}"
                        data-message-active="{{ __('ui.push.active') }}"
                        data-message-status-unavailable="{{ __('ui.push.status_unavailable') }}"
                        data-message-permission-denied="{{ __('ui.push.permission_denied') }}"
                        data-message-permission-pending="{{ __('ui.push.permission_pending') }}"
                        data-message-enabled="{{ __('ui.push.enabled') }}"
                        data-message-disabled="{{ __('ui.push.disabled') }}"
                        data-message-failed="{{ __('ui.push.failed') }}"
                    >
                        <x-button type="button" variant="primary" data-push-enable>{{ __('ui.push.enable') }}</x-button>
                        <x-button type="button" variant="secondary" data-push-disable hidden>{{ __('ui.push.disable') }}</x-button>
                        <p class="w-full text-sm text-muted" role="status" aria-live="polite" data-push-status>
                            {{ $user->push_enabled ? __('ui.push.active') : __('ui.push.inactive') }}
                        </p>
                    </div>
                @else
                    <p class="text-sm text-muted">{{ __('ui.push.setup_required') }}</p>
                @endif
            </section>

            <section class="surface-card space-y-5 p-5 sm:p-7" aria-labelledby="privacy-heading">
                <div>
                    <h2 id="privacy-heading" class="text-xl font-semibold">Privasi</h2>
                    <p class="mt-1 text-sm text-muted">Kendalikan nominal dan kartu yang terlihat saat membuka dashboard.</p>
                </div>

                <label class="settings-toggle">
                    <span>
                        <span class="block font-semibold">Sembunyikan nominal keuangan</span>
                        <span class="mt-1 block text-sm text-muted">Menyamarkan nominal di dashboard, keuangan, laporan, dan utang/piutang.</span>
                    </span>
                    <input type="hidden" name="hide_financial_amounts" value="0">
                    <input type="checkbox" name="hide_financial_amounts" value="1" @checked(old('hide_financial_amounts', $user->hide_financial_amounts))>
                </label>

                <fieldset id="dashboard_sections">
                    <legend class="field-label">Informasi di dashboard <span class="optional-mark">(opsional)</span></legend>
                    <p class="field-help mb-3 mt-0">Matikan kartu yang tidak ingin kamu lihat. Perlu perhatian mencakup tugas yang terlewat.</p>
                    <input type="hidden" name="dashboard_sections[attention]" value="0">
                    <input type="hidden" name="dashboard_sections[habits]" value="0">
                    <input type="hidden" name="dashboard_sections[today_tasks]" value="0">
                    <input type="hidden" name="dashboard_sections[upcoming]" value="0">
                    <input type="hidden" name="dashboard_sections[finance]" value="0">
                    <input type="hidden" name="dashboard_sections[goals]" value="0">
                    <div class="space-y-2">
                        @foreach ($dashboardSectionLabels as $key => $label)
                            <label class="settings-toggle">
                                <span class="font-medium">{{ $label }}</span>
                                <input type="checkbox" name="dashboard_sections[{{ $key }}]" value="1" @checked(in_array($key, $selectedSections, true))>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            </section>

            <x-form-actions :cancel-url="route('settings.edit')" submit-label="Simpan pengaturan" loading-label="Menyimpan pengaturan…" />
        </form>

        @include('settings.partials.data-export')
    </div>
@endsection
