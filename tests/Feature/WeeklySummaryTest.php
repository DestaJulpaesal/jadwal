<?php

namespace Tests\Feature;

use App\Mail\WeeklySummaryMail;
use App\Models\User;
use App\Services\WeeklySummary;
use App\Services\WebPushSender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class WeeklySummaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_weekly_summary_settings_can_be_saved(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.update'), [
                'timezone' => 'Asia/Jakarta',
                'week_starts_on' => 'monday',
                'theme' => 'light',
                'digest_enabled' => false,
                'digest_time' => '07:00',
                'digest_days' => [1, 2, 3, 4, 5, 6, 7],
                'weekly_summary_enabled' => true,
                'weekly_summary_day' => 7,
                'weekly_summary_time' => '09:30',
                'hide_financial_amounts' => false,
                'dashboard_sections' => [
                    'attention' => true,
                    'habits' => true,
                    'today_tasks' => true,
                    'upcoming' => true,
                    'finance' => true,
                    'goals' => true,
                ],
            ])
            ->assertRedirect(route('settings.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'weekly_summary_enabled' => true,
            'weekly_summary_day' => 7,
            'weekly_summary_time' => '09:30',
        ]);
    }

    public function test_weekly_summary_aggregates_previous_week(): void
    {
        $user = User::factory()->create([
            'timezone' => 'Asia/Jakarta',
            'week_starts_on' => 'monday',
        ]);
        $completedStatus = \App\Models\TaskStatus::create([
            'name' => 'Selesai',
            'is_completed' => true,
        ]);
        $user->tasks()->create([
            'title' => 'Selesai minggu lalu',
            'task_status_id' => $completedStatus->id,
            'completed_at' => Carbon::parse('2026-12-06 03:00:00', 'UTC'),
        ]);
        $user->transactions()->create([
            'wallet_id' => $user->wallets()->create([
                'name' => 'Dompet',
                'type' => 'cash',
                'opening_balance' => 0,
            ])->id,
            'type' => 'expense',
            'amount' => 25000,
            'occurred_on' => '2026-12-05',
        ]);

        $summary = app(WeeklySummary::class)->forUser(
            $user,
            Carbon::parse('2026-12-10 12:00:00', 'Asia/Jakarta')
        );

        $this->assertSame(1, $summary['completed_tasks']);
        $this->assertSame(25000, $summary['expense']);
        $this->assertSame('2026-11-30', $summary['start']->toDateString());
    }

    public function test_weekly_summary_is_sent_once_by_email_and_push(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-13 09:30:00', 'Asia/Jakarta'));
        Mail::fake();
        $user = User::factory()->create([
            'timezone' => 'Asia/Jakarta',
            'weekly_summary_enabled' => true,
            'weekly_summary_day' => 7,
            'weekly_summary_time' => '09:00',
            'push_enabled' => false,
        ]);

        $sender = \Mockery::mock(WebPushSender::class);
        $sender->shouldNotReceive('send');
        $this->app->instance(WebPushSender::class, $sender);

        $this->artisan('app:send-weekly-summary')->assertSuccessful();
        $this->artisan('app:send-weekly-summary')->assertSuccessful();

        Mail::assertSent(WeeklySummaryMail::class, 1);
        $this->assertSame(
            '2026-12-13',
            $user->fresh()->weekly_summary_last_sent_on->toDateString()
        );
    }
}
