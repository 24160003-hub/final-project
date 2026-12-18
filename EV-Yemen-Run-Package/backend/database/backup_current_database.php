<?php

// Explicit, read-only logical snapshot helper. Run before additive migrations.
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
$tables = Illuminate\Support\Facades\DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'");
$out = "-- EV Yemen pre booking-wallet backup ".date('c')."\nSET FOREIGN_KEY_CHECKS=0;\n";
foreach ($tables as $item) {
    $values = array_values((array) $item); $table = $values[0];
    $quoted = '`'.str_replace('`', '``', $table).'`';
    $definition = Illuminate\Support\Facades\DB::select('SHOW CREATE TABLE '.$quoted)[0];
    $create = array_values((array) $definition)[1];
    $out .= "\nDROP TABLE IF EXISTS {$quoted};\n{$create};\n";
    $rows = Illuminate\Support\Facades\DB::table($table)->get();
    foreach ($rows as $row) {
        $fields = array_keys((array) $row); $columns = implode(',', array_map(fn($f) => '`'.str_replace('`','``',$f).'`', $fields));
        $data = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values((array) $row));
        $out .= 'INSERT INTO '.$quoted.' ('.$columns.') VALUES ('.implode(',', $data).");\n";
    }
}
$out .= "SET FOREIGN_KEY_CHECKS=1;\n";
$path = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'ev-yemen-pre-wallet-'.date('Ymd-His').'.sql';
if (file_put_contents($path, $out, LOCK_EX) === false) { fwrite(STDERR, "Could not write the database backup.\n"); exit(1); }
fwrite(STDOUT, "Backup created with ".count($tables)." tables: {$path}\n");
