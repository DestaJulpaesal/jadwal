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
}
