<?php

namespace Tests\Feature;

use App\Enums\MoneyCategoryType;
use App\Enums\TransactionType;
use App\Enums\WalletType;
use App\Models\User;
use Illuminate\Support\Carbon;
use App\Models\Wallet;
use App\Services\BudgetProgress;
use App\Services\LoanBalance;
use App\Services\MonthlyCategoryReport;
use App\Services\MonthlySummary;
use App\Services\ObligationSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class MoneyControllerSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_wallet_section_does_not_compute_other_monthly_summaries(): void
    {
        foreach ([
            MonthlySummary::class => 'forMonth',
            MonthlyCategoryReport::class => 'topExpenses',
            ObligationSchedule::class => 'duePeriods',
            LoanBalance::class => 'remaining',
        ] as $service => $method) {
            $mock = Mockery::mock($service);
            $mock->shouldNotReceive($method);
            $this->app->instance($service, $mock);
        }

        $budgetProgress = Mockery::mock(BudgetProgress::class);
        $budgetProgress->shouldReceive('forMonth')->once()->andReturn(collect());
        $this->app->instance(BudgetProgress::class, $budgetProgress);

        $this->actingAs(User::factory()->create())
            ->get(route('user.money.index', ['section' => 'wallets']))
            ->assertOk();
    }

    public function test_monthly_net_explains_why_it_differs_from_wallet_balance_changes(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.money.index', ['section' => 'overview']))
            ->assertOk()
            ->assertSee(__('ui.money.monthly_net_help'));
    }

    public function test_active_negative_wallets_show_a_warning_but_archived_wallets_do_not(): void
    {
        $user = User::factory()->create();
        Wallet::factory()->for($user)->create([
            'name' => 'Dompet minus',
            'opening_balance' => -5000,
        ]);
        Wallet::factory()->for($user)->create([
            'name' => 'Dompet arsip',
            'opening_balance' => -2000,
            'archived_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('user.money.index', ['section' => 'wallets']))
            ->assertOk()
            ->assertSee(__('ui.money.negative_wallets_title'))
            ->assertSee('Dompet minus')
            ->assertDontSee('Dompet arsip');

        $this->get(route('user.money.index', ['section' => 'wallets', 'status' => 'archived']))
            ->assertOk()
            ->assertDontSee(__('ui.money.negative_wallets_title'));
    }

    public function test_transaction_dates_stay_within_supported_range(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27 12:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $wallet = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash]);
        $payload = [
            'wallet_id' => $wallet->id,
            'type' => TransactionType::Expense->value,
            'amount' => '10000',
            'occurred_on' => '1999-12-31',
        ];

        $this->actingAs($user)->post(route('user.money.transactions.store'), $payload)
            ->assertSessionHasErrors('occurred_on');
        $this->assertDatabaseCount('transactions', 0);

        $payload['occurred_on'] = '2000-01-01';
        $this->post(route('user.money.transactions.store'), $payload)->assertSessionHasNoErrors();

        $payload['occurred_on'] = now('Asia/Jakarta')->addYear()->toDateString();
        $this->post(route('user.money.transactions.store'), $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('transactions', 2);

        $payload['occurred_on'] = now('Asia/Jakarta')->addYear()->addDay()->toDateString();
        $this->actingAs($user)->post(route('user.money.transactions.store'), $payload)
            ->assertSessionHasErrors('occurred_on');
        $this->assertDatabaseCount('transactions', 2);
    }

    public function test_transactions_are_grouped_by_date_and_actions_are_in_a_bottom_sheet(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash]);
        $category = $user->moneyCategories()->create([
            'name' => 'Makan',
            'type' => MoneyCategoryType::Expense,
        ]);
        foreach (['2026-11-18' => 'Makan malam', '2026-11-17' => 'Sarapan'] as $date => $note) {
            $user->transactions()->create([
                'wallet_id' => $wallet->id,
                'money_category_id' => $category->id,
                'type' => TransactionType::Expense,
                'amount' => 25_000,
                'occurred_on' => $date,
                'note' => $note,
            ]);
        }

        $this->actingAs($user)
            ->get(route('user.money.index', ['section' => 'transactions', 'month' => '2026-11']))
            ->assertOk()
            ->assertSeeInOrder([
                Carbon::parse('2026-11-18')->translatedFormat('l, j F Y'),
                'Makan malam',
                Carbon::parse('2026-11-17')->translatedFormat('l, j F Y'),
                'Sarapan',
            ])
            ->assertSee('Aksi transaksi: Makan')
            ->assertSee('tabular-nums', false);
    }

    public function test_transaction_filters_apply_to_results_and_daily_totals(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash]);
        $otherWallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank]);
        $expense = $user->moneyCategories()->create(['name' => 'Makan', 'type' => MoneyCategoryType::Expense]);
        $income = $user->moneyCategories()->create(['name' => 'Gaji', 'type' => MoneyCategoryType::Income]);

        foreach ([
            [$wallet, $expense, TransactionType::Expense, 25_000, 'Makan siang'],
            [$wallet, $expense, TransactionType::Expense, 15_000, 'Makan malam'],
            [$wallet, $income, TransactionType::Income, 100_000, 'Gaji bulanan'],
        ] as [$transactionWallet, $category, $type, $amount, $note]) {
            $user->transactions()->create([
                'wallet_id' => $transactionWallet->id,
                'money_category_id' => $category->id,
                'type' => $type,
                'amount' => $amount,
                'occurred_on' => '2026-11-18',
                'note' => $note,
            ]);
        }
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'to_wallet_id' => $otherWallet->id,
            'type' => TransactionType::Transfer,
            'amount' => 10_000,
            'occurred_on' => '2026-11-18',
            'note' => 'Pindah tabungan',
        ]);

        $this->actingAs($user)
            ->get(route('user.money.index', [
                'section' => 'transactions',
                'month' => '2026-11',
                'wallet_id' => $wallet->id,
                'category_id' => $expense->id,
                'type' => TransactionType::Expense->value,
                'search' => 'malam',
            ]))
            ->assertOk()
            ->assertSee('4 filter aktif')
            ->assertSee('Makan malam')
            ->assertDontSee('Makan siang')
            ->assertViewHas('dailyTotals', fn ($totals) => (int) $totals['2026-11-18']->expense === 15_000
                && (int) $totals['2026-11-18']->income === 0
                && (int) $totals['2026-11-18']->transfers === 0)
            ->assertViewHas('transactions', fn ($transactions) => $transactions->total() === 1);
    }

    public function test_legacy_money_report_section_redirects_to_the_dedicated_report(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('user.money.index', ['section' => 'reports', 'month' => '2026-11']))
            ->assertRedirect(route('user.reports.index', ['month' => '2026-11']));
    }
}
