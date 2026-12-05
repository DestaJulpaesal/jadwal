<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_can_be_disabled(): void
    {
        config(['auth.registration_enabled' => false]);

        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('Hari baru,')
            ->assertSee('Buat akun')
            ->assertSee('register-form')
            ->assertSee('data-password-checklist', false)
            ->assertSee('data-password-toggle', false)
            ->assertSee('href="#ey"', false)
            ->assertSee('data-password-hide-icon="#ui-eye-off"', false)
            ->assertSee('Hari lebih tertata')
            ->assertSee('Kembali ke beranda')
            ->assertSee('href="'.route('home').'"', false)
            ->assertSee(route('login'));

        $content = $response->getContent();
        $this->assertSame(1, preg_match_all('/<ul\b[^>]*\bdata-password-checklist(?:="[^"]*")?/', $content));
        $this->assertSame(2, preg_match_all('/<button\b[^>]*\bdata-password-toggle(?:="[^"]*")?/', $content));
    }

    public function test_new_users_can_register(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role' => 'admin',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(RouteServiceProvider::HOME);
        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('user', $user->role);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertNotNull($user->money_presets_seeded_at);
        $this->assertSame(
            array_sum(array_map('count', config('presets.money_categories'))),
            $user->moneyCategories()->count()
        );
        Notification::assertNothingSent();
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Injected Admin',
            'email' => 'injected@example.com',
            'password' => 'password',
            'role' => 'admin',
        ]);

        $this->assertNull($user->role);
    }

    public function test_registered_users_can_log_out_and_log_back_in(): void
    {
        $credentials = [
            'name' => 'Persistent User',
            'email' => 'persistent@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ];

        $this->post('/register', $credentials)->assertRedirect(RouteServiceProvider::HOME);
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();

        $this->post('/login', [
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ])->assertRedirect(RouteServiceProvider::HOME);
        $this->assertAuthenticated();
    }

    public function test_registration_is_rate_limited_by_ip(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/register', []);
        }

        $response = $this->post('/register', []);

        $response->assertStatus(429);
    }

    public function test_registration_requires_a_mixed_case_password_with_a_number(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'lowercaseonly',
            'password_confirmation' => 'lowercaseonly',
        ]);

        $response->assertRedirect('/register')->assertSessionHasErrors('password');

        $passwordError = $response->getSession()->get('errors')->first('password');
        $this->assertStringContainsString(
            __('validation.password.mixed', ['attribute' => 'kata sandi']),
            $passwordError
        );
    }
}
