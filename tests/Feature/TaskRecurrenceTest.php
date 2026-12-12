<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Models\TaskStatus;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskRecurrenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_daily_completion_preserves_local_time_and_duration_and_is_idempotent(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 20:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Olahraga',
            'priority' => TaskPriority::High,
            'task_status_id' => null,
            'starts_at' => '2026-11-01 02:00:00',
            'ends_at' => '2026-11-01 03:30:00',
            'reminder_minutes_before' => 30,
            'recurrence' => 'daily',
            'recurrence_until' => '2026-11-03',
        ]);

        $this->actingAs($user)
            ->from(route('user.tasks.index'))
            ->patch(route('user.tasks.complete', $task))
            ->assertRedirect(route('user.tasks.index'));

        $occurrence = $user->tasks()->where('recurrence_parent_id', $task->id)->firstOrFail();
        $this->assertSame('2026-11-03', $occurrence->occurrence_date->toDateString());
        $this->assertSame('2026-11-03 02:00:00', $occurrence->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-11-03 03:30:00', $occurrence->ends_at->format('Y-m-d H:i:s'));
        $this->assertSame('daily', $occurrence->recurrence);
        $this->assertSame(TaskPriority::High, $occurrence->priority);
        $this->assertSame(30, $occurrence->reminder_minutes_before);

        $this->patch(route('user.tasks.complete', $task))
            ->assertSessionHas('feedback.message', 'Tugas ini sudah ditandai selesai.');
        $this->assertSame(1, $user->tasks()->where('recurrence_parent_id', $task->id)->count());

        $this->patch(route('user.tasks.complete', $occurrence));
        $this->assertSame(1, $user->tasks()->where('recurrence_parent_id', $task->id)->count());
    }

    public function test_completion_explains_when_recurrence_until_prevents_the_next_occurrence(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 12:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'UTC']);
        TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Pengingat',
            'recurrence' => 'daily',
            'recurrence_until' => '2026-11-02',
        ]);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->patch(route('user.tasks.complete', $task))
            ->assertOk()
            ->assertJson([
                'message' => __('ui.feedback.task_recurrence_end_date', [
                    'date' => $task->recurrence_until->translatedFormat('j M Y'),
                ]),
                'status' => 'Selesai',
            ]);

        $this->assertDatabaseCount('tasks', 1);
    }

    public function test_completion_explains_when_weekly_recurrence_has_no_days(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 12:00:00', 'UTC'));
        $user = User::factory()->create();
        TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Pengingat mingguan',
            'recurrence' => 'weekly',
            'recurrence_days' => null,
        ]);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->patch(route('user.tasks.complete', $task))
            ->assertOk()
            ->assertJson([
                'message' => __('ui.feedback.task_recurrence_missing_weekdays'),
                'status' => 'Selesai',
            ]);

        $this->assertDatabaseCount('tasks', 1);
    }

    public function test_weekly_multi_day_recurrence_uses_iso_weekdays_when_update_marks_task_complete(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 00:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jayapura']);
        $completed = TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Kelas',
            'starts_at' => '2026-11-01 23:00:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [1, 3, 5],
        ]);

        $this->actingAs($user)
            ->put(route('user.tasks.update', $task), [
                'title' => $task->title,
                'task_status_id' => $completed->id,
                'recurrence' => 'weekly',
                'recurrence_days' => ['1', '3', '5'],
            ])
            ->assertRedirect(route('user.tasks.index'));

        $occurrence = $user->tasks()->where('recurrence_parent_id', $task->id)->firstOrFail();
        $this->assertSame('2026-11-04', $occurrence->occurrence_date->toDateString());

        $this->put(route('user.tasks.update', $task), [
            'title' => $task->title,
            'task_status_id' => $completed->id,
            'recurrence' => 'weekly',
            'recurrence_days' => ['1', '3', '5'],
        ]);
        $this->assertSame(1, $user->tasks()->where('recurrence_parent_id', $task->id)->count());
    }

    public function test_monthly_recurrence_keeps_the_original_day_after_a_short_month(): void
    {
        $this->travelTo(Carbon::parse('2026-01-31 12:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'UTC']);
        TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Tinjau anggaran',
            'starts_at' => '2026-01-31 09:00:00',
            'recurrence' => 'monthly',
        ]);

        $this->actingAs($user)->patch(route('user.tasks.complete', $task));
        $february = $user->tasks()->where('recurrence_parent_id', $task->id)->firstOrFail();
        $this->assertSame('2026-02-28', $february->occurrence_date->toDateString());

        $this->travelTo(Carbon::parse('2026-02-28 12:00:00', 'UTC'));
        $this->patch(route('user.tasks.complete', $february));
        $march = $user->tasks()
            ->where('recurrence_parent_id', $task->id)
            ->whereDate('occurrence_date', '2026-03-31')
            ->firstOrFail();
        $this->assertSame('2026-03-31', $march->occurrence_date->toDateString());
    }

    public function test_daily_recurrence_preserves_local_wall_time_across_new_york_dst(): void
    {
        $this->travelTo(Carbon::parse('2026-03-07 17:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'America/New_York']);
        TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Pengingat pagi',
            'starts_at' => '2026-03-07 14:30:00',
            'ends_at' => '2026-03-07 15:30:00',
            'recurrence' => 'daily',
        ]);

        $this->actingAs($user)->patch(route('user.tasks.complete', $task));

        $next = $user->tasks()->where('recurrence_parent_id', $task->id)->firstOrFail();
        $this->assertSame('2026-03-08 13:30:00', $next->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-03-08 09:30:00', $next->starts_at->timezone('America/New_York')->format('Y-m-d H:i:s'));
        $this->assertSame('2026-03-08 10:30:00', $next->ends_at->timezone('America/New_York')->format('Y-m-d H:i:s'));
    }

    public function test_uncompleting_a_task_clears_completion_timestamp(): void
    {
        $this->travelTo(Carbon::parse('2026-11-02 12:00:00', 'UTC'));
        $user = User::factory()->create();
        $completed = TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Buka kembali tugas',
            'task_status_id' => $completed->id,
            'completed_at' => '2026-11-02 10:00:00',
        ]);
        $pending = TaskStatus::create(['name' => 'Belum selesai', 'is_completed' => false]);

        $this->actingAs($user)
            ->put(route('user.tasks.update', $task), [
                'title' => $task->title,
                'task_status_id' => $pending->id,
                'recurrence' => 'none',
            ])
            ->assertRedirect(route('user.tasks.index'));

        $this->assertNull($task->fresh()->completed_at);
    }

    public function test_weekly_recurrence_requires_at_least_one_valid_day(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('user.tasks.create'))
            ->post(route('user.tasks.store'), [
                'title' => 'Kegiatan mingguan',
                'recurrence' => 'weekly',
                'recurrence_days' => [],
            ])
            ->assertRedirect(route('user.tasks.create'))
            ->assertSessionHasErrors('recurrence_days');

        $this->from(route('user.tasks.create'))
            ->post(route('user.tasks.store'), [
                'title' => 'Kegiatan mingguan',
                'recurrence' => 'weekly',
                'recurrence_days' => ['8'],
            ])
            ->assertRedirect(route('user.tasks.create'))
            ->assertSessionHasErrors('recurrence_days.0');
    }

    public function test_recurrence_until_cannot_be_before_the_task_schedule(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('user.tasks.create'))
            ->post(route('user.tasks.store'), [
                'title' => 'Tugas berulang',
                'starts_at' => '2026-12-15T09:00',
                'recurrence' => 'daily',
                'recurrence_until' => '2026-12-10',
            ])
            ->assertRedirect(route('user.tasks.create'))
            ->assertSessionHasErrors('recurrence_until');
    }

    public function test_stopping_a_series_deletes_only_the_selected_task_and_disables_remaining_occurrences(): void
    {
        $user = User::factory()->create();
        $root = $user->tasks()->create([
            'title' => 'Rutinitas',
            'recurrence' => 'daily',
        ]);
        $occurrence = $user->tasks()->create([
            'title' => 'Rutinitas',
            'recurrence' => 'daily',
            'recurrence_parent_id' => $root->id,
            'occurrence_date' => '2026-11-17',
        ]);

        $this->actingAs($user)
            ->delete(route('user.tasks.destroy-series', $root))
            ->assertRedirect(route('user.tasks.index'))
            ->assertSessionHas('feedback.message', 'Pengulangan dihentikan dan tugas ini dihapus.');

        $this->assertSoftDeleted('tasks', ['id' => $root->id]);
        $this->assertDatabaseHas('tasks', ['id' => $root->id, 'recurrence' => 'none']);
        $this->assertDatabaseHas('tasks', ['id' => $occurrence->id, 'recurrence' => 'none']);
    }

    public function test_deleting_only_the_series_root_keeps_remaining_occurrences_linked_and_idempotent(): void
    {
        $user = User::factory()->create(['timezone' => 'UTC']);
        $root = $user->tasks()->create([
            'title' => 'Laporan bulanan',
            'starts_at' => '2026-01-31 09:00:00',
            'recurrence' => 'monthly',
            'recurrence_anchor_day' => 31,
        ]);
        $first = $user->tasks()->create([
            'title' => 'Laporan bulanan',
            'starts_at' => '2026-02-28 09:00:00',
            'recurrence' => 'monthly',
            'recurrence_anchor_day' => 31,
            'recurrence_parent_id' => $root->id,
            'occurrence_date' => '2026-02-28',
        ]);
        $second = $user->tasks()->create([
            'title' => 'Laporan bulanan',
            'starts_at' => '2026-03-31 09:00:00',
            'recurrence' => 'monthly',
            'recurrence_anchor_day' => 31,
            'recurrence_parent_id' => $root->id,
            'occurrence_date' => '2026-03-31',
        ]);

        $this->actingAs($user)
            ->delete(route('user.tasks.destroy', $root))
            ->assertRedirect(route('user.tasks.index'));

        $this->assertSame($root->id, $first->fresh()->recurrence_parent_id);
        $this->assertSame($root->id, $second->fresh()->recurrence_parent_id);

        TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $this->travelTo(Carbon::parse('2026-02-28 12:00:00', 'UTC'));
        $this->patch(route('user.tasks.complete', $first));

        $this->assertSame(2, $user->tasks()->where('recurrence_parent_id', $root->id)->count());
    }
}
