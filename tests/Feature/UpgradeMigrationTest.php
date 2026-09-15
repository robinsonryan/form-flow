<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Upgrade path from a pre-0.3.0 schema
|--------------------------------------------------------------------------
|
| Installs built by 0.2.0 declared `id` as a bare `uuid` column (or with a
| `gen_random_uuid()` default) and minted keys in PHP. The upgrade migration
| has to give every one of those tables the `uuidv7()` default, and running it
| again must be harmless.
*/

it('sets the uuidv7 default on every table that lacks it, idempotently', function (): void {
    /** @var array<string, string> $tables */
    $tables = config('form-flow.tables');

    foreach ($tables as $table) {
        DB::statement("alter table {$table} alter column id drop default");
    }

    DB::statement('alter table '.$tables['flows'].' alter column id set default gen_random_uuid()');

    $migration = require __DIR__.'/../../database/migrations/2026_09_15_000000_add_default_uuidv7_to_form_flow_ids.php';
    $migration->up();
    $migration->up();

    foreach ($tables as $table) {
        $default = DB::table('information_schema.columns')
            ->whereRaw('table_schema = current_schema()')
            ->where('table_name', $table)
            ->where('column_name', 'id')
            ->value('column_default');

        expect($default)->toBe('uuidv7()', "{$table}.id should default to uuidv7()");
    }
});
