<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB as Database;

class Db
{
    /**
     * Run a callback inside an IMMEDIATE transaction.
     */
    public static function immediate(callable $callback): mixed
    {
        return Database::connection()->transaction(Closure::fromCallable($callback));
    }
}
