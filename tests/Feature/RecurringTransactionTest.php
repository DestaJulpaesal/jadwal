<?php

namespace Tests\Feature;

use App\Models\RecurringTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RecurringTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_recurring_transaction_can_be_created_and_archived(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $wallet = $user->wallets()->create([
            'name' => 'Utama',
            'type' => 'cash',
            'opening_balance' => 0,
        ]);

        $this->actingAs($user)
            ->post(route('user.money.recurring.store'), [
                'title' => 'Internet',
                'type' => 'expense',
                'amount' => 150000,
                'wallet_id' => $wallet->id,
                'frequency' => 'monthly',
                'interval' => 1,
                'starts_on' => '2026-12-10',
            ])
            ->assertRedirect();

        $recurring = RecurringTransaction::firstOrFail();
        $this->assertSame('Internet', $recurring->title);
        $this->assertSame('2026-12-10', $recurring->next_occurrence->toDateString());

        $this->actingAs($user)
            ->patch(route('user.money.recurring.archive', $recurring))
            ->assertRedirect();
        $this->assertNotNull($recurring->fresh()->archived_at);
    }

    public function test_due_recurring_transaction_is_generated_once(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'UTC'));
        $user = User::factory()->create([
            'timezone' => 'UTC',
            'is_active' => true,
        ]);
        $wallet = $user->wallets()->create([
            'name' => 'Utama',
            'type' => 'cash',
            'opening_balance' => 0,
        ]);
        $recurring = $user->recurringTransactions()->create([
            'title' => 'Gaji',
            'type' => 'income',
            'amount' => 5000000,
            'wallet_id' => $wallet->id,
            'frequency' => 'monthly',
            'interval' => 1,
            'starts_on' => '2026-12-10',
            'next_occurrence' => '2026-12-10',
        ]);

        $this->artisan('app:generate-recurring-transactions')->assertSuccessful();
        $this->artisan('app:generate-recurring-transactions')->assertSuccessful();

        $this->assertNotNull($recurring->fresh()->last_generated_on);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseHas('transactions', [
            'user_id' => $user->id,
            'wallet_id' => $wallet->id,
            'type' => 'income',
            'amount' => 5000000,
            'occurred_on' => '2026-12-10',
            'source_type' => 'recurring',
            'source_id' => $recurring->id,
        ]);
        $this->assertSame(
            '2027-01-10',
            $recurring->fresh()->next_occurrence->toDateString()
        );
    }

    public function test_recurring_transaction_stop_after_end_date(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-15 10:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'UTC', 'is_active' => true]);
        $wallet = $user->wallets()->create([
            'name' => 'Utama',
            'type' => 'cash',
            'opening_balance' => 0,
        ]);
        $recurring = $user->recurringTransactions()->create([
            'title' => 'Langganan',
            'type' => 'expense',
            'amount' => 99000,
            'wallet_id' => $wallet->id,
            'frequency' => 'daily',
            'interval' => 1,
            'starts_on' => '2026-12-10',
            'ends_on' => '2026-12-12',
            'next_occurrence' => '2026-12-10',
        ]);

        $this->artisan('app:generate-recurring-transactions')->assertSuccessful();

        $this->assertDatabaseCount('transactions', 3);
        $this->assertNotNull($recurring->fresh()->archived_at);
    }
}
