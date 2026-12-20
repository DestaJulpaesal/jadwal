<?php

namespace Tests\Feature;

use App\Enums\HabitFrequency;
use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickAddFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_result_prefills_the_existing_task_form(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $sentence = 'bayar listrik besok jam 9 pagi 150rb';
        $expectedDate = now('Asia/Jakarta')->addDay()->toDateString();

        $this->actingAs($user)
            ->post(route('user.quick-add.parse'), ['sentence' => $sentence])
            ->assertOk()
            ->assertSee('Periksa sebelum disimpan')
            ->assertViewHas('parsed', fn (array $parsed) => $parsed['kind'] === 'task' && $parsed['title'] === 'Bayar listrik');

        $this->post(route('user.quick-add.continue'), ['kind' => 'task'])
            ->assertRedirect(route('user.tasks.create'));

        $this->get(route('user.tasks.create'))
            ->assertOk()
            ->assertSee('value="Bayar listrik"', false)
            ->assertSee('value="'.$expectedDate.'T09:00"', false)
            ->assertSee('Nominal: Rp 150.000');
    }

    public function test_weekly_habit_result_prefills_weekday_and_time(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('user.quick-add.parse'), ['sentence' => 'olahraga tiap senin jam 8'])
            ->assertOk();
        $this->post(route('user.quick-add.continue'), ['kind' => 'habit'])
            ->assertRedirect(route('user.habits.create'));

        $this->get(route('user.habits.create'))
            ->assertOk()
            ->assertViewHas('habit', fn (Habit $habit) => $habit->title === 'Olahraga'
                && $habit->frequency === HabitFrequency::Weekdays
                && $habit->weekdays === [1]
                && $habit->preferred_time === '08:00'
                && $habit->schedule_times === [1 => '08:00']);

        $this->post(route('user.quick-add.parse'), ['sentence' => 'olahraga tiap minggu'])->assertOk();
        $this->post(route('user.quick-add.continue'), ['kind' => 'habit'])->assertRedirect(route('user.habits.create'));
        $this->get(route('user.habits.create'))
            ->assertViewHas('habit', fn (Habit $habit) => $habit->frequency === HabitFrequency::WeeklyCount
                && $habit->weekly_target === 1
                && $habit->weekdays === null);
    }

    public function test_transaction_result_prefills_the_existing_transaction_sheet(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('user.quick-add.parse'), ['sentence' => 'beli kopi 25k'])
            ->assertOk();
        $this->post(route('user.quick-add.continue'), ['kind' => 'transaction'])
            ->assertRedirect(route('user.money.index', ['section' => 'transactions', 'create' => 'transaction']));

        $this->get(route('user.money.index', ['section' => 'transactions', 'create' => 'transaction']))
            ->assertOk()
            ->assertViewHas('quickAdd', fn (array $quickAdd) => $quickAdd['kind'] === 'transaction'
                && $quickAdd['direction'] === 'expense'
                && $quickAdd['amount'] === 25000
                && $quickAdd['title'] === 'Beli kopi');
    }

    public function test_quick_add_cannot_continue_without_a_preview(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('user.quick-add.continue'))
            ->assertStatus(409);
    }

    public function test_quick_add_allows_manual_kind_override(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('user.quick-add.parse'), ['sentence' => 'rapat tim besok jam 9 pagi'])
            ->assertOk();
        $this->post(route('user.quick-add.continue'), ['kind' => 'task'])
            ->assertRedirect(route('user.tasks.create'));

        $this->get(route('user.tasks.create'))
            ->assertOk()
            ->assertSee('value="Rapat tim"', false);
    }

    public function test_obligation_result_prefills_the_existing_obligation_sheet(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('user.quick-add.parse'), ['sentence' => 'tagihan listrik 500rb tanggal 20'])
            ->assertOk();
        $this->post(route('user.quick-add.continue'), ['kind' => 'obligation'])
            ->assertRedirect(route('user.obligations.index', ['create' => 'obligation']));

        $this->get(route('user.obligations.index', ['create' => 'obligation']))
            ->assertOk()
            ->assertViewHas('obligation', fn ($obligation) => $obligation->title === 'Tagihan listrik'
                && $obligation->amount === 500000
                && $obligation->due_day === 20);
    }
}
