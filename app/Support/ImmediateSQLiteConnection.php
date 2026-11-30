<?php

namespace App\Support;

use Illuminate\Database\SQLiteConnection;
use InvalidArgumentException;

class ImmediateSQLiteConnection extends SQLiteConnection
{
    protected function executeBeginTransactionStatement()
    {
        if (PHP_VERSION_ID >= 80400) {
            parent::executeBeginTransactionStatement();

            return;
        }

        $mode = $this->getConfig('transaction_mode') ?? 'DEFERRED';
        if (! in_array($mode, ['DEFERRED', 'IMMEDIATE', 'EXCLUSIVE'], true)) {
            throw new InvalidArgumentException('SQLite transaction mode is invalid.');
        }

        $this->getPdo()->exec("BEGIN {$mode} TRANSACTION");
    }
}
