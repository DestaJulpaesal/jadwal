<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\TaskStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class TaskBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_json_backup_round_trips_owned_tasks_and_can_be_imported_repeatedly(): void
    {
        $owner = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $otherUser = User::factory()->create();
        $targetUser = User::factory()->create(['timezone' => 'Asia/Jakarta']);
        $status = TaskStatus::query()->create(['name' => 'Dalam proses']);
        $category = new Category(['name' => 'Kuliah', 'color' => '#82A5F4']);
        $category->user()->associate($owner);
        $category->save();
        $rootUuid = '3b241101-e2bb-4255-8caf-4136c566a962';
        $childUuid = '3b241101-e2bb-4255-8caf-4136c566a963';

        $root = $owner->tasks()->create([
            'task_status_id' => $status->id,
            'category_id' => $category->id,
            'title' => 'Belajar',
            'priority' => 'high',
            'starts_at' => '2026-12-21 02:00:00',
            'ends_at' => '2026-12-21 03:00:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [1],
            'recurrence_anchor_day' => 21,
            'client_uuid' => $rootUuid,
        ]);
        $owner->tasks()->create([
            'task_status_id' => $status->id,
            'category_id' => $category->id,
            'title' => 'Belajar',
            'priority' => 'high',
            'starts_at' => '2026-12-28 02:00:00',
            'ends_at' => '2026-12-28 03:00:00',
            'recurrence' => 'weekly',
            'recurrence_days' => [1],
            'recurrence_parent_id' => $root->id,
            'occurrence_date' => '2026-12-28',
            'client_uuid' => $childUuid,
        ]);
        $otherUser->tasks()->create(['title' => 'Rahasia pengguna lain']);

        $response = $this->actingAs($owner)
            ->get(route('settings.backups.tasks.download'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json; charset=UTF-8')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $backup = json_decode($response->streamedContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('jadwal-task-backup', $backup['format']);
        $this->assertSame(1, $backup['version']);
        $this->assertCount(2, $backup['tasks']);
        $this->assertSame('Belajar', $backup['tasks'][0]['title']);
        $this->assertSame('2026-12-21T09:00:00', $backup['tasks'][0]['starts_at']);
        $this->assertSame('Kuliah', $backup['tasks'][0]['category']['name']);
        $this->assertSame('Dalam proses', $backup['tasks'][0]['status']);
        $this->assertSame($rootUuid, $backup['tasks'][1]['recurrence_parent_uuid']);
        $this->assertStringNotContainsString('Rahasia pengguna lain', $response->streamedContent());

        $content = json_encode($backup, JSON_THROW_ON_ERROR);
        $this->actingAs($targetUser)
            ->post(route('settings.backups.tasks.restore'), [
                'backup' => UploadedFile::fake()->createWithContent('cadangan.json', $content),
            ])
            ->assertRedirect(route('settings.edit'));
        $targetUser->tasks()->where('client_uuid', $rootUuid)->update(['title' => 'Perubahan lokal']);
        $this->post(route('settings.backups.tasks.restore'), [
            'backup' => UploadedFile::fake()->createWithContent('cadangan.json', $content),
        ])->assertRedirect(route('settings.edit'));

        $restoredTasks = $targetUser->tasks()->with('category')->orderBy('id')->get();
        $this->assertCount(2, $restoredTasks);
        $this->assertSame($rootUuid, $restoredTasks[0]->client_uuid);
        $this->assertSame('Belajar', $restoredTasks[0]->title);
        $this->assertSame('2026-12-21 02:00:00', $restoredTasks[0]->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame($status->id, $restoredTasks[0]->task_status_id);
        $this->assertSame('Kuliah', $restoredTasks[0]->category->name);
        $this->assertSame($targetUser->id, $restoredTasks[0]->category->user_id);
        $this->assertSame($restoredTasks[0]->id, $restoredTasks[1]->recurrence_parent_id);
        $this->assertSame($childUuid, $restoredTasks[1]->client_uuid);
    }

    public function test_invalid_backup_is_rejected_without_creating_records(): void
    {
        $user = User::factory()->create();
        $categoryCount = Category::query()->count();

        $this->actingAs($user)
            ->from(route('settings.edit'))
            ->post(route('settings.backups.tasks.restore'), [
                'backup' => UploadedFile::fake()->createWithContent('cadangan.json', '{"format":"unknown"}'),
            ])
            ->assertRedirect(route('settings.edit'))
            ->assertSessionHasErrors('backup');

        $this->assertSame(0, $user->tasks()->count());
        $this->assertSame($categoryCount, Category::query()->count());
    }

    public function test_import_updates_only_the_current_users_matching_backup_identifier(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $uuid = '3b241101-e2bb-4255-8caf-4136c566a964';
        $otherTask = $otherUser->tasks()->create([
            'title' => 'Jangan diubah',
            'client_uuid' => $uuid,
        ]);
        $payload = $this->backupPayload([[
            'client_uuid' => $uuid,
            'title' => 'Tugas dipulihkan',
            'description' => null,
            'priority' => 'medium',
            'due_date' => null,
            'starts_at' => null,
            'ends_at' => null,
            'completed_at' => null,
            'status' => null,
            'category' => null,
            'recurrence' => 'none',
            'recurrence_days' => null,
            'recurrence_until' => null,
            'recurrence_anchor_day' => null,
            'occurrence_date' => null,
            'recurrence_parent_uuid' => null,
            'reminder_minutes_before' => null,
            'deleted_at' => null,
        ]]);

        $this->actingAs($user)
            ->post(route('settings.backups.tasks.restore'), [
                'backup' => UploadedFile::fake()->createWithContent('cadangan.json', json_encode($payload, JSON_THROW_ON_ERROR)),
            ])
            ->assertRedirect(route('settings.edit'));

        $this->assertSame('Jangan diubah', $otherTask->fresh()->title);
        $this->assertSame('Tugas dipulihkan', $user->tasks()->firstOrFail()->title);
        $this->assertSame(1, $user->tasks()->count());
    }

    private function backupPayload(array $tasks): array
    {
        return [
            'format' => 'jadwal-task-backup',
            'version' => 1,
            'exported_at' => '2026-12-22T12:00:00+07:00',
            'timezone' => 'Asia/Jakarta',
            'tasks' => $tasks,
        ];
    }
}
