<?php

namespace Tests\Unit;

use App\Support\ImmediateSQLiteConnection;
use App\Support\Db as Transaction;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

class DbTest extends TestCase
{
    public function test_immediate_runs_and_commits_a_sqlite_operation(): void
    {
        $result = Transaction::immediate(fn () => DB::selectOne('SELECT 1 AS value')->value);

        $this->assertSame(1, $result);
        $this->assertFalse(\Illuminate\Support\Facades\DB::connection()->getPdo()->inTransaction());
    }

    public function test_immediate_uses_a_nested_transaction_when_one_is_active(): void
    {
        $result = DB::transaction(
            fn () => Transaction::immediate(fn () => DB::selectOne('SELECT 1 AS value')->value)
        );

        $this->assertSame(1, $result);
        $this->assertFalse(DB::connection()->getPdo()->inTransaction());
    }

    public function test_immediate_transaction_reserves_a_write_lock_and_tracks_its_level(): void
    {
        $database = tempnam(sys_get_temp_dir(), 'jadwal-sqlite-');
        $this->assertNotFalse($database);
        $connectionName = 'sqlite_immediate_test';
        config(['database.connections.'.$connectionName => array_replace(
            config('database.connections.sqlite'),
            ['database' => $database, 'busy_timeout' => 0]
        )]);

        try {
            $connection = DB::connection($connectionName);
            $this->assertInstanceOf(ImmediateSQLiteConnection::class, $connection);
            $connection->statement('CREATE TABLE immediate_lock_test (id INTEGER PRIMARY KEY)');
            $otherConnection = new PDO('sqlite:'.$database);
            $otherConnection->exec('PRAGMA busy_timeout = 0');

            $connection->transaction(function () use ($connection, $otherConnection): void {
                $this->assertSame(1, $connection->transactionLevel());

                try {
                    $otherConnection->exec('INSERT INTO immediate_lock_test DEFAULT VALUES');
                } catch (\PDOException $exception) {
                    $this->assertStringContainsString('locked', strtolower($exception->getMessage()));

                    return;
                }

                $this->fail('A second SQLite connection wrote while the immediate transaction held the lock.');
            });
        } finally {
            unset($otherConnection, $connection);
            DB::purge($connectionName);
            foreach ([$database, $database.'-wal', $database.'-shm'] as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
        }
    }
}
