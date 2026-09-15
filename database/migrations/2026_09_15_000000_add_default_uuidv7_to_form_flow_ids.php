<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives every package table's `id` the `uuidv7()` column default on installs
 * built before 0.3.0.
 *
 * Up to 0.2.0 the package minted its own UUID4 keys in PHP on a `creating`
 * hook (or, with `native_uuids` on, declared a `gen_random_uuid()` default), so
 * an install ran happily with no `uuidv7()` default. 0.3.0 stops generating keys
 * in PHP entirely, which makes the column default the only thing left. Without
 * this migration the next insert on any of these tables fails with a not-null
 * violation.
 *
 * SET DEFAULT replaces whatever is there (nothing, or `gen_random_uuid()`), so
 * running this twice is the same as running it once. Existing rows keep their
 * UUID4 keys; only new rows are UUID7.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        foreach ($this->tables() as $table) {
            if (! Schema::hasTable($table) || $this->columnType($table, 'id') !== 'uuid') {
                continue;
            }

            DB::statement("alter table {$table} alter column id set default uuidv7()");
        }
    }

    /**
     * Deliberately empty. Dropping the default would leave every subsequent
     * insert with nothing to generate a key — the exact breakage this migration
     * exists to prevent. The create migrations' own `down()` drops the tables.
     */
    public function down(): void {}

    /** @return list<string> */
    private function tables(): array
    {
        /** @var array<string, string> $tables */
        $tables = config('form-flow.tables', []);

        return array_values(array_map('strval', $tables));
    }

    private function columnType(string $table, string $column): string
    {
        $type = DB::table('information_schema.columns')
            ->whereRaw('table_schema = current_schema()')
            ->where('table_name', $table)
            ->where('column_name', $column)
            ->value('data_type');

        return is_string($type) ? $type : 'missing';
    }
};
