@extends('layouts.user')

@section('title', 'Hari ini')

@section('content')
    @php
        $attentionTab = request('tab') === 'attention';
    @endphp
    <div class="dashboard-page mx-auto max-w-6xl" data-dashboard-persist-root="jadwal:dashboard:sections:{{ auth()->id() }}">
        @include('user.partials.dashboard.hero')

        @if ($attentionTab)
            @include('user.partials.home-subnav')
            @include('user.partials.dashboard.attention')
        @else
            @include('user.partials.dashboard.today')

            @if (session('schedule_conflicts'))
                <x-alert type="warning" class="dashboard-wide mb-5">
                    <p class="font-semibold">Tugas tersimpan, tetapi waktunya bertabrakan dengan jadwal berikut:</p>
                    <ul class="mt-2 list-inside list-disc">
                        @foreach (session('schedule_conflicts') as $conflict)
                            <li>{{ $conflict['title'] }} ({{ $conflict['starts_at'] }}–{{ $conflict['ends_at'] }})</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            @include('user.partials.home-subnav')

            @if (in_array('upcoming', $dashboardSections, true))
                @include('user.partials.dashboard.week')
            @endif

            @if (in_array('goals', $dashboardSections, true) || in_array('finance', $dashboardSections, true) || $showOnboarding)
                @include('user.partials.dashboard.summary')
            @endif
        @endif
    </div>
@endsection
