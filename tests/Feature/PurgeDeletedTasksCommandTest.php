<?php

namespace Tests\Feature;

use App\Models\User;
use App\Enums\TransactionType;
use App\Enums\WalletType;
use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurgeDeletedTasksCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_purges_only_tasks_deleted_more_than_thirty_days_ago(): void
    {
        $this->travelTo(now()->startOfDay());
        $user = User::factory()->create();
        $oldTask = $user->tasks()->create(['title' => 'Tugas lama']);
        $recentTask = $user->tasks()->create(['title' => 'Tugas baru']);
        $oldHabit = $user->habits()->create([
            'title' => 'Kebiasaan lama',
            'frequency' => 'daily',
            'starts_on' => now()->toDateString(),
        ]);
        $category = Category::query()->create(['name' => 'Kategori lama', 'color' => '#2563EB']);
        $categorizedTask = $user->tasks()->create([
            'category_id' => $category->id,
            'title' => 'Tugas tetap ada',
        ]);
        $wallet = $user->wallets()->create(['name' => 'Tunai', 'type' => WalletType::Cash]);
        $oldTransaction = $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::Expense,
            'amount' => 100,
            'occurred_on' => now()->toDateString(),
        ]);
        $oldTask->delete();
        $recentTask->delete();
        $oldHabit->delete();
        $oldTransaction->delete();
        $category->delete();
        $oldTask->forceFill(['deleted_at' => now()->subDays(31)])->save();
        $recentTask->forceFill(['deleted_at' => now()->subDays(29)])->save();
        $oldHabit->forceFill(['deleted_at' => now()->subDays(31)])->save();
        $oldTransaction->forceFill(['deleted_at' => now()->subDays(31)])->save();
        $category->forceFill(['deleted_at' => now()->subDays(31)])->save();

        $this->artisan('tasks:purge-deleted')
            ->expectsOutput('4 data terhapus permanen.')
            ->assertSuccessful();

        $this->assertDatabaseMissing('tasks', ['id' => $oldTask->id]);
        $this->assertDatabaseMissing('habits', ['id' => $oldHabit->id]);
        $this->assertDatabaseMissing('transactions', ['id' => $oldTransaction->id]);
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseHas('tasks', ['id' => $categorizedTask->id, 'category_id' => null]);
        $this->assertSoftDeleted('tasks', ['id' => $recentTask->id]);
    }
}
