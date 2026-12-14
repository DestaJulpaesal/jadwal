<?php

namespace Tests\Feature;

use App\Enums\TransactionType;
use App\Enums\WalletType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfflineSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_replayed_offline_task_creation_is_idempotent_per_user(): void
    {
        $user = User::factory()->create();
        $clientUuid = '8bb120d8-e077-4e51-9a7a-5f6840b63af2';
        $payload = [
            'title' => 'Tugas offline',
            'client_uuid' => $clientUuid,
        ];

        $this->actingAs($user)->post(route('user.tasks.store'), $payload)->assertRedirect();
        $this->post(route('user.tasks.store'), $payload)->assertRedirect();

        $this->assertSame(1, $user->tasks()->where('client_uuid', $clientUuid)->count());
    }

    public function test_replayed_offline_transaction_creation_is_idempotent_per_user(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create([
            'name' => 'Tunai',
            'type' => WalletType::Cash,
        ]);
        $clientUuid = '3bcd2674-b466-4fdd-ab0a-a7db4cc6f7a4';
        $payload = [
            'type' => TransactionType::Expense->value,
            'amount' => '15000',
            'wallet_id' => $wallet->id,
            'occurred_on' => now()->toDateString(),
            'client_uuid' => $clientUuid,
        ];

        $this->actingAs($user)->post(route('user.money.transactions.store'), $payload)->assertRedirect();
        $this->post(route('user.money.transactions.store'), $payload)->assertRedirect();

        $this->assertSame(1, $user->transactions()->where('client_uuid', $clientUuid)->count());
    }

    public function test_same_offline_client_uuid_is_independent_between_users(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        $clientUuid = '74ee791f-9313-49db-8418-17b6e0a57b2f';
        $payload = [
            'title' => 'Tugas offline',
            'client_uuid' => $clientUuid,
        ];

        $this->actingAs($firstUser)->post(route('user.tasks.store'), $payload)->assertRedirect();
        $this->actingAs($secondUser)->post(route('user.tasks.store'), $payload)->assertRedirect();

        $this->assertSame(1, $firstUser->tasks()->where('client_uuid', $clientUuid)->count());
        $this->assertSame(1, $secondUser->tasks()->where('client_uuid', $clientUuid)->count());
    }

    public function test_offline_task_update_is_rejected_when_the_server_record_changed(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Versi awal']);
        $baseUpdatedAt = now()->subMinute()->toIso8601String();
        $task->update(['title' => 'Diubah dari perangkat lain']);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->put(route('user.tasks.update', $task), [
                'title' => 'Diubah saat offline',
                'base_updated_at' => $baseUpdatedAt,
            ])
            ->assertStatus(409)
            ->assertJson(['conflict' => true]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Diubah dari perangkat lain',
        ]);
    }

    public function test_offline_task_update_succeeds_when_the_server_version_is_unchanged(): void
    {
        $user = User::factory()->create();
        $task = $user->tasks()->create(['title' => 'Versi awal']);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->put(route('user.tasks.update', $task), [
                'title' => 'Perubahan offline',
                'base_updated_at' => $task->updated_at->toIso8601String(),
            ])
            ->assertOk()
            ->assertJsonMissing(['conflict' => true]);

        $this->assertDatabaseHas('tasks', [
            'id' => $task->id,
            'title' => 'Perubahan offline',
        ]);
    }

    public function test_offline_transaction_update_is_rejected_when_the_server_record_changed(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create([
            'name' => 'Tunai',
            'type' => WalletType::Cash,
        ]);
        $transaction = $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::Expense,
            'amount' => 10000,
            'occurred_on' => now()->toDateString(),
            'note' => 'Versi awal',
        ]);
        $baseUpdatedAt = now()->subMinute()->toIso8601String();
        $transaction->update(['note' => 'Diubah dari perangkat lain']);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->patch(route('user.money.transactions.update', $transaction), [
                'type' => TransactionType::Expense->value,
                'amount' => '12000',
                'wallet_id' => $wallet->id,
                'occurred_on' => now()->toDateString(),
                'note' => 'Diubah saat offline',
                'base_updated_at' => $baseUpdatedAt,
            ])
            ->assertStatus(409)
            ->assertJson(['conflict' => true]);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'note' => 'Diubah dari perangkat lain',
            'amount' => 10000,
        ]);
    }

    public function test_offline_transaction_update_succeeds_when_the_server_version_is_unchanged(): void
    {
        $user = User::factory()->create();
        $wallet = $user->wallets()->create([
            'name' => 'Tunai',
            'type' => WalletType::Cash,
        ]);
        $transaction = $user->transactions()->create([
            'wallet_id' => $wallet->id,
            'type' => TransactionType::Expense,
            'amount' => 10000,
            'occurred_on' => now()->toDateString(),
            'note' => 'Versi awal',
        ]);

        $this->actingAs($user)
            ->withHeader('Accept', 'application/json')
            ->patch(route('user.money.transactions.update', $transaction), [
                'type' => TransactionType::Expense->value,
                'amount' => '12000',
                'wallet_id' => $wallet->id,
                'occurred_on' => now()->toDateString(),
                'note' => 'Perubahan offline',
                'base_updated_at' => $transaction->updated_at->toIso8601String(),
            ])
            ->assertOk()
            ->assertJsonMissing(['conflict' => true]);

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'note' => 'Perubahan offline',
            'amount' => 12000,
        ]);
    }
}
