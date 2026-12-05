<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_test_database_is_isolated_from_the_local_sqlite_file(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
    }

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('Masuk dulu,')
            ->assertSee('Pahlawan!')
            ->assertSee('Kembali ke beranda')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee('Buat akun baru')
            ->assertSee('href="#ey"', false)
            ->assertSee('data-password-hide-icon="#ui-eye-off"', false)
            ->assertDontSee('Lihat dulu isinya')
            ->assertSee('href="#mascot"', false)
            ->assertSee('href="#ml"', false)
            ->assertDontSee('Masuk dengan sidik jari');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
    }

    public function test_authenticated_users_are_redirected_to_their_role_dashboard_from_guest_pages(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user)->get(route('login'))->assertRedirect(route('user.dashboard'));
        $this->actingAs($admin)->get(route('login'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_unverified_users_can_access_the_dashboard_when_email_verification_is_disabled(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => null,
        ]);

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        Event::fake([Lockout::class]);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'rate-limit@example.test',
                'password' => 'wrong-password',
            ]);
        }

        $response = $this->post('/login', [
            'email' => 'rate-limit@example.test',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors('throttle');
        $message = $response->getSession()->get('errors')->getBag('default')->first('throttle');
        $this->assertMatchesRegularExpression(
            '/^Terlalu banyak percobaan masuk\\. Coba lagi dalam \\d+:\\d{2}\\.$/',
            $message
        );
        Event::assertDispatched(Lockout::class);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/')
            ->assertSessionHas('feedback.message', __('ui.login.logged_out'));
    }
}
