<section id="attention-heading" class="surface-card dashboard-panel scroll-mt-24 p-5" aria-labelledby="attention-title">
    <div class="concept-card-header">
        <div class="concept-heading mb-0"><x-icon name="notifikasi" /><h2 id="attention-title">Perlu perhatian</h2></div>
        <p class="text-sm">Yang perlu dibereskan lebih dulu.</p>
    </div>
    @include('user.partials.dashboard.attention-list', ['showOverdue' => true])
</section>
