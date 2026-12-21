<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Enums\TaskPriority;
use App\Models\TaskStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserTaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_only_shows_the_authenticated_users_tasks(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-15 01:00:00', 'UTC'));
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create();
        $user->tasks()->create([
            'title' => 'My task',
            'starts_at' => '2026-10-15 02:00:00',
            'ends_at' => '2026-10-15 03:00:00',
        ]);
        $otherUser->tasks()->create([
            'title' => 'Private task',
            'starts_at' => '2026-10-15 02:00:00',
            'ends_at' => '2026-10-15 03:00:00',
        ]);

        $response = $this->actingAs($user)->get(route('user.dashboard'));

        $response->assertOk()
            ->assertSee('My task')
            ->assertDontSee('Private task')
            ->assertSee('Belum selesai hari ini')
            ->assertDontSee('Total tugas')
            ->assertSee('Kalender')
            ->assertSee(route('user.calendar'), false)
            ->assertSee('Jadwal hari ini')
            ->assertSee('7 hari mendatang')
            ->assertSee('Ringkasan')
            ->assertSee('Perlu perhatian')
            ->assertSee('Keuangan')
            ->assertSee('Tambah baru')
            ->assertDontSee('Akses cepat');
    }

    public function test_dashboard_lists_overdue_tasks_once_and_counts_only_incomplete_today(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-20 12:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'UTC']);
        $completed = TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $user->tasks()->create([
            'title' => 'Tugas terlambat unik',
            'due_date' => '2026-11-19 10:00:00',
        ]);
        $user->tasks()->create([
            'title' => 'Tugas hari ini belum selesai',
            'due_date' => '2026-11-20 14:00:00',
        ]);
        $user->tasks()->create([
            'title' => 'Tugas hari ini selesai',
            'task_status_id' => $completed->id,
            'due_date' => '2026-11-20 11:00:00',
        ]);

        $response = $this->actingAs($user)->get(route('user.dashboard', ['tab' => 'attention']));

        $response->assertOk()
            ->assertViewHas('incompleteTodayTasks', 1)
            ->assertSee('Belum selesai hari ini')
            ->assertDontSee('Tugas yang terlewat');
        $this->assertSame(1, substr_count($response->getContent(), 'Tugas terlambat unik'));

        $dashboard = $this->get(route('user.dashboard'));
        $dashboard->assertOk()
            ->assertSee('Tugas terlambat unik')
            ->assertSee('Terlambat');
        $this->assertSame(
            1,
            substr_count($dashboard->getContent(), '<h4 class="break-words font-semibold">Tugas terlambat unik</h4>')
        );
    }

    public function test_dashboard_places_today_before_persisted_week_and_summary_panels(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('user.dashboard'));
        $response->assertOk()
            ->assertSee('data-dashboard-persist-root="jadwal:dashboard:sections:'.$user->id.'"', false)
            ->assertSee('data-dashboard-persist="week"', false)
            ->assertSee('data-dashboard-persist="summary"', false);

        $html = $response->getContent();
        $todayPosition = strpos($html, 'id="today-heading"');
        $weekPosition = strpos($html, 'data-dashboard-persist="week"');
        $summaryPosition = strpos($html, 'data-dashboard-persist="summary"');
        $this->assertNotFalse($todayPosition);
        $this->assertNotFalse($weekPosition);
        $this->assertNotFalse($summaryPosition);
        $this->assertLessThan($weekPosition, $todayPosition);
        $this->assertLessThan($summaryPosition, $weekPosition);
    }

    public function test_calendar_page_is_displayed_separately_from_the_dashboard(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-15 12:00:00', 'UTC'));
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.calendar', ['year' => 2026, 'month' => 10]))
            ->assertOk()
            ->assertSee('id="user-calendar"', false)
            ->assertSee('Oktober 2026')
            ->assertSee(route('user.tasks.create', ['date' => '2026-10-01']), false);
    }

    public function test_deleted_tasks_can_be_found_and_restored_only_by_their_owner(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $deletedTask = $user->tasks()->create(['title' => 'Tugas yang bisa dipulihkan']);
        $deletedTask->delete();
        $foreignTask = $otherUser->tasks()->create(['title' => 'Tugas milik akun lain']);
        $foreignTask->delete();

        $this->actingAs($user)
            ->get(route('user.tasks.index'))
            ->assertOk()
            ->assertSee('Sampah')
            ->assertSee('>1</span>', false);

        $this->get(route('user.tasks.trash'))
            ->assertOk()
            ->assertSee('Tugas yang bisa dipulihkan')
            ->assertSee('Disimpan sampai')
            ->assertDontSee('Tugas milik akun lain');

        $this->post(route('user.tasks.restore', ['task' => $foreignTask->id, 'from' => 'trash']))
            ->assertNotFound();

        $this->post(route('user.tasks.restore', ['task' => $deletedTask->id, 'from' => 'trash']))
            ->assertRedirect(route('user.tasks.trash'));

        $this->assertDatabaseHas('tasks', [
            'id' => $deletedTask->id,
            'deleted_at' => null,
        ]);
        $this->get(route('user.tasks.trash'))
            ->assertOk()
            ->assertSee('Sampah tugas kosong')
            ->assertDontSee('Tugas yang bisa dipulihkan');
    }

    public function test_calendar_task_creation_uses_the_selected_date_for_start_and_due_defaults(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.tasks.create', ['date' => '2026-10-15']))
            ->assertOk()
            ->assertSee('id="starts_at"', false)
            ->assertSee('value="2026-10-15T09:00"', false)
            ->assertSee('id="due_date"', false)
            ->assertSee('value="2026-10-15T17:00"', false);
    }

    public function test_calendar_notifies_about_unscheduled_tasks_with_a_direct_filter_link(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->tasks()->create(['title' => 'Tugas tanpa jadwal']);

        $this->actingAs($user)
            ->get(route('user.calendar'))
            ->assertOk()
            ->assertSee('1 tugas belum dijadwalkan')
            ->assertSee(route('user.tasks.index', ['schedule' => 'unscheduled']), false);
    }

    public function test_user_can_create_a_task_with_a_global_category_and_status(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $status = TaskStatus::create(['name' => 'Belum dimulai']);
        $category = Category::query()->create(['name' => 'Belajar', 'color' => '#22AA44']);

        $response = $this->actingAs($user)->post(route('user.tasks.store'), [
            'title' => 'Belajar Laravel',
            'description' => 'Selesaikan latihan',
            'category_id' => $category->id,
            'task_status_id' => $status->id,
            'due_date' => now()->addDay()->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect(route('user.tasks.index'));
        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Belajar Laravel',
            'category_id' => $category->id,
            'task_status_id' => $status->id,
        ]);
    }

    public function test_task_priority_can_be_saved_filtered_and_sorted(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)->post(route('user.tasks.store'), [
            'title' => 'Prioritas rendah',
            'priority' => TaskPriority::Low->value,
        ])->assertRedirect(route('user.tasks.index'));
        $user->tasks()->create(['title' => 'Prioritas sedang']);
        $user->tasks()->create(['title' => 'Prioritas tinggi', 'priority' => TaskPriority::High]);

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Prioritas rendah',
            'priority' => TaskPriority::Low->value,
        ]);
        $this->assertSame(
            TaskPriority::Medium,
            $user->tasks()->where('title', 'Prioritas sedang')->firstOrFail()->priority
        );

        $this->get(route('user.tasks.index', ['priority' => TaskPriority::High->value]))
            ->assertOk()
            ->assertSee('Prioritas tinggi')
            ->assertSee('Prioritas: Tinggi')
            ->assertDontSee('Prioritas rendah')
            ->assertDontSee('Prioritas sedang');

        $this->get(route('user.tasks.index', ['sort' => 'priority']))
            ->assertOk()
            ->assertSeeInOrder(['Prioritas tinggi', 'Prioritas sedang', 'Prioritas rendah']);
    }

    public function test_task_priority_must_be_one_of_the_supported_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('user.tasks.create'))
            ->post(route('user.tasks.store'), [
                'title' => 'Prioritas tidak dikenal',
                'priority' => 'urgent',
            ])
            ->assertRedirect(route('user.tasks.create'))
            ->assertSessionHasErrors('priority');

        $this->assertDatabaseMissing('tasks', [
            'user_id' => $user->id,
            'title' => 'Prioritas tidak dikenal',
        ]);
    }

    public function test_task_list_has_select_all_and_a_hidden_bulk_action_bar(): void
    {
        $user = User::factory()->create();
        $user->tasks()->create(['title' => 'Tugas selesai']);

        $this->actingAs($user)
            ->get(route('user.tasks.index'))
            ->assertOk()
            ->assertSee('Pilih semua tugas di halaman ini')
            ->assertSee('data-bulk-select-all', false)
            ->assertSee('data-bulk-actions hidden', false);
    }

    public function test_completed_task_uses_completed_flag_for_visual_state(): void
    {
        $user = User::factory()->create();
        $completed = TaskStatus::create(['name' => 'Sudah beres', 'is_completed' => true]);
        $user->tasks()->create([
            'title' => 'Tugas dengan status khusus',
            'task_status_id' => $completed->id,
        ]);

        $response = $this->actingAs($user)
            ->get(route('user.tasks.index'))
            ->assertOk();

        $document = new \DOMDocument;
        $previousLibxmlSetting = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlSetting);
        $xpath = new \DOMXPath($document);
        $taskRow = $xpath->query('//li[contains(@class, "rounded-xl")]')->item(0);
        $taskTitle = $taskRow ? $xpath->query('.//h2', $taskRow)->item(0) : null;

        $this->assertNotNull($taskRow);
        $this->assertNotNull($taskTitle);
        $this->assertStringContainsString('line-through', $taskTitle->getAttribute('class'));
        $this->assertStringContainsString('Selesai', $taskRow->textContent);
        $this->assertStringNotContainsString('Sudah beres', $taskRow->textContent);
    }

    public function test_user_can_open_task_create_and_edit_forms(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $task = $user->tasks()->create(['title' => 'Task to edit']);

        $this->actingAs($user)
            ->get(route('user.tasks.create'))
            ->assertOk()
            ->assertSee('Tambah tugas')
            ->assertSee('Jatuh tempo')
            ->assertSee('Waktu mulai')
            ->assertSee('Waktu selesai')
            ->assertSee('name="priority"', false)
            ->assertSee('mobileNavigationMenu');

        $this->get(route('user.tasks.edit', $task))
            ->assertOk()
            ->assertSee('Task to edit')
            ->assertSee('Simpan perubahan');
    }

    public function test_invalid_task_filter_has_an_indonesian_message(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $this->actingAs($user)
            ->get(route('user.tasks.index', ['due' => 'someday']))
            ->assertSessionHasErrors([
                'due' => 'Pilihan jatuh tempo tidak valid.',
            ]);
    }

    public function test_user_can_create_a_task_without_a_category(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        $response = $this->actingAs($user)->post(route('user.tasks.store'), [
            'title' => 'Tugas tanpa kategori',
        ]);

        $response->assertRedirect(route('user.tasks.index'));
        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Tugas tanpa kategori',
            'category_id' => null,
        ]);
    }

    public function test_user_can_update_and_delete_their_own_task(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $task = $user->tasks()->create(['title' => 'Judul awal']);

        $this->actingAs($user)
            ->put(route('user.tasks.update', $task), ['title' => 'Judul baru'])
            ->assertRedirect(route('user.tasks.index'));

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Judul baru']);

        $this->delete(route('user.tasks.destroy', $task))
            ->assertRedirect(route('user.tasks.index'));

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
        $this->assertSame(route('user.tasks.restore', $task), session('feedback.action.url'));
    }

    public function test_task_restore_is_owner_scoped_and_deleted_tasks_are_hidden_from_search(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Tugas yang bisa dipulihkan']);
        $foreignTask = $otherUser->tasks()->create(['title' => 'Tugas milik orang lain']);
        $task->delete();

        $this->actingAs($user)
            ->get(route('user.tasks.index', ['search' => 'Tugas yang bisa dipulihkan']))
            ->assertOk()
            ->assertViewHas('tasks', fn ($tasks) => $tasks->isEmpty());

        $this->post(route('user.tasks.restore', $foreignTask))
            ->assertNotFound();

        $this->post(route('user.tasks.restore', $task))
            ->assertRedirect(route('user.tasks.index'))
            ->assertSessionHas('feedback.message', 'Tugas berhasil dipulihkan.');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'deleted_at' => null]);
    }

    public function test_quick_completion_undo_restores_the_previous_status(): void
    {
        $user = User::factory()->create();
        $inProgress = TaskStatus::create(['name' => 'Sedang dikerjakan']);
        $completed = TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);
        $task = $user->tasks()->create([
            'title' => 'Tugas cepat',
            'task_status_id' => $inProgress->id,
        ]);

        $response = $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->patch(route('user.tasks.complete', $task))
            ->assertOk()
            ->assertJsonPath('undo.method', 'PATCH');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'task_status_id' => $completed->id]);

        $this->patch($response->json('undo.url'))
            ->assertRedirect(route('user.tasks.index'))
            ->assertSessionHas('feedback.message', 'Penyelesaian tugas dibatalkan.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'task_status_id' => $inProgress->id,
            'completed_at' => null,
        ]);
    }

    public function test_storing_a_completed_task_records_the_current_utc_time(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-09 16:00:00', 'UTC'));
        $user = User::factory()->create();
        $completedStatus = TaskStatus::create(['name' => 'Selesai']);

        $this->actingAs($user)
            ->post(route('user.tasks.store'), [
                'title' => 'Selesaikan laporan',
                'task_status_id' => $completedStatus->id,
            ])
            ->assertRedirect(route('user.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Selesaikan laporan',
            'completed_at' => '2026-11-09 16:00:00',
        ]);
    }

    public function test_reopening_a_task_clears_completion_and_recompletion_preserves_transition_time(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-09 16:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $completedStatus = TaskStatus::create(['name' => 'Selesai']);
        $inProgressStatus = TaskStatus::create(['name' => 'Sedang dikerjakan']);
        $task = $user->tasks()->create([
            'title' => 'Selesaikan laporan',
            'task_status_id' => $completedStatus->id,
            'completed_at' => '2026-11-09 16:00:00',
        ]);

        $this->actingAs($user)
            ->put(route('user.tasks.update', $task), [
                'title' => $task->title,
                'task_status_id' => $inProgressStatus->id,
            ])
            ->assertRedirect(route('user.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'task_status_id' => $inProgressStatus->id,
            'completed_at' => null,
        ]);

        $this->put(route('user.tasks.update', $task), [
            'title' => $task->title,
            'task_status_id' => $completedStatus->id,
        ])->assertRedirect(route('user.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'completed_at' => '2026-11-09 16:00:00',
        ]);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-10 08:00:00', 'UTC'));
        $this->put(route('user.tasks.update', $task), [
            'title' => 'Judul diperbarui',
            'task_status_id' => $completedStatus->id,
        ])->assertRedirect(route('user.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Judul diperbarui',
            'completed_at' => '2026-11-09 16:00:00',
        ]);

        $this->put(route('user.tasks.update', $task), [
            'title' => 'Judul diperbarui',
            'task_status_id' => $inProgressStatus->id,
        ])->assertRedirect(route('user.tasks.index'));

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'completed_at' => null,
        ]);

        $this->get(route('user.streak'))
            ->assertOk()
            ->assertViewHas('currentStreak', 0)
            ->assertViewHas('bestStreak', 0);
    }

    public function test_user_can_quickly_mark_their_own_task_as_completed(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-09 16:00:00', 'UTC'));
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Selesaikan laporan']);
        $completedStatus = TaskStatus::create(['name' => 'Selesai']);

        $this->actingAs($user)
            ->from(route('user.tasks.index'))
            ->patch(route('user.tasks.complete', $task))
            ->assertRedirect(route('user.tasks.index'))
            ->assertSessionHas('feedback.message', 'Tugas berhasil ditandai selesai.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'task_status_id' => $completedStatus->id,
            'completed_at' => '2026-11-09 16:00:00',
        ]);
    }

    public function test_task_completion_supports_json_for_progressive_enhancement(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Tugas cepat']);
        $completedStatus = TaskStatus::create(['name' => 'Selesai']);

        $response = $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->patch(route('user.tasks.complete', $task));

        $response->assertOk()->assertJson([
            'message' => 'Tugas berhasil ditandai selesai.',
            'status' => 'Selesai',
        ]);
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'task_status_id' => $completedStatus->id]);
    }

    public function test_repeated_quick_completion_does_not_create_duplicate_recurrences(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-09 16:00:00', 'UTC'));
        $user = User::factory()->create(['email_verified_at' => now()]);
        $task = $user->tasks()->create([
            'title' => 'Rutinitas harian',
            'recurrence' => 'daily',
        ]);
        TaskStatus::create(['name' => 'Selesai', 'is_completed' => true]);

        $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class);
        $this->actingAs($user)
            ->from(route('user.tasks.index'))
            ->patch(route('user.tasks.complete', $task))
            ->assertRedirect(route('user.tasks.index'));

        $this->from(route('user.tasks.index'))
            ->patch(route('user.tasks.complete', $task))
            ->assertRedirect(route('user.tasks.index'))
            ->assertSessionHas('feedback.message', 'Tugas ini sudah ditandai selesai.');

        $this->assertDatabaseCount('tasks', 2);
        $this->assertSame(1, $user->tasks()->where('recurrence_parent_id', $task->id)->count());
    }

    public function test_quick_completion_reports_when_the_completed_status_is_missing(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Tugas tanpa status selesai']);

        $this->actingAs($user)
            ->from(route('user.tasks.index'))
            ->patch(route('user.tasks.complete', $task))
            ->assertRedirect(route('user.tasks.index'))
            ->assertSessionHas('feedback.message', 'Status “Selesai” belum tersedia. Hubungi admin.');

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'task_status_id' => null,
        ]);
    }

    public function test_user_cannot_quickly_complete_another_users_task(): void
    {
        $user = User::factory()->create();
        $owner = User::factory()->create();
        $task = $owner->tasks()->create(['title' => 'Tugas pribadi']);
        TaskStatus::create(['name' => 'Selesai']);

        $this->actingAs($user)
            ->patch(route('user.tasks.complete', $task))
            ->assertForbidden();

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'task_status_id' => null,
        ]);
    }

    public function test_dashboard_groups_schedules_by_local_day_and_orders_them_by_time(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-10-15 01:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $user->tasks()->create([
            'title' => 'Pagi',
            'starts_at' => '2026-10-15 02:00:00',
            'ends_at' => '2026-10-15 03:00:00',
        ]);
        $user->tasks()->create([
            'title' => 'Sore',
            'starts_at' => '2026-10-15 08:00:00',
            'ends_at' => '2026-10-15 09:00:00',
        ]);
        $user->tasks()->create([
            'title' => 'Tenggat hari ini',
            'due_date' => '2026-10-15 10:00:00',
        ]);
        $user->tasks()->create([
            'title' => 'Sudah lewat',
            'due_date' => '2026-10-14 08:00:00',
        ]);
        $user->tasks()->create([
            'title' => 'Pekan depan',
            'starts_at' => '2026-10-16 02:00:00',
            'ends_at' => '2026-10-16 03:00:00',
        ]);
        $completedStatus = TaskStatus::create(['name' => 'Selesai']);
        $user->tasks()->create([
            'title' => 'Sudah selesai',
            'task_status_id' => $completedStatus->id,
            'starts_at' => '2026-10-16 04:00:00',
            'ends_at' => '2026-10-16 05:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertViewHas('todayTasks', fn ($tasks) => $tasks->pluck('title')->all() === [
                'Pagi',
                'Sore',
                'Tenggat hari ini',
            ])
            ->assertViewHas('overdueTasks', fn ($tasks) => $tasks->pluck('title')->all() === ['Sudah lewat'])
            ->assertViewHas('upcomingTasks', fn ($tasks) => $tasks->pluck('title')->all() === ['Pekan depan']);
    }

    public function test_schedule_times_are_stored_in_utc_and_shown_in_the_users_timezone(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);

        $this->actingAs($user)
            ->post(route('user.tasks.store'), [
                'title' => 'Jadwal rapat',
                'starts_at' => '2026-10-15T10:00',
                'ends_at' => '2026-10-15T11:00',
                'due_date' => '2026-10-15T09:00',
            ])
            ->assertRedirect(route('user.tasks.index'))
            ->assertSessionHasNoErrors();

        $task = $user->tasks()->firstOrFail();
        $this->assertSame('2026-10-15 03:00:00', $task->getRawOriginal('starts_at'));
        $this->assertSame('2026-10-15 04:00:00', $task->getRawOriginal('ends_at'));
        $this->assertSame('2026-10-15 02:00:00', $task->getRawOriginal('due_date'));

        $this->get(route('user.tasks.edit', $task))
            ->assertOk()
            ->assertSee('value="2026-10-15T10:00"', false)
            ->assertSee('value="2026-10-15T11:00"', false);
    }

    public function test_schedule_end_cannot_be_before_start(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('user.tasks.create'))
            ->post(route('user.tasks.store'), [
                'title' => 'Waktu tidak valid',
                'starts_at' => '2026-10-15T11:00',
                'ends_at' => '2026-10-15T10:00',
            ])
            ->assertSessionHasErrors('ends_at');

        $this->assertDatabaseMissing('tasks', ['user_id' => $user->id, 'title' => 'Waktu tidak valid']);
    }

    public function test_calendar_move_preserves_time_and_duration_and_returns_undo(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $task = $user->tasks()->create([
            'title' => 'Rapat pelanggan',
            'starts_at' => '2026-10-15 03:00:00',
            'ends_at' => '2026-10-15 04:30:00',
        ]);

        $this->actingAs($user)
            ->patchJson(route('user.tasks.move', $task), ['date' => '2026-10-17'])
            ->assertOk()
            ->assertJsonPath('date', '2026-10-17')
            ->assertJsonPath('undo.fields.0.value', '2026-10-15');

        $task->refresh();
        $this->assertSame('2026-10-17 10:00', $task->starts_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
        $this->assertSame('2026-10-17 11:30', $task->ends_at->timezone('Asia/Jakarta')->format('Y-m-d H:i'));
    }

    public function test_calendar_move_preserves_due_time_and_rejects_unscheduled_task(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $task = $user->tasks()->create([
            'title' => 'Bayar tagihan',
            'due_date' => '2026-10-15 10:30:00',
        ]);

        $this->actingAs($user)
            ->patchJson(route('user.tasks.move', $task), ['date' => '2026-10-18'])
            ->assertOk();
        $task->refresh();
        $this->assertSame('2026-10-18 17:30', $task->due_date->timezone('Asia/Jakarta')->format('Y-m-d H:i'));

        $unscheduled = $user->tasks()->create(['title' => 'Tanpa jadwal']);
        $this->patchJson(route('user.tasks.move', $unscheduled), ['date' => '2026-10-18'])
            ->assertStatus(409)
            ->assertJsonFragment(['conflict' => true]);
    }

    public function test_schedule_conflict_check_returns_conflicts_and_free_slot_suggestions(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $user->tasks()->create([
            'title' => 'Rapat pagi',
            'starts_at' => '2026-10-15 03:00:00',
            'ends_at' => '2026-10-15 04:00:00',
        ]);

        $response = $this->actingAs($user)->getJson(route('user.tasks.conflicts.check', [
            'starts_at' => '2026-10-15T10:30',
            'ends_at' => '2026-10-15T11:30',
        ]));

        $response->assertOk()
            ->assertJsonFragment(['title' => 'Rapat pagi'])
            ->assertJsonCount(3, 'suggestions');

        $suggestions = $response->json('suggestions');
        $this->assertNotEmpty($suggestions);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $suggestions[0]['starts_at']);
    }

    public function test_schedule_conflicts_warn_without_blocking_and_only_check_the_owners_tasks(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $otherUser = User::factory()->create();
        $user->tasks()->create([
            'title' => 'Jadwal yang sudah ada',
            'starts_at' => '2026-10-15 03:00:00',
            'ends_at' => '2026-10-15 04:00:00',
        ]);
        $otherUser->tasks()->create([
            'title' => 'Jadwal pengguna lain',
            'starts_at' => '2026-10-15 03:00:00',
            'ends_at' => '2026-10-15 04:00:00',
        ]);

        $response = $this->actingAs($user)->post(route('user.tasks.store'), [
            'title' => 'Jadwal baru yang bentrok',
            'starts_at' => '2026-10-15T10:30',
            'ends_at' => '2026-10-15T11:30',
        ]);

        $response->assertRedirect(route('user.tasks.index'))
            ->assertSessionHas('schedule_conflicts', function (array $conflicts) {
                return count($conflicts) === 1
                    && $conflicts[0]['title'] === 'Jadwal yang sudah ada';
            });

        $this->assertDatabaseHas('tasks', ['user_id' => $user->id, 'title' => 'Jadwal baru yang bentrok']);

        $this->get(route('user.tasks.index'))
            ->assertSee('jadwal berhasil disimpan')
            ->assertSee('Jadwal yang sudah ada')
            ->assertDontSee('Jadwal pengguna lain');
    }

    public function test_user_cannot_access_another_users_task(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $owner = User::factory()->create();
        $task = $owner->tasks()->create(['title' => 'Private task']);

        $this->actingAs($user)->get(route('user.tasks.edit', $task))->assertForbidden();
        $this->put(route('user.tasks.update', $task), ['title' => 'Changed'])->assertForbidden();
        $this->delete(route('user.tasks.destroy', $task))->assertForbidden();

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Private task']);
    }

    public function test_user_cannot_assign_another_users_category(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create();
        $category = $otherUser->categories()->create(['name' => 'Private']);

        $response = $this->actingAs($user)->from(route('user.tasks.create'))->post(route('user.tasks.store'), [
            'title' => 'Test task',
            'category_id' => $category->id,
        ]);

        $response->assertSessionHasErrors('category_id');
        $this->assertDatabaseMissing('tasks', ['user_id' => $user->id, 'title' => 'Test task']);
    }

    public function test_task_search_and_status_filter_are_scoped_to_the_authenticated_user(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create();
        $status = TaskStatus::create(['name' => 'In progress']);
        $user->tasks()->create([
            'title' => 'Prepare weekly report',
            'task_status_id' => $status->id,
        ]);
        $user->tasks()->create(['title' => 'Prepare personal notes']);
        $otherUser->tasks()->create([
            'title' => 'Prepare confidential report',
            'task_status_id' => $status->id,
        ]);

        $response = $this->actingAs($user)->get(route('user.tasks.index', [
            'search' => 'report',
            'status_id' => $status->id,
        ]));

        $response->assertOk()
            ->assertSee('Prepare weekly report')
            ->assertDontSee('Prepare personal notes')
            ->assertDontSee('Prepare confidential report');
    }

    public function test_calendar_shows_only_the_authenticated_users_tasks_in_the_selected_month(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherUser = User::factory()->create();
        $user->tasks()->create([
            'title' => 'My October deadline',
            'due_date' => '2026-10-15 09:30:00',
        ]);
        $otherUser->tasks()->create([
            'title' => 'Private October deadline',
            'due_date' => '2026-10-15 10:30:00',
        ]);
        $user->tasks()->create([
            'title' => 'My November deadline',
            'due_date' => '2026-11-15 09:30:00',
        ]);

        $response = $this->actingAs($user)->get(route('user.calendar', [
            'year' => 2026,
            'month' => 10,
        ]));

        $response->assertOk()
            ->assertSee('My October deadline')
            ->assertDontSee('Private October deadline')
            ->assertDontSee('My November deadline')
            ->assertSee('Oktober 2026')
            ->assertSee('id="user-calendar"', false);
    }

    public function test_calendar_shows_scheduled_times_in_local_time_order(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $user->tasks()->create([
            'title' => 'Jadwal pagi',
            'starts_at' => '2026-10-14 18:30:00',
            'ends_at' => '2026-10-14 19:30:00',
        ]);
        $user->tasks()->create([
            'title' => 'Jadwal sore',
            'starts_at' => '2026-10-15 10:00:00',
            'ends_at' => '2026-10-15 11:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('user.calendar', ['year' => 2026, 'month' => 10]))
            ->assertOk()
            ->assertSeeInOrder(['01:30–02:30', 'Jadwal pagi', '17:00–18:00', 'Jadwal sore']);
    }

    public function test_category_colors_are_shown_in_the_task_list_and_calendar(): void
    {
        $user = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $category = $user->categories()->create([
            'name' => 'Belajar',
            'color' => '#22AA44',
        ]);
        $user->tasks()->create([
            'title' => 'Latihan',
            'category_id' => $category->id,
            'starts_at' => '2026-10-15 03:00:00',
            'ends_at' => '2026-10-15 04:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('user.tasks.index'))
            ->assertOk()
            ->assertSee('background-color: #22AA44', false)
            ->assertSee('Belajar');

        $this->get(route('user.calendar', ['year' => 2026, 'month' => 10]))
            ->assertOk()
            ->assertSee('background-color: #22AA44', false)
            ->assertSee('Latihan');
    }

    public function test_due_date_filter_supports_today_upcoming_overdue_and_no_due_date(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->tasks()->create(['title' => 'Due today', 'due_date' => now()->addHour()]);
        $user->tasks()->create(['title' => 'Due later', 'due_date' => now()->addDay()]);
        $user->tasks()->create(['title' => 'Already overdue', 'due_date' => now()->subDay()]);
        $user->tasks()->create(['title' => 'No due date']);

        $this->actingAs($user)
            ->get(route('user.tasks.index', ['due' => 'today']))
            ->assertSee('Due today')
            ->assertDontSee('Due later')
            ->assertDontSee('Already overdue');

        $this->get(route('user.tasks.index', ['due' => 'upcoming']))
            ->assertSee('Due later')
            ->assertDontSee('Due today');

        $this->get(route('user.tasks.index', ['due' => 'overdue']))
            ->assertSee('Already overdue')
            ->assertDontSee('Due later');

        $this->get(route('user.tasks.index', ['due' => 'none']))
            ->assertSee('No due date')
            ->assertDontSee('Due today');
    }

    public function test_due_date_filter_uses_the_users_local_day(): void
    {
        $this->travelTo(now()->parse('2026-10-15 02:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'America/Los_Angeles']);
        $user->tasks()->create([
            'title' => 'Late local evening',
            'due_date' => '2026-10-15 06:30:00',
        ]);

        $this->actingAs($user)
            ->get(route('user.tasks.index', ['due' => 'today']))
            ->assertOk()
            ->assertSee('Late local evening');
    }

    public function test_overdue_filter_excludes_completed_tasks_and_includes_elapsed_schedule_end(): void
    {
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-11-01 12:00:00', 'UTC'));
        $user = User::factory()->create(['timezone' => 'UTC']);
        $complete = TaskStatus::create(['name' => 'Selesai']);
        $user->tasks()->create(['title' => 'Terlambat selesai', 'task_status_id' => $complete->id, 'due_date' => '2026-10-31 10:00:00']);
        $user->tasks()->create(['title' => 'Tenggat lewat', 'due_date' => '2026-10-31 10:00:00']);
        $user->tasks()->create(['title' => 'Jadwal berakhir', 'ends_at' => '2026-10-31 10:00:00']);

        $this->actingAs($user)->get(route('user.tasks.index', ['due' => 'overdue']))
            ->assertOk()
            ->assertSee('Tenggat lewat')
            ->assertSee('Jadwal berakhir')
            ->assertDontSee('Terlambat selesai');
    }

    public function test_database_seeder_adds_default_task_statuses(): void
    {
        $this->seed();

        $this->assertDatabaseHas('task_statuses', ['name' => 'Belum dimulai']);
        $this->assertDatabaseHas('task_statuses', ['name' => 'Sedang dikerjakan']);
        $this->assertDatabaseHas('task_statuses', ['name' => 'Selesai']);
    }
}
