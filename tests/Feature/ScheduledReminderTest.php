<?php

namespace Tests\Feature;

use App\Enums\HabitFrequency;
use App\Models\ReminderDelivery;
use App\Models\User;
use App\Services\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ScheduledReminderTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_and_habit_reminder_preferences_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('user.tasks.store'), [
            'title' => 'Meeting',
            'starts_at' => '2026-12-10T09:00',
            'ends_at' => '2026-12-10T10:00',
            'due_date' => '2026-12-10T10:00',
            'reminder_minutes_before' => 15,
            'recurrence' => 'none',
        ])->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'user_id' => $user->id,
            'title' => 'Meeting',
            'reminder_minutes_before' => 15,
        ]);

        $this->actingAs($user)->post(route('user.habits.store'), [
            'title' => 'Minum air',
            'frequency' => HabitFrequency::Daily->value,
            'starts_on' => '2026-12-10',
            'preferred_time' => '08:00',
            'reminder_enabled' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('habits', [
            'user_id' => $user->id,
            'title' => 'Minum air',
            'reminder_enabled' => true,
        ]);
    }

    public function test_task_reminder_preference_is_saved_when_task_is_updated(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create([
            'title' => 'Rapat',
            'starts_at' => '2026-12-10 09:00:00',
            'reminder_minutes_before' => 15,
        ]);

        $this->actingAs($user)
            ->put(route('user.tasks.update', $task), [
                'title' => 'Rapat diperbarui',
                'starts_at' => '2026-12-10T10:00',
                'ends_at' => '2026-12-10T11:00',
                'reminder_minutes_before' => 60,
                'recurrence' => 'none',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertSame(60, $task->fresh()->reminder_minutes_before);
    }

    public function test_task_reminder_is_sent_once_and_is_deduplicated(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-10 09:00:00', 'UTC'));
        $user = User::factory()->create([
            'timezone' => 'UTC',
            'push_enabled' => true,
        ]);
        $user->pushSubscriptions()->create([
            'endpoint_hash' => hash('sha256', 'test-endpoint'),
            'endpoint' => 'https://push.example.test/subscription',
            'public_key' => 'public-key',
            'auth_token' => 'auth-token',
        ]);
        $task = $user->tasks()->create([
            'title' => 'Rapat',
            'starts_at' => '2026-12-10 09:15:00',
            'reminder_minutes_before' => 15,
        ]);

        $sender = \Mockery::mock(WebPushSender::class);
        $sender->shouldReceive('send')->once()->withArgs(
            fn (User $recipient, array $payload) => $recipient->is($user)
                && $payload['title'] === 'Pengingat tugas'
                && $payload['body'] === 'Rapat'
                && str_contains($payload['snooze_url'], '/reminders/')
        );
        $this->app->instance(WebPushSender::class, $sender);

        $this->artisan('app:send-scheduled-reminders')->assertSuccessful();
        $this->artisan('app:send-scheduled-reminders')->assertSuccessful();

        $this->assertDatabaseCount('reminder_deliveries', 1);
        $delivery = ReminderDelivery::firstOrFail();
        $this->assertSame((string) $task->id, (string) $delivery->remindable_id);
        $this->assertNotNull($delivery->sent_at);
    }

    public function test_signed_snooze_temporary_stops_the_same_reminder(): void
    {
        $user = User::factory()->create();
        $delivery = ReminderDelivery::create([
            'user_id' => $user->id,
            'remindable_type' => 'task',
            'remindable_id' => 123,
            'occurrence_key' => 'task-123-202612100900',
            'scheduled_at' => Carbon::now(),
            'sent_at' => Carbon::now(),
        ]);
        $url = URL::temporarySignedRoute(
            'user.reminders.snooze',
            now()->addHour(),
            ['delivery' => $delivery->id, 'minutes' => 15]
        );

        $this->actingAs($user)->get($url)
            ->assertOk();

        $this->assertNull($delivery->fresh()->sent_at);
        $this->assertNotNull($delivery->fresh()->snoozed_until);
    }
}
