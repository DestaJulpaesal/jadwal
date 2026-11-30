<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use App\Models\User;
use App\Enums\WalletType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RouteAccessSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_throttled_write_routes_return_too_many_requests(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->patch(route('settings.update'));
        }
        $this->patch(route('settings.update'))->assertStatus(429);

        $this->app['cache']->flush();

        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->post(route('user.tasks.store'), [
                'title' => 'Throttle task',
            ]);
        }
        $this->post(route('user.tasks.store'), [
            'title' => 'Throttle task',
        ])->assertStatus(429);
    }

    public function test_cross_user_money_actions_are_forbidden(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $wallet = $owner->wallets()->create([
            'name' => 'Dompet privat',
            'type' => WalletType::Cash,
        ]);
        $loan = $owner->loans()->create([
            'direction' => 'lent',
            'counterparty' => 'Teman',
            'amount' => 100_000,
            'loan_date' => '2026-11-01',
        ]);
        $obligation = $owner->obligations()->create([
            'kind' => 'installment',
            'title' => 'Cicilan',
            'amount' => 50_000,
            'wallet_id' => $wallet->id,
            'due_day' => 15,
            'starts_on' => '2026-11-01',
            'installments_total' => 2,
            'remind_days_before' => 3,
        ]);

        $this->actingAs($other);
        $this->patch(route('user.money.wallets.update', $wallet), ['name' => 'Diubah'])
            ->assertForbidden();
        $this->post(route('user.loans.repay', $loan), [
            'amount' => 10_000,
            'paid_on' => '2026-11-02',
            'wallet_id' => $wallet->id,
        ])->assertForbidden();
        $this->post(route('user.obligations.pay', $obligation), [
            'amount_paid' => 10_000,
            'paid_on' => '2026-11-02',
        ])->assertForbidden();

        $this->assertDatabaseHas('wallets', ['id' => $wallet->id, 'name' => 'Dompet privat']);
        $this->assertDatabaseCount('loan_repayments', 0);
        $this->assertDatabaseCount('obligation_payments', 0);
    }

    public function test_habit_get_pages_are_not_throttled_by_write_limits(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        for ($attempt = 1; $attempt <= 65; $attempt++) {
            $this->get(route('user.habits.index'))->assertOk();
        }
    }

    #[DataProvider('protectedUserRoutes')]
    public function test_guest_is_redirected_from_user_pages(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    #[DataProvider('protectedAdminRoutes')]
    public function test_guest_is_redirected_from_admin_pages(string $route): void
    {
        $this->get(route($route))->assertRedirect(route('login'));
    }

    public static function protectedUserRoutes(): array
    {
        return [
            ['user.dashboard'],
            ['user.calendar'],
            ['user.tasks.index'],
            ['user.habits.index'],
            ['user.goals.index'],
            ['user.money.index'],
            ['user.obligations.index'],
            ['user.loans.index'],
            ['user.reports.index'],
            ['user.search'],
            ['settings.edit'],
            ['profile.edit'],
        ];
    }

    public static function protectedAdminRoutes(): array
    {
        return [
            ['admin.dashboard'],
            ['admin.users.index'],
            ['admin.categories.index'],
        ];
    }
}
