<?php

namespace Tests\Feature;

use App\Enums\HabitFrequency;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HabitLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_habits_are_visible_in_their_lifecycle_tabs(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $active = $user->habits()->create([
            'title' => 'Kebiasaan aktif',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
        ]);
        $upcoming = $user->habits()->create([
            'title' => 'Kebiasaan akan datang',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-11-10',
        ]);
        $ended = $user->habits()->create([
            'title' => 'Kebiasaan berakhir',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
            'ends_on' => '2026-10-31',
        ]);
        $archived = $user->habits()->create([
            'title' => 'Kebiasaan arsip',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
            'archived_at' => '2026-10-25 00:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('user.habits.index'))
            ->assertOk()
            ->assertViewHas('habits', fn ($habits) => $habits->pluck('id')->all() === [$active->id])
            ->assertSee(route('user.habits.check-in', $active), false)
            ->assertSee('Aksi lainnya untuk Kebiasaan aktif')
            ->assertSee('Aksi kebiasaan: Kebiasaan aktif')
            ->assertDontSee(route('user.habits.check-in', $upcoming), false);

        foreach ([
            'upcoming' => $upcoming,
            'ended' => $ended,
            'archived' => $archived,
        ] as $status => $habit) {
            $this->get(route('user.habits.index', ['status' => $status]))
                ->assertOk()
                ->assertViewHas('habits', fn ($habits) => $habits->pluck('id')->all() === [$habit->id])
                ->assertSee(route('user.habits.edit', $habit), false)
                ->assertDontSee(route('user.habits.check-in', $habit), false);
        }
    }

    public function test_weekly_target_progress_is_shown_for_weekly_count_habits(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-04 03:00:00', 'UTC'));
        $user = User::factory()->create([
            'timezone' => 'Asia/Jakarta',
            'week_starts_on' => 'monday',
        ]);
        $habit = $user->habits()->create([
            'title' => 'Olahraga',
            'frequency' => HabitFrequency::WeeklyCount,
            'weekly_target' => 3,
            'starts_on' => '2026-11-02',
        ]);
        $user->habitLogs()->createMany([
            ['habit_id' => $habit->id, 'log_date' => '2026-11-02', 'status' => 'done'],
            ['habit_id' => $habit->id, 'log_date' => '2026-11-03', 'status' => 'done'],
            ['habit_id' => $habit->id, 'log_date' => '2026-11-04', 'status' => 'skipped'],
        ]);

        $this->actingAs($user)
            ->get(route('user.habits.index'))
            ->assertOk()
            ->assertSee('Target minggu ini')
            ->assertSee('2 dari 3 kali')
            ->assertSee('1 kali lagi untuk capai target.')
            ->assertSee('aria-valuenow="67"', false);
    }

    public function test_habit_icon_can_be_selected_updated_and_is_validated(): void
    {
        $user = User::factory()->create();
        $habitData = [
            'title' => 'Minum air',
            'frequency' => HabitFrequency::Daily->value,
            'starts_on' => now()->toDateString(),
            'icon' => 'ic-music',
        ];

        $this->actingAs($user)
            ->post(route('user.habits.store'), $habitData)
            ->assertRedirect(route('user.habits.index'));

        $habit = $user->habits()->firstOrFail();
        $this->assertSame('ic-music', $habit->icon);

        $this->put(route('user.habits.update', $habit), array_merge($habitData, [
            'icon' => 'ic-book',
        ]))->assertRedirect(route('user.habits.index'));

        $this->assertDatabaseHas('habits', [
            'id' => $habit->id,
            'icon' => 'ic-book',
        ]);

        $this->from(route('user.habits.edit', $habit))
            ->put(route('user.habits.update', $habit), array_merge($habitData, [
                'icon' => 'not-an-icon',
            ]))
            ->assertSessionHasErrors('icon');

        $this->assertDatabaseHas('habits', [
            'id' => $habit->id,
            'icon' => 'ic-book',
        ]);
    }

    public function test_check_in_updates_existing_log_without_creating_duplicate(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $habit = $user->habits()->create([
            'title' => 'Kebiasaan',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
        ]);

        $this->actingAs($user)->postJson(route('user.habits.check-in', $habit), [
            'status' => 'done',
            'log_date' => '2026-11-01',
        ])->assertOk()->assertJsonPath('undo.method', 'DELETE');
        $this->actingAs($user)->postJson(route('user.habits.check-in', $habit), [
            'status' => 'skipped',
            'log_date' => '2026-11-01',
        ])->assertOk()->assertJsonMissingPath('undo');

        $this->assertDatabaseCount('habit_logs', 1);
        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'log_date' => '2026-11-01',
            'status' => 'skipped',
        ]);
    }

    public function test_new_check_in_can_be_undone_without_removing_a_preexisting_log(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $habit = $user->habits()->create([
            'title' => 'Kebiasaan baru',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
        ]);

        $response = $this->actingAs($user)->postJson(route('user.habits.check-in', $habit), [
            'status' => 'done',
            'log_date' => '2026-11-01',
        ])->assertOk();
        $logId = $user->habitLogs()->where('habit_id', $habit->id)->whereDate('log_date', '2026-11-01')->firstOrFail()->id;

        $this->deleteJson($response->json('undo.url'), [
            'log_date' => $response->json('undo.fields.0.value'),
        ])
            ->assertOk()
            ->assertJsonPath('status', 'cancelled');

        $this->assertSoftDeleted('habit_logs', ['habit_id' => $habit->id, 'log_date' => '2026-11-01']);
        $this->postJson(route('user.habits.check-in', $habit), [
            'status' => 'done',
            'log_date' => '2026-11-01',
        ])->assertOk();
        $this->assertDatabaseHas('habit_logs', [
            'id' => $logId,
            'habit_id' => $habit->id,
            'log_date' => '2026-11-01',
            'deleted_at' => null,
        ]);
    }

    public function test_check_ins_are_rejected_for_habits_outside_the_active_lifecycle(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 03:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $upcoming = $user->habits()->create([
            'title' => 'Belum mulai',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-11-10',
        ]);
        $ended = $user->habits()->create([
            'title' => 'Sudah berakhir',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
            'ends_on' => '2026-10-31',
        ]);
        $archived = $user->habits()->create([
            'title' => 'Sudah diarsipkan',
            'frequency' => HabitFrequency::Daily,
            'starts_on' => '2026-10-01',
            'archived_at' => '2026-10-25 00:00:00',
        ]);

        foreach ([
            [$upcoming, '2026-11-01'],
            [$ended, '2026-10-30'],
            [$archived, '2026-11-01'],
        ] as [$habit, $date]) {
            $this->actingAs($user)->post(route('user.habits.check-in', $habit), [
                'status' => 'done',
                'log_date' => $date,
            ])->assertUnprocessable();
        }

        $this->assertDatabaseCount('habit_logs', 0);
    }
}
