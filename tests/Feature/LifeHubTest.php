<?php

namespace Tests\Feature;

use App\Enums\GoalStatus;
use App\Enums\HabitFrequency;
use App\Enums\HabitLogStatus;
use App\Enums\MoneyCategoryType;
use App\Enums\TransactionType;
use App\Enums\WalletType;
use App\Mail\DailyDigestMail;
use App\Models\Goal;
use App\Models\GoalUpdate;
use App\Models\Habit;
use App\Models\HabitLog;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\MoneyCategory;
use App\Models\Obligation;
use App\Models\ObligationPayment;
use App\Models\Transaction;
use App\Models\User;
use App\Services\GoalProgress;
use App\Services\MonthlySummary;
use App\Services\WalletBalance;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LifeHubTest extends TestCase
{
    use RefreshDatabase;

    public function test_habits_are_owner_scoped_and_daily_check_ins_can_be_cancelled(): void
    {
        $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $other = User::factory()->create();
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));

        $this->actingAs($owner)->post(route('user.habits.store'), [
            'title' => 'Belajar bahasa Inggris',
            'frequency' => 'daily',
            'starts_on' => '2026-11-01',
            'goal_value' => 30,
            'goal_unit' => 'menit',
        ])->assertRedirect(route('user.habits.index'));

        $habit = $owner->habits()->firstOrFail();
        $this->actingAs($other)->get(route('user.habits.edit', $habit))->assertForbidden();

        $this->actingAs($owner)->post(route('user.habits.check-in', $habit), [
            'status' => 'done',
            'log_date' => '2026-11-01',
        ])->assertRedirect();
        $this->assertDatabaseHas('habit_logs', [
            'user_id' => $owner->id,
            'habit_id' => $habit->id,
            'log_date' => '2026-11-01',
            'status' => HabitLogStatus::Done->value,
            'value' => 30,
        ]);

        $this->delete(route('user.habits.check-in.cancel', $habit), ['log_date' => '2026-11-01'])
            ->assertRedirect();
        $this->assertSoftDeleted('habit_logs', ['habit_id' => $habit->id, 'log_date' => '2026-11-01']);

        $owner->habits()->create([
            'title' => 'Membaca buku',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-11-01',
        ]);
        $content = $this->actingAs($owner)->get(route('user.habits.index'))->assertOk()->getContent();
        $this->assertSame(2, preg_match_all('/<button\b[^>]*\bdata-shared-action-trigger(?:="[^"]*")?/', $content));
        $this->assertSame(1, preg_match_all('/<section\b[^>]*\bdata-shared-action-sheet(?:="[^"]*")?/', $content));
        $this->assertSame(1, preg_match_all('/<form\b[^>]*\bdata-shared-confirm-form(?:="[^"]*")?/', $content));
        $this->assertStringNotContainsString('data-modal-name="habit-actions-', $content);
    }

    public function test_habit_check_in_supports_json_for_progressive_enhancement(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $habit = $user->habits()->create([
            'title' => 'Jalan kaki',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-11-01',
        ]);

        $response = $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->post(route('user.habits.check-in', $habit), [
                'status' => 'done',
                'log_date' => '2026-11-01',
            ]);

        $response->assertOk()->assertJson([
            'message' => 'Catatan kebiasaan berhasil disimpan.',
            'status' => 'done',
        ]);
        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2026-11-01',
            'status' => HabitLogStatus::Done->value,
        ]);

        $cancelResponse = $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->delete(route('user.habits.check-in.cancel', $habit), ['log_date' => '2026-11-01'])
            ->assertOk()
            ->assertJson([
                'message' => 'Tanda selesai dibatalkan.',
                'status' => 'cancelled',
            ]);
        $this->assertSoftDeleted('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2026-11-01',
        ]);
        $this->post($cancelResponse->json('undo.url'))->assertRedirect();
        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2026-11-01',
            'deleted_at' => null,
        ]);
    }

    public function test_habit_check_ins_reject_future_dates_and_dates_more_than_seven_days_old(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $habit = $user->habits()->create([
            'title' => 'Olahraga',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
        ]);

        foreach (['2026-11-02', '2026-10-24'] as $date) {
            $this->actingAs($user)->post(route('user.habits.check-in', $habit), [
                'status' => 'done',
                'log_date' => $date,
            ])->assertUnprocessable();
        }
        $this->assertDatabaseCount('habit_logs', 0);
    }

    public function test_wallet_transactions_transfers_and_monthly_summary_use_integer_rupiah(): void
    {
        $user = User::factory()->create();
        $cash = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash, 'opening_balance' => 2_000_000]);
        $bank = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank]);
        $food = $user->moneyCategories()->create(['name' => 'Makan', 'type' => MoneyCategoryType::Expense]);
        $income = $user->moneyCategories()->create(['name' => 'Gaji', 'type' => MoneyCategoryType::Income]);

        $this->actingAs($user)->post(route('user.money.transactions.store'), [
            'type' => 'expense',
            'amount' => '150.000',
            'wallet_id' => $cash->id,
            'money_category_id' => $food->id,
            'occurred_on' => '2026-11-01',
        ])->assertRedirect();
        $this->post(route('user.money.transactions.store'), [
            'type' => 'income',
            'amount' => '1.500.000',
            'wallet_id' => $cash->id,
            'money_category_id' => $income->id,
            'occurred_on' => '2026-11-02',
        ])->assertRedirect();
        $this->post(route('user.money.transactions.store'), [
            'type' => 'transfer',
            'amount' => '500.000',
            'wallet_id' => $cash->id,
            'to_wallet_id' => $bank->id,
            'occurred_on' => '2026-11-03',
        ])->assertRedirect();

        $balances = app(WalletBalance::class);
        $this->assertSame(2_850_000, $balances->forWallet($cash));
        $this->assertSame(500_000, $balances->forWallet($bank));
        $this->assertSame(
            ['income' => 1_500_000, 'expense' => 150_000, 'net' => 1_350_000],
            app(MonthlySummary::class)->forMonth($user, '2026-11')
        );
    }

    public function test_manual_transactions_can_be_edited_without_breaking_wallet_balances(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $wallet = $owner->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash, 'opening_balance' => 100_000]);
        $otherWallet = $owner->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank]);
        $transaction = $owner->transactions()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::Expense,
            'amount' => 25_000,
            'occurred_on' => '2026-11-02',
        ]);

        $this->actingAs($owner)->get(route('user.money.transactions.edit', $transaction))->assertOk();
        $this->actingAs($other)->get(route('user.money.transactions.edit', $transaction))->assertForbidden();

        $this->actingAs($owner)->patch(route('user.money.transactions.update', $transaction), [
            'type' => TransactionType::Income->value,
            'amount' => '35.000',
            'wallet_id' => $otherWallet->id,
            'occurred_on' => '2026-12-03',
            'note' => 'Pengembalian',
        ])->assertRedirect(route('user.money.index', ['section' => 'transactions', 'month' => '2026-12']));

        $this->assertSame(100_000, app(WalletBalance::class)->forWallet($wallet));
        $this->assertSame(35_000, app(WalletBalance::class)->forWallet($otherWallet));
        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'type' => TransactionType::Income->value,
            'amount' => 35_000,
            'wallet_id' => $otherWallet->id,
        ]);
    }

    public function test_money_views_provide_separate_tabs_and_quick_add_forms(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash]);
        $category = $user->moneyCategories()->create(['name' => 'Makan', 'type' => MoneyCategoryType::Expense]);
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'money_category_id' => $category->id,
            'type' => TransactionType::Expense,
            'amount' => 25_000,
            'occurred_on' => now()->toDateString(),
        ]);

        $content = $this->actingAs($user)
            ->get(route('user.money.index', ['section' => 'transactions']))
            ->assertOk()
            ->assertSee('Catat transaksi')
            ->assertSee('Scan struk')
            ->assertSee('transaction-create')
            ->assertSee('data-receipt-scan')
            ->assertSee('Foto struk')
            ->assertSeeInOrder([
                'Jenis transaksi',
                'Nominal',
                'Dompet',
                'Tanggal transaksi',
                'Kategori',
                'Catatan',
                'Scan struk (opsional)',
            ])
            ->assertDontSee('onchange=')
            ->getContent();

        $this->assertSame(1, preg_match_all('/<button\b[^>]*\bdata-shared-action-trigger(?:="[^"]*")?/', $content));
        $this->assertSame(1, preg_match_all('/<section\b[^>]*\bdata-shared-action-sheet(?:="[^"]*")?/', $content));
        $this->assertSame(1, preg_match_all('/<form\b[^>]*\bdata-shared-confirm-form(?:="[^"]*")?/', $content));

        $this->get(route('user.money.index', ['section' => 'wallets']))
            ->assertOk()
            ->assertSee('Tambah dompet')
            ->assertSee('Dompet tunai')
            ->assertSee('SeaBank')
            ->assertSee('BNI')
            ->assertSee('BRI')
            ->assertSee('ShopeePay')
            ->assertSee('CIMB Niaga')
            ->assertSee('images/wallets/seabank-app.png')
            ->assertSee('images/wallets/bni.png')
            ->assertSee('images/wallets/bri.png')
            ->assertSee('images/wallets/dana.png')
            ->assertSee('images/wallets/ovo.png')
            ->assertSee('images/wallets/bca.svg')
            ->assertSee('alt=""', false)
            ->assertSee('Pilih bank')
            ->assertSee('Pilih e-wallet')
            ->assertSee('money-category-create');
    }

    public function test_monthly_report_compares_months_and_lists_largest_expense_categories(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank]);
        $food = $user->moneyCategories()->create(['name' => 'Makan', 'type' => MoneyCategoryType::Expense]);
        $travel = $user->moneyCategories()->create(['name' => 'Transportasi', 'type' => MoneyCategoryType::Expense]);
        $salary = $user->moneyCategories()->create(['name' => 'Gaji', 'type' => MoneyCategoryType::Income]);
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'money_category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount' => 100_000,
            'occurred_on' => '2026-10-10',
        ]);
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'money_category_id' => $food->id,
            'type' => TransactionType::Expense,
            'amount' => 120_000,
            'occurred_on' => '2026-11-10',
        ]);
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'money_category_id' => $travel->id,
            'type' => TransactionType::Expense,
            'amount' => 80_000,
            'occurred_on' => '2026-11-11',
        ]);
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'money_category_id' => $salary->id,
            'type' => TransactionType::Income,
            'amount' => 1_000_000,
            'occurred_on' => '2026-11-12',
        ]);

        $this->actingAs($user)->get(route('user.reports.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Makan')
            ->assertSee('Transportasi')
            ->assertSee('Gaji')
            ->assertSee('Tren pemasukan dan pengeluaran')
            ->assertSee('Enam bulan hingga November 2026')
            ->assertSee('100% lebih tinggi');
    }

    public function test_monthly_money_ranges_are_correct_on_the_last_day_of_the_month(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $wallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank]);
        $periods = [
            ['2026-11-15', 110_000, 'November'],
            ['2026-12-15', 120_000, 'Desember'],
            ['2026-02-15', 220_000, 'Februari'],
            ['2027-03-15', 320_000, 'Maret'],
            ['2026-04-15', 440_000, 'April'],
            ['2026-05-15', 550_000, 'Mei'],
        ];

        foreach ($periods as [$date, $amount, $name]) {
            $category = $user->moneyCategories()->create([
                'name' => $name,
                'type' => MoneyCategoryType::Expense,
            ]);
            $user->transactions()->create([
                'wallet_id' => $wallet->id,
                'money_category_id' => $category->id,
                'type' => TransactionType::Expense,
                'amount' => $amount,
                'occurred_on' => $date,
            ]);
        }

        $cases = [
            [
                'today' => '2026-12-31',
                'route' => 'user.reports.index',
                'query' => ['month' => '2026-11'],
                'previous' => '2026-10',
                'amount' => 110_000,
                'category' => 'November',
                'summary' => 'current',
                'categories' => 'categories',
            ],
            [
                'today' => '2027-03-31',
                'route' => 'user.reports.index',
                'query' => ['month' => '2026-02'],
                'previous' => '2026-01',
                'amount' => 220_000,
                'category' => 'Februari',
                'summary' => 'current',
                'categories' => 'categories',
            ],
            [
                'today' => '2026-05-31',
                'route' => 'user.reports.index',
                'query' => ['month' => '2026-04'],
                'previous' => '2026-03',
                'amount' => 440_000,
                'category' => 'April',
                'summary' => 'current',
                'categories' => 'categories',
            ],
        ];

        foreach ($cases as $case) {
            $this->travelTo(\Illuminate\Support\Carbon::parse($case['today'].' 12:00:00', 'UTC'));

            $this->actingAs($user)
                ->get(route($case['route'], $case['query']))
                ->assertOk()
                ->assertViewHas('previousMonth', $case['previous'])
                ->assertViewHas($case['summary'], fn (array $summary) => $summary['expense'] === $case['amount'])
                ->assertViewHas($case['categories'], fn ($categories) => $categories->count() === 1
                    && $categories->first()->category_name === $case['category']
                    && (int) $categories->first()->total === $case['amount']);
        }
    }

    public function test_wallets_allow_a_negative_opening_balance(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('user.money.wallets.store'), [
            'name' => 'Kartu kredit',
            'type' => WalletType::Bank->value,
            'opening_balance' => '-150.000',
        ])->assertRedirect();

        $wallet = $user->wallets()->firstOrFail();
        $this->assertSame(-150_000, $wallet->opening_balance);
        $this->assertSame(-150_000, app(WalletBalance::class)->forWallet($wallet));
    }

    public function test_users_cannot_attach_other_users_wallets_or_categories(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();
        $wallet = $owner->wallets()->create(['name' => 'Private', 'type' => WalletType::Bank]);
        $category = $owner->moneyCategories()->create(['name' => 'Private', 'type' => MoneyCategoryType::Expense]);

        $this->actingAs($user)->post(route('user.money.transactions.store'), [
            'type' => TransactionType::Expense->value,
            'amount' => 1000,
            'wallet_id' => $wallet->id,
            'money_category_id' => $category->id,
            'occurred_on' => '2026-11-01',
        ])->assertSessionHasErrors(['wallet_id', 'money_category_id']);

        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_obligation_payments_and_transactions_are_atomic_and_reversible(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $wallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank, 'opening_balance' => 2_000_000]);
        $category = $user->moneyCategories()->create(['name' => 'Tagihan', 'type' => MoneyCategoryType::Expense]);

        $this->actingAs($user)->post(route('user.obligations.store'), [
            'kind' => 'bill',
            'title' => 'Listrik',
            'amount' => '250.000',
            'due_day' => 15,
            'starts_on' => '2026-11-01',
            'remind_days_before' => 3,
            'wallet_id' => $wallet->id,
            'money_category_id' => $category->id,
        ])->assertRedirect();
        $obligation = $user->obligations()->firstOrFail();

        $this->post(route('user.obligations.pay', $obligation), [
            'due_on' => '2026-10-15',
            'paid_on' => '2026-11-01',
            'amount_paid' => '100.000',
        ])->assertUnprocessable();
        $this->post(route('user.obligations.pay', $obligation), [
            'due_on' => '2026-11-15',
            'paid_on' => '1999-12-31',
            'amount_paid' => '250.000',
        ])->assertSessionHasErrors('paid_on');
        $this->post(route('user.obligations.pay', $obligation), [
            'due_on' => '2026-11-15',
            'paid_on' => '2026-11-15',
            'amount_paid' => '250.000',
            'wallet_id' => $wallet->id,
        ])->assertRedirect();
        $payment = $user->obligationPayments()->firstOrFail();
        $this->assertSame('obligation_payment', $payment->transaction->source_type);
        $this->assertSame(1_750_000, app(WalletBalance::class)->forWallet($wallet));
        $this->assertSame(250_000, app(MonthlySummary::class)->forMonth($user, '2026-11')['expense']);

        $transactionId = $payment->transaction_id;
        $this->delete(route('user.obligations.payments.cancel', [$obligation, $payment]))->assertRedirect();
        $this->assertSoftDeleted('obligation_payments', ['id' => $payment->id]);
        $this->post(route('user.obligations.payments.restore', [$obligation, $payment]))->assertRedirect();
        $this->assertDatabaseHas('obligation_payments', ['id' => $payment->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('transactions', ['id' => $transactionId, 'deleted_at' => null]);
        $this->assertSame(250_000, app(MonthlySummary::class)->forMonth($user, '2026-11')['expense']);
    }

    public function test_loan_and_repayment_dates_do_not_precede_the_supported_range(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-11 03:00:00', 'UTC'));
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank]);

        $this->actingAs($user)->post(route('user.loans.store'), [
            'direction' => 'lent',
            'counterparty' => 'Budi',
            'amount' => '100.000',
            'loan_date' => '1999-12-31',
            'wallet_id' => $wallet->id,
        ])->assertSessionHasErrors('loan_date');
        $this->assertDatabaseCount('loans', 0);

        $loan = $user->loans()->create([
            'direction' => 'lent',
            'counterparty' => 'Budi',
            'amount' => 100_000,
            'loan_date' => '2026-11-01',
        ]);
        $this->post(route('user.loans.repay', $loan), [
            'amount' => '10.000',
            'paid_on' => '1999-12-31',
            'wallet_id' => $wallet->id,
        ])->assertSessionHasErrors('paid_on');
        $this->assertDatabaseCount('loan_repayments', 0);
    }

    public function test_obligation_edits_preserve_locked_schedule_after_a_payment(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $wallet = $owner->wallets()->create([
            'name' => 'Bank',
            'type' => WalletType::Bank,
            'opening_balance' => 2_000_000,
        ]);
        $obligation = $owner->obligations()->create([
            'kind' => 'installment',
            'title' => 'Cicilan laptop',
            'amount' => 500_000,
            'wallet_id' => $wallet->id,
            'due_day' => 15,
            'starts_on' => '2026-01-15',
            'installments_total' => 12,
            'remind_days_before' => 3,
        ]);
        $owner->obligationPayments()->create([
            'obligation_id' => $obligation->id,
            'due_on' => '2026-01-15',
            'paid_on' => '2026-01-15',
            'amount_paid' => 500_000,
        ]);

        $this->actingAs($owner)->get(route('user.obligations.edit', $obligation))
            ->assertOk()
            ->assertSee('dikunci');
        $this->actingAs($other)->patch(route('user.obligations.update', $obligation), [
            'title' => 'Tidak boleh',
            'amount' => 1,
            'remind_days_before' => 3,
        ])->assertForbidden();

        $this->actingAs($owner)->patch(route('user.obligations.update', $obligation), [
            'title' => 'Cicilan komputer',
            'amount' => '600.000',
            'due_day' => 1,
            'starts_on' => '2026-04-01',
            'installments_total' => 2,
            'remind_days_before' => 5,
            'note' => 'Perubahan jadwal ditahan',
        ])->assertRedirect(route('user.obligations.index'));

        $this->assertDatabaseHas('obligations', [
            'id' => $obligation->id,
            'title' => 'Cicilan komputer',
            'amount' => 600_000,
            'due_day' => 15,
            'starts_on' => '2026-01-15',
            'installments_total' => 12,
        ]);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame(2_000_000, app(WalletBalance::class)->forWallet($wallet));
    }

    public function test_unpaid_obligations_are_shown_as_planned_money_expenses(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $user->obligations()->create([
            'kind' => 'bill',
            'title' => 'Internet',
            'amount' => 275_000,
            'due_day' => 20,
            'starts_on' => '2026-11-01',
            'remind_days_before' => 3,
        ]);

        $this->actingAs($user)
            ->get(route('user.money.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Rencana pengeluaran')
            ->assertSee('Internet')
            ->assertSee(rupiah(275_000));
    }

    public function test_outstanding_loans_due_this_month_are_shown_as_planned_money_flows(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-05 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $user->loans()->create([
            'direction' => 'lent',
            'counterparty' => 'Budi',
            'amount' => 1_000_000,
            'loan_date' => '2026-10-01',
            'due_on' => '2026-11-20',
        ]);

        $this->actingAs($user)
            ->get(route('user.money.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Rencana utang dan piutang')
            ->assertSee('Budi')
            ->assertSee(rupiah(1_000_000));
    }

    public function test_unpaid_overdue_loans_are_included_in_the_current_month_plan(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-20 12:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'UTC']);
        $overdue = $user->loans()->create([
            'direction' => 'borrowed',
            'counterparty' => 'Pinjaman terlambat',
            'amount' => 1_000_000,
            'loan_date' => '2026-08-01',
            'due_on' => '2026-10-15',
        ]);
        $user->loanRepayments()->create([
            'loan_id' => $overdue->id,
            'amount' => 250_000,
            'paid_on' => '2026-11-01',
        ]);
        $user->loans()->create([
            'direction' => 'lent',
            'counterparty' => 'Piutang bulan ini',
            'amount' => 500_000,
            'loan_date' => '2026-10-01',
            'due_on' => '2026-11-25',
        ]);
        $paid = $user->loans()->create([
            'direction' => 'lent',
            'counterparty' => 'Piutang lunas',
            'amount' => 100_000,
            'loan_date' => '2026-08-01',
            'due_on' => '2026-10-01',
        ]);
        $user->loanRepayments()->create([
            'loan_id' => $paid->id,
            'amount' => 100_000,
            'paid_on' => '2026-10-01',
        ]);

        $this->actingAs($user)
            ->get(route('user.money.index', ['month' => '2026-11']))
            ->assertOk()
            ->assertSee('Pinjaman terlambat')
            ->assertSee('Terlambat')
            ->assertSee(rupiah(750_000))
            ->assertSee('Piutang bulan ini')
            ->assertDontSee('Piutang lunas')
            ->assertViewHas('plannedLoans', fn ($loans) => $loans->contains(
                fn ($loan) => $loan->is($overdue)
                    && $loan->planned_amount === 750_000
                    && $loan->planned_status === 'overdue'
            ));

        $this->get(route('user.money.index', ['month' => '2026-12']))
            ->assertOk()
            ->assertDontSee('Pinjaman terlambat');
    }

    public function test_money_category_names_are_case_insensitive_and_archived_categories_restore_by_name(): void
    {
        $user = User::factory()->create();
        $food = $user->moneyCategories()->create([
            'name' => 'Makan',
            'type' => MoneyCategoryType::Expense,
        ]);
        $transport = $user->moneyCategories()->create([
            'name' => 'Transportasi',
            'type' => MoneyCategoryType::Expense,
        ]);

        $this->actingAs($user)
            ->post(route('user.money.categories.store'), [
                'name' => 'makan',
                'type' => MoneyCategoryType::Expense->value,
            ])
            ->assertSessionHasErrors('name');

        $food->update(['archived_at' => now()]);
        $this->post(route('user.money.categories.store'), [
            'name' => 'MAKAN',
            'type' => MoneyCategoryType::Expense->value,
        ])->assertRedirect();
        $this->assertNull($food->fresh()->archived_at);
        $this->assertDatabaseCount('money_categories', 2);

        $this->patch(route('user.money.categories.update', $food), ['name' => 'transportasi'])
            ->assertSessionHasErrors('name');
        $this->assertSame('makan', $food->fresh()->name_normalized);
        $this->assertSame('transportasi', $transport->fresh()->name_normalized);
    }

    public function test_obligation_periods_show_status_and_only_allow_the_oldest_due_period(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $this->actingAs($user)->post(route('user.obligations.store'), [
            'kind' => 'bill',
            'title' => 'Tagihan bulanan',
            'amount' => '100.000',
            'due_day' => 15,
            'starts_on' => '2026-09-01',
            'remind_days_before' => 3,
        ])->assertRedirect();
        $obligation = $user->obligations()->firstOrFail();

        $this->get(route('user.obligations.index'))
            ->assertOk()
            ->assertSee('Terlambat')
            ->assertSee('Belum jatuh tempo')
            ->assertSee('data-due="2026-09-15"', false);

        $this->post(route('user.obligations.pay', $obligation), [
            'due_on' => '2026-11-15',
            'paid_on' => '2026-11-01',
            'amount_paid' => '100.000',
        ])->assertUnprocessable();
        $this->assertDatabaseCount('obligation_payments', 0);
    }

    public function test_all_life_hub_pages_render_for_an_active_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            'user.tasks.index',
            'user.habits.index',
            'user.money.index',
            'user.obligations.index',
            'user.loans.index',
            'user.goals.index',
            'user.reports.index',
        ] as $route) {
            $this->get(route($route))->assertOk();
        }
    }

    public function test_active_goals_are_summarized_on_the_dashboard(): void
    {
        $user = User::factory()->create();
        $user->goals()->create([
            'title' => 'Dana darurat',
            'type' => 'number',
            'target_value' => 10,
            'start_value' => 2,
            'unit' => 'juta',
            'status' => 'active',
        ]);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Target aktif')
            ->assertSee('Dana darurat')
            ->assertSee('0%');
    }

    public function test_dashboard_has_notification_and_search_access(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Buka bagian Perlu perhatian')
            ->assertSee('notification-icon-wrap')
            ->assertSee('Cari')
            ->assertSee(route('user.search'));
    }

    public function test_money_page_query_count_does_not_grow_with_transaction_rows(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash]);
        $category = $user->moneyCategories()->create(['name' => 'Makan', 'type' => MoneyCategoryType::Expense]);
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'money_category_id' => $category->id,
            'type' => TransactionType::Expense,
            'amount' => 1000,
            'occurred_on' => '2026-11-01',
        ]);
        foreach (config('presets.money_categories') as $type => $names) {
            foreach ($names as $name) {
                $user->moneyCategories()->firstOrCreate(['type' => $type, 'name' => $name]);
            }
        }
        Cache::flush();
        $connection = DB::connection();
        $connection->enableQueryLog();
        $connection->flushQueryLog();

        $this->actingAs($user)->get(route('user.money.index'))->assertOk();
        $initialQueryCount = count($connection->getQueryLog());
        $connection->flushQueryLog();

        foreach (range(1, 25) as $day) {
            $user->transactions()->create([
                'wallet_id' => $wallet->id,
                'money_category_id' => $category->id,
                'type' => TransactionType::Expense,
                'amount' => 1000,
                'occurred_on' => sprintf('2026-11-%02d', $day),
            ]);
        }
        Cache::flush();
        $connection->flushQueryLog();
        $this->get(route('user.money.index'))->assertOk();
        $populatedQueryCount = count($connection->getQueryLog());

        $this->assertSame($initialQueryCount, $populatedQueryCount);
        $connection->disableQueryLog();
    }

    public function test_domain_factories_keep_child_records_with_their_owner(): void
    {
        $habit = Habit::factory()->create();
        $habitLog = HabitLog::factory()->for($habit)->create();
        $transaction = Transaction::factory()->create();
        $category = MoneyCategory::factory()->create();
        $obligation = Obligation::factory()->create();
        $payment = ObligationPayment::factory()->for($obligation)->create();
        $loan = Loan::factory()->create();
        $repayment = LoanRepayment::factory()->for($loan)->create();
        $goal = Goal::factory()->create();
        $update = GoalUpdate::factory()->for($goal)->create();

        $this->assertSame($habit->user_id, $habitLog->user_id);
        $this->assertSame($transaction->user_id, $transaction->wallet->user_id);
        $this->assertNotNull($category->user_id);
        $this->assertSame($obligation->user_id, $payment->user_id);
        $this->assertSame($loan->user_id, $repayment->user_id);
        $this->assertSame($goal->user_id, $update->user_id);
    }

    public function test_loan_payments_cannot_exceed_remaining_principal_and_are_excluded_from_income_totals(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-11 03:00:00', 'UTC'));
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank, 'opening_balance' => 1_000_000]);
        $this->actingAs($user)->post(route('user.loans.store'), [
            'direction' => 'lent',
            'counterparty' => 'Budi',
            'amount' => '500.000',
            'loan_date' => '2026-11-01',
            'due_on' => '2026-11-15',
            'wallet_id' => $wallet->id,
        ])->assertRedirect();
        $loan = $user->loans()->firstOrFail();
        $this->post(route('user.loans.repay', $loan), [
            'amount' => '200.000',
            'paid_on' => '2026-11-10',
            'wallet_id' => $wallet->id,
        ])->assertRedirect();
        $this->assertSame(700_000, app(WalletBalance::class)->forWallet($wallet));
        $this->assertSame(0, app(MonthlySummary::class)->forMonth($user, '2026-11')['income']);
        $loanContent = $this->get(route('user.loans.index'))
            ->assertOk()
            ->assertSee('300.000')
            ->assertSee('Lunasi penuh')
            ->assertSee('data-fill-money-target="repay-amount-'.$loan->id.'"', false)
            ->assertSee('data-fill-money-value="300000"', false)
            ->getContent();

        $this->assertSame(1, preg_match_all('/<button\b[^>]*\bdata-shared-action-trigger(?:="[^"]*")?/', $loanContent));
        $this->assertSame(1, preg_match_all('/<section\b[^>]*\bdata-shared-action-sheet(?:="[^"]*")?/', $loanContent));
        $this->assertSame(1, preg_match_all('/<form\b[^>]*\bdata-shared-confirm-form(?:="[^"]*")?/', $loanContent));
        $this->assertStringNotContainsString('loan-actions-', $loanContent);

        $this->post(route('user.loans.repay', $loan), [
            'amount' => '400.000',
            'paid_on' => '2026-11-11',
        ])->assertUnprocessable();
        $this->assertDatabaseCount('loan_repayments', 1);
        $repayment = $user->loanRepayments()->firstOrFail();
        $transactionId = $repayment->transaction_id;
        $this->delete(route('user.loans.repayments.cancel', [$loan, $repayment]))->assertRedirect();
        $this->assertSoftDeleted('loan_repayments', ['id' => $repayment->id]);
        $this->assertSoftDeleted('transactions', ['id' => $transactionId]);
        $this->post(route('user.loans.repayments.restore', [$loan, $repayment]))->assertRedirect();
        $this->assertDatabaseHas('loan_repayments', ['id' => $repayment->id, 'deleted_at' => null]);
        $this->assertDatabaseHas('transactions', ['id' => $transactionId, 'deleted_at' => null]);
        $this->assertSame(700_000, app(WalletBalance::class)->forWallet($wallet));
    }

    public function test_loan_edits_sync_the_opening_transaction_and_preserve_terms_after_repayment(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-11 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $firstWallet = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash, 'opening_balance' => 500_000]);
        $secondWallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank, 'opening_balance' => 500_000]);

        $this->actingAs($user)->post(route('user.loans.store'), [
            'direction' => 'lent',
            'counterparty' => 'Budi',
            'amount' => '100.000',
            'loan_date' => '2026-11-01',
            'due_on' => '2026-11-20',
            'wallet_id' => $firstWallet->id,
        ])->assertRedirect();
        $loan = $user->loans()->firstOrFail();

        $this->get(route('user.loans.edit', $loan))->assertOk();
        $this->patch(route('user.loans.update', $loan), [
            'direction' => 'borrowed',
            'counterparty' => 'Sari',
            'amount' => '200.000',
            'loan_date' => '2026-11-02',
            'due_on' => '2026-11-21',
            'wallet_id' => $secondWallet->id,
            'note' => 'Kesepakatan baru',
        ])->assertRedirect(route('user.loans.index'));

        $loan->refresh();
        $this->assertSame('borrowed', $loan->direction->value);
        $this->assertSame('Sari', $loan->counterparty);
        $this->assertDatabaseHas('transactions', [
            'source_type' => 'loan',
            'source_id' => $loan->id,
            'wallet_id' => $secondWallet->id,
            'type' => TransactionType::Income->value,
            'amount' => 200_000,
            'occurred_on' => '2026-11-02',
            'note' => 'Pinjaman dari Sari',
        ]);

        $this->post(route('user.loans.repay', $loan), [
            'amount' => '50.000',
            'paid_on' => '2026-11-10',
        ])->assertRedirect();
        $this->patch(route('user.loans.update', $loan), [
            'direction' => 'lent',
            'counterparty' => 'Sari baru',
            'amount' => '300.000',
            'loan_date' => '2026-11-03',
            'due_on' => '2026-11-22',
            'wallet_id' => $firstWallet->id,
        ])->assertRedirect(route('user.loans.index'));

        $loan->refresh();
        $this->assertSame('borrowed', $loan->direction->value);
        $this->assertSame(200_000, $loan->amount);
        $this->assertSame('2026-11-02', $loan->loan_date->toDateString());
        $this->assertSame($secondWallet->id, $loan->wallet_id);
        $this->assertSame('Sari baru', $loan->counterparty);
    }

    public function test_admin_is_forbidden_from_all_private_modules(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        foreach ([
            'user.habits.index',
            'user.money.index',
            'user.obligations.index',
            'user.loans.index',
            'user.goals.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertForbidden();
        }
    }

    public function test_deleting_a_user_cascades_through_wallet_transaction_foreign_keys(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create(['name' => 'Bank', 'type' => WalletType::Bank]);
        $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::Income,
            'amount' => 100,
            'occurred_on' => '2026-11-01',
        ]);

        $user->delete();

        $this->assertDatabaseMissing('wallets', ['id' => $wallet->id]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_number_goal_progress_requires_explicit_completion_confirmation(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $this->actingAs($user)->post(route('user.goals.store'), [
            'title' => 'Baca buku',
            'type' => 'number',
            'target_value' => 10,
            'start_value' => 0,
            'unit' => 'buku',
            'due_on' => '2026-11-30',
        ])->assertRedirect();
        $goal = $user->goals()->firstOrFail();

        $this->post(route('user.goals.updates.store', $goal), [
            'amount' => 10,
            'recorded_on' => '2026-11-01',
        ])->assertRedirect();
        $this->assertSame(GoalStatus::Active, $goal->fresh()->status);
        $this->assertSame(100, app(GoalProgress::class)->percent($goal->fresh()));
        $this->post(route('user.goals.updates.store', $goal), [
            'amount' => 1,
            'recorded_on' => '2026-11-01',
        ])->assertUnprocessable();

        $this->patch(route('user.goals.achieve', $goal))->assertRedirect();
        $this->assertSame(GoalStatus::Achieved, $goal->fresh()->status);
    }

    public function test_goal_can_be_edited_after_its_due_date_without_moving_the_due_date_backwards(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $goal = $user->goals()->create([
            'title' => 'Baca buku',
            'type' => 'number',
            'target_value' => 10,
            'start_value' => 0,
            'due_on' => '2026-11-02',
        ]);
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-04 03:00:00', 'UTC'));
        $this->actingAs($user)->put(route('user.goals.update', $goal), [
            'title' => 'Baca lebih banyak',
            'type' => 'number',
            'target_value' => 10,
            'start_value' => 0,
            'due_on' => '2026-11-02',
        ])->assertRedirect(route('user.goals.index'));

        $this->put(route('user.goals.update', $goal), [
            'title' => 'Baca lebih banyak',
            'type' => 'number',
            'target_value' => 10,
            'start_value' => 0,
            'due_on' => '2026-11-03',
        ])->assertSessionHasErrors('due_on');
    }

    public function test_goals_cannot_be_linked_to_an_archived_habit(): void
    {
        $user = User::factory()->create();
        $habit = Habit::factory()->for($user)->create(['archived_at' => now()]);

        $this->actingAs($user)->post(route('user.goals.store'), [
            'title' => 'Konsisten',
            'type' => 'habit',
            'target_value' => 10,
            'habit_id' => $habit->id,
        ])->assertSessionHasErrors('habit_id');
    }

    public function test_daily_digest_sends_once_after_local_seven_and_records_the_business_date(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 00:00:00', 'UTC'));
        Mail::fake();
        $user = User::factory()->create([
            'timezone' => 'Asia/Jakarta',
            'digest_enabled' => true,
        ]);
        $user->tasks()->create([
            'title' => 'Agenda email',
            'starts_at' => '2026-11-01 01:00:00',
        ]);

        $this->artisan('app:send-daily-digest')->assertExitCode(0);
        Mail::assertSent(DailyDigestMail::class, fn ($mail) => $mail->name === $user->name
            && collect($mail->tasks)->contains(fn ($task) => $task['title'] === 'Agenda email'));
        $this->assertDatabaseHas('users', ['id' => $user->id, 'digest_last_sent_on' => '2026-11-01']);

        $this->artisan('app:send-daily-digest')->assertExitCode(0);
        Mail::assertSent(DailyDigestMail::class, 1);
    }
}
