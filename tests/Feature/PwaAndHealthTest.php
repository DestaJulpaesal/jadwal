<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaAndHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_page_and_pwa_metadata_are_available(): void
    {
        $response = $this->get('/offline')->assertOk();
        $this->assertMatchesRegularExpression(
            '/^text\/html;\s*charset=utf-8$/i',
            (string) $response->headers->get('content-type')
        );

        $offlinePage = file_get_contents(public_path('offline.html'));
        $this->assertIsString($offlinePage);
        $this->assertStringContainsString('Kamu sedang offline', $offlinePage);
        $this->assertStringContainsString('offline-task-form', $offlinePage);
        $this->assertStringContainsString('src="/offline.js"', $offlinePage);
        $this->assertStringContainsString('prefers-color-scheme: dark', $offlinePage);
        $this->assertStringNotContainsString('href="/"', $offlinePage);
        $this->assertFileExists(public_path('offline.js'));

        $this->get('/')
            ->assertOk()
            ->assertSee('manifest.webmanifest')
            ->assertSee('apple-mobile-web-app-capable')
            ->assertSee('data-pwa-install', false)
            ->assertSee('id="pwa-install-status"', false)
            ->assertSee('data-pwa-ios-help', false)
            ->assertSee('Pasang aplikasi');

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertIsArray($manifest);
        $this->assertSame('/dashboard?source=pwa', $manifest['start_url']);
        $this->assertSame('standalone', $manifest['display']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $serviceWorker = file_get_contents(public_path('sw.js'));
        $this->assertIsString($serviceWorker);
        $this->assertStringContainsString("crypto.subtle.digest('SHA-256'", $serviceWorker);
        $this->assertStringContainsString("const CACHE_METADATA_NAME = 'jadwal-cache-metadata'", $serviceWorker);
        $this->assertStringNotContainsString("const CACHE_VERSION = 'v1'", $serviceWorker);
        $this->assertStringNotContainsString('CLEAR_DYNAMIC_CACHES', $serviceWorker);
        $this->assertStringContainsString("request.method !== 'GET'", $serviceWorker);
        $this->assertStringContainsString("request.mode === 'navigate'", $serviceWorker);
        $this->assertStringContainsString('HASHED_ASSET.test(url.pathname)', $serviceWorker);
        $this->assertStringContainsString("STATIC_FILES = ['/offline.html', '/offline.js']", $serviceWorker);
        $this->assertStringContainsString("const OUTBOX_DATABASE_NAME = 'jadwal-offline-outbox'", $serviceWorker);
        $this->assertStringContainsString("event.tag === 'jadwal-offline-outbox'", $serviceWorker);
        $this->assertStringNotContainsString('cache.put(request,', $serviceWorker);
        $this->assertStringNotContainsString('CLEAR_DYNAMIC_CACHES', (string) file_get_contents(resource_path('js/pwa.js')));

        $this->actingAs(User::factory()->create())
            ->get(route('user.more'))
            ->assertRedirect(route('profile.edit'));

        $user = User::factory()->create();
        $this->actingAs($user)
            ->getJson(route('user.sync.token'))
            ->assertOk()
            ->assertJson(['user_id' => $user->id])
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->get(route('user.application'))
            ->assertOk()
            ->assertSee('data-pwa-install', false)
            ->assertSee('Terapkan pembaruan')
            ->assertDontSee('id="pwa-install-banner"', false)
            ->assertDontSee('id="pwa-update-banner"', false);
    }

    public function test_health_check_reports_database_availability_without_details(): void
    {
        $this->get('/up')
            ->assertOk()
            ->assertExactJson(['status' => 'ok'])
            ->assertHeader('X-Request-Id');
    }

    public function test_private_areas_are_disallowed_and_hashed_assets_are_cacheable(): void
    {
        $robots = (string) file_get_contents(public_path('robots.txt'));
        foreach (['/dashboard', '/admin', '/profile', '/settings'] as $path) {
            $this->assertStringContainsString('Disallow: '.$path, $robots);
        }

        $htaccess = (string) file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('^/build/assets/[^/]+-[A-Za-z0-9_-]{8}', $htaccess);
        $this->assertStringContainsString(
            'Header set Cache-Control "public, max-age=31536000, immutable" env=immutable_vite_asset',
            $htaccess
        );
    }
}
