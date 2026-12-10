<details class="surface-card dashboard-collapsible" data-dashboard-persist="summary">
    <summary class="dashboard-collapsible-summary">
        <x-icon name="star" class="h-7 w-7" />
        <span class="min-w-0 flex-1">
            <span class="block font-semibold">Ringkasan</span>
            <span class="block text-sm text-muted">Target, keuangan, dan panduan awal</span>
        </span>
        <span class="dashboard-disclosure-icon" aria-hidden="true"></span>
    </summary>
    <div id="dashboard-summary-content" class="dashboard-collapsible-content">
        @include('user.partials.dashboard.weekly')

        @if (in_array('goals', $dashboardSections, true))
            @include('user.partials.dashboard.goals')
        @endif

        @if (in_array('finance', $dashboardSections, true))
            @include('user.partials.dashboard.finance')
        @endif

        @if ($showOnboarding)
            @include('user.partials.dashboard.onboarding')
        @endif
    </div>
</details>
