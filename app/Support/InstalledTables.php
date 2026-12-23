<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remembers which tables are installed. Module and permission checks ask this
 * hundreds of times per page, and every answer used to be a schema query.
 */
final class InstalledTables
{
    /** @var array<string, true> */
    private static array $installed = [];

    public static function has(string $table): bool
    {
        $connection = DB::connection();
        $key = $connection->getName().'|'.$connection->getDatabaseName().'|'.$table;

        // Only "yes" is kept: a missing table may be migrated later.
        if (isset(self::$installed[$key])) {
            return true;
        }

        if (! Schema::hasTable($table)) {
            return false;
        }

        return self::$installed[$key] = true;
    }

    public static function forget(): void
    {
        self::$installed = [];
    }
}
