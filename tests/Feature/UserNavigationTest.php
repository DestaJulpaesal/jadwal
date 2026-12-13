<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_more_route_redirects_to_the_profile_menu(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.more'))
            ->assertRedirect(route('profile.edit'));
    }

    public function test_reports_route_renders_the_dedicated_report_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.reports.index'))
            ->assertOk()
            ->assertSee('Laporan bulanan')
            ->assertSee('Navigasi bulan')
            ->assertSee('Bulan ini');
    }

    public function test_notification_link_opens_the_attention_section(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard', ['tab' => 'attention']))
            ->assertOk()
            ->assertSee('tab=attention#attention-heading', false)
            ->assertSee('Perlu perhatian')
            ->assertSee('Tidak ada yang perlu dikejar sekarang.');
    }

    public function test_attention_tab_shows_only_its_section_and_the_dashboard_hero(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard', ['tab' => 'attention']))
            ->assertOk()
            ->assertSee('aria-label="Ringkasan hari ini"', false)
            ->assertSee('id="attention-heading"', false)
            ->assertDontSee('id="habits-heading"', false)
            ->assertDontSee('id="money-summary-heading"', false)
            ->assertDontSee('Jadwal hari ini');
    }

    public function test_notification_badge_counts_overdue_tasks_and_is_hidden_when_empty(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $user->tasks()->create([
            'title' => 'Tugas terlambat',
            'due_date' => now('UTC')->subDay(),
        ]);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('class="notification-badge" aria-hidden="true">1</span>', false)
            ->assertSee('1 hal perlu perhatian');
    }

    public function test_notification_badge_is_hidden_when_attention_count_is_zero(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertDontSee('class="notification-badge"', false)
            ->assertSee('Buka bagian Perlu perhatian');
    }

    public function test_global_search_input_is_below_the_header_and_available_on_search_results(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('id="global-search"', false)
            ->assertSee('action="'.route('user.search').'"', false)
            ->assertDontSee('href="'.route('user.search').'" class="header-action-link"', false);

        $this->get(route('user.search', ['q' => 'needle']))
            ->assertOk()
            ->assertSee('id="global-search"', false)
            ->assertSee('value="needle"', false);
    }

    public function test_mobile_navigation_has_five_items_and_maps_every_section(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->assertMobileNavigationLabels(
            $this->get(route('user.dashboard'))->assertOk()->getContent()
        );

        $routes = [
            [route('user.dashboard'), 'Beranda'],
            [route('user.calendar'), 'Beranda'],
            [route('user.search'), 'Beranda'],
            [route('user.tasks.index'), 'Tugas'],
            [route('user.habits.index'), 'Kebiasaan'],
            [route('user.goals.index'), 'Kebiasaan'],
            [route('user.money.index', ['section' => 'overview']), 'Keuangan'],
            [route('user.money.index', ['section' => 'transactions']), 'Keuangan'],
            [route('user.money.index', ['section' => 'wallets']), 'Keuangan'],
            [route('user.obligations.index'), 'Keuangan'],
            [route('user.loans.index'), 'Keuangan'],
            [route('user.reports.index'), 'Keuangan'],
            [route('profile.edit'), 'Profil'],
        ];

        foreach ($routes as [$url, $active]) {
            $response = $this->get($url)->assertOk();
            $this->assertActiveMobileItem($response->getContent(), $active, $url);
        }

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Buka profil')
            ->assertSee('aria-current="page"', false);
    }

    public function test_streak_is_available_from_the_header_without_adding_a_mobile_navigation_item(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee(route('user.streak'), false)
            ->assertSee('Rangkaian aktivitas');

        $this->get(route('user.streak'))
            ->assertOk()
            ->assertSee('Rangkaian aktivitas')
            ->assertSee('Aktivitas 14 hari terakhir')
            ->assertSee(route('user.tasks.index'), false)
            ->assertSee(route('user.habits.index'), false);
    }

    public function test_mapped_submenus_render_and_mark_the_correct_tab(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $routes = [
            [route('user.dashboard'), 'Hari ini', 'Hari ini'],
            [route('user.calendar'), 'Hari ini', 'Kalender'],
            [route('user.dashboard', ['tab' => 'attention']), 'Hari ini', 'Perlu perhatian'],
            [route('user.habits.index'), 'Kebiasaan', 'Kebiasaan'],
            [route('user.goals.index'), 'Kebiasaan', 'Target'],
            [route('user.money.index'), 'Keuangan', 'Ringkasan'],
            [route('user.money.index', ['section' => 'transactions']), 'Keuangan', 'Transaksi'],
            [route('user.money.index', ['section' => 'wallets']), 'Keuangan', 'Dompet'],
            [route('user.obligations.index'), 'Keuangan', 'Tagihan'],
            [route('user.loans.index'), 'Keuangan', 'Utang-piutang'],
            [route('user.reports.index'), 'Keuangan', 'Laporan'],
            [route('profile.edit'), 'Profil', 'Profil'],
            [route('settings.edit'), 'Profil', 'Pengaturan'],
        ];

        foreach ($routes as [$url, $group, $label]) {
            $response = $this->get($url)->assertOk()->assertSee('Sub-menu '.$group, false);
            $this->assertSubnavTabActive($response->getContent(), $group, $label, $url);
        }
    }

    public function test_finance_submenu_icons_and_global_create_icon_are_rendered(): void
    {
        $user = User::factory()->create();

        $html = $this->actingAs($user)
            ->get(route('user.money.index'))
            ->assertOk()
            ->getContent();

        $document = new \DOMDocument;
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);

        $xpath = new \DOMXPath($document);
        $links = $xpath->query('//nav[@aria-label="Sub-menu Keuangan"]/div/a');
        $this->assertCount(7, iterator_to_array($links));

        foreach (['#trophy', '#rc', '#wl', '#leaf', '#bk', '#dt', '#cloud'] as $index => $expectedIcon) {
            $icons = $xpath->query('.//svg/use', $links->item($index));
            $this->assertSame($expectedIcon, $icons->item(0)->getAttribute('href'));
        }

        $createIcon = $xpath->query('//button[@aria-label="Tambah baru"]//svg/use');
        $this->assertSame('#ui-plus', $createIcon->item(0)->getAttribute('href'));
    }

    public function test_finance_list_pages_share_the_same_content_width(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $routes = [
            route('user.money.index'),
            route('user.obligations.index'),
            route('user.loans.index'),
            route('user.reports.index'),
        ];

        foreach ($routes as $url) {
            $response = $this->get($url)->assertOk();
            $document = new \DOMDocument;
            $previousLibxmlSetting = libxml_use_internal_errors(true);
            $document->loadHTML($response->getContent());
            libxml_clear_errors();
            libxml_use_internal_errors($previousLibxmlSetting);

            $xpath = new \DOMXPath($document);
            $subnav = $xpath->query('//nav[@aria-label="Sub-menu Keuangan"]')->item(0);
            $container = $subnav->parentNode;

            $this->assertStringContainsString('max-w-6xl', $container->getAttribute('class'));
        }
    }

    public function test_admin_profile_submenu_shows_panel_only_for_admins(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertDontSee('Panel Admin');

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Panel Admin')
            ->assertSee(route('admin.dashboard'), false);
    }

    public function test_logout_is_available_from_profile_but_not_navigation_menus(): void
    {
        $user = User::factory()->create();

        $dashboard = $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk();

        $this->assertStringNotContainsString('action="'.route('logout').'"', $dashboard->getContent());

        $profile = $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Sesi akun')
            ->assertSee('Keluar');

        $this->assertStringContainsString('action="'.route('logout').'"', $profile->getContent());

        $admin = User::factory()->create(['role' => 'admin']);
        $adminDashboard = $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->assertStringNotContainsString('action="'.route('logout').'"', $adminDashboard->getContent());
    }

    public function test_onboarding_shows_three_steps_and_completion_status(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Tambah tugas pertama')
            ->assertSee('Pilih kebiasaan')
            ->assertSee('Catat uang pertama')
            ->assertSee('Belum selesai');

        $heroPosition = strpos($response->getContent(), 'aria-label="Ringkasan hari ini"');
        $summaryPosition = strpos($response->getContent(), 'data-dashboard-persist="summary"');
        $onboardingPosition = strpos($response->getContent(), 'Mulai dari mana?');
        $this->assertLessThan($onboardingPosition, $heroPosition);
        $this->assertLessThan($onboardingPosition, $summaryPosition);
    }

    public function test_onboarding_can_be_restarted_from_settings(): void
    {
        $user = User::factory()->create(['onboarding_dismissed_at' => now()]);

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Lihat panduan lagi')
            ->assertSee(route('user.onboarding.restart'), false);

        $this->post(route('user.onboarding.restart'))
            ->assertRedirect(route('user.dashboard'));
        $this->assertNull($user->fresh()->onboarding_dismissed_at);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Mulai dari mana?');
    }

    public function test_onboarding_marks_existing_tasks_as_complete(): void
    {
        $user = User::factory()->create();
        $user->tasks()->create(['title' => 'Tugas pertama']);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Tambah tugas pertama')
            ->assertSee('href="#ui-check"', false)
            ->assertSee('Pilih kebiasaan');
    }

    public function test_finance_empty_states_have_clear_create_actions(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);
        $this->get(route('user.money.index', ['section' => 'wallets']))->assertOk();
        $user->moneyCategories()->update(['archived_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.money.index', ['section' => 'wallets']))
            ->assertOk()
            ->assertSee('Belum ada dompet.')
            ->assertSee('Tambah dompet pertama')
            ->assertSee('Belum ada kategori khusus.')
            ->assertSee('Tambah kategori pertama');
    }

    public function test_profile_settings_and_search_pages_use_standard_headers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('Sesuaikan aplikasi')
            ->assertSee('Atur tampilan, pengingat')
            ->assertSee('Pasang di HP')
            ->assertSee(route('user.application'), false);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Pengaturan akun')
            ->assertSee('Perbarui informasi dan keamanan akun');

        $this->get(route('user.search'))
            ->assertOk()
            ->assertSee('Pencarian pribadi')
            ->assertSee('Temukan tugas, kebiasaan, uang, tagihan, utang-piutang, dan target.');
    }

    public function test_authenticated_navigation_does_not_prefetch_pages(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertDontSee('data-prefetch')
            ->assertDontSee('rel="prefetch"', false);
    }

    private function assertActiveMobileItem(string $html, string $expected, string $url): void
    {
        $document = new \DOMDocument;
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);
        $xpath = new \DOMXPath($document);
        $items = $xpath->query('//nav[@id="mobileNavigationMenu"]/div/a');

        $this->assertCount(5, iterator_to_array($items), "Expected five mobile menu items for {$url}.");

        $activeItems = $xpath->query('//nav[@id="mobileNavigationMenu"]/div/a[contains(@class, "mobile-nav-link-active")]');
        $this->assertCount(1, iterator_to_array($activeItems), "Expected one active mobile menu item for {$url}.");
        $this->assertSame($expected, trim($activeItems->item(0)->lastElementChild->textContent));
        $this->assertStringNotContainsString('Lainnya', $items->item(0)->parentNode->textContent);
    }

    private function assertMobileNavigationLabels(string $html): void
    {
        $document = new \DOMDocument;
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);
        $xpath = new \DOMXPath($document);
        $items = $xpath->query('//nav[@id="mobileNavigationMenu"]/div/a');
        $labels = [];
        foreach ($items as $item) {
            $labels[] = trim($item->lastElementChild->textContent);
        }

        $this->assertSame(['Beranda', 'Tugas', 'Kebiasaan', 'Keuangan', 'Profil'], $labels);
    }

    private function assertSubnavTabActive(string $html, string $group, string $expected, string $url): void
    {
        $document = new \DOMDocument;
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        $document->loadHTML($html);
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);
        $xpath = new \DOMXPath($document);
        $tabs = $xpath->query('//nav[@aria-label="Sub-menu '.$group.'"]//a[@aria-current="page"]');

        $this->assertCount(1, iterator_to_array($tabs), "Expected one active sub-menu tab for {$url}.");
        $this->assertSame($expected, trim($tabs->item(0)->textContent));
    }
}
