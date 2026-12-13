<?php

namespace App\Libraries;

/**
 * Driver-aware row locking clause.
 *
 * Production runs on MySQL/MariaDB, where `FOR UPDATE` serialises concurrent
 * registration updates. SQLite (used by the automated test suite) does not
 * support the clause, so tests can exercise the same code path without it.
 */
final class DbLock
{
    public static function forUpdate($db): string
    {
        return in_array($db->DBDriver, ['MySQLi', 'Postgre'], true) ? ' FOR UPDATE' : '';
    }
}
