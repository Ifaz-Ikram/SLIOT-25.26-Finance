<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$sqlitePath = __DIR__.'/database/pg_export.sqlite';

// Define a temp sqlite connection
Config::set('database.connections.sqlite_export', [
    'driver' => 'sqlite',
    'database' => $sqlitePath,
    'prefix' => '',
    'foreign_key_constraints' => false,
]);

if (! file_exists($sqlitePath)) {
    touch($sqlitePath);
}

// Run migrations on the SQLite file
$kernel = $app->make(Kernel::class);
$kernel->call('migrate', ['--database' => 'sqlite_export', '--force' => true]);

$pg = DB::connection('pgsql');
$sqlite = DB::connection('sqlite_export');

$sqlite->statement('PRAGMA foreign_keys=OFF;');

$tables = $pg->select("select tablename from pg_tables where schemaname='public' order by tablename");
foreach ($tables as $t) {
    $table = $t->tablename;

    if ($table === 'migrations') {
        continue;
    }

    if (! Schema::connection('sqlite_export')->hasTable($table)) {
        echo "Skipping {$table} (not in sqlite schema)\n";

        continue;
    }

    $sqlite->table($table)->delete();

    $rows = $pg->table($table)->get();
    foreach ($rows as $row) {
        $sqlite->table($table)->insert((array) $row);
    }

    echo "Copied {$table} (".count($rows)." rows)\n";
}

$sqlite->statement('PRAGMA foreign_keys=ON;');

echo "DONE: {$sqlitePath}\n";
