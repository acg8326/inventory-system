<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Available Tables ===\n";
$tables = DB::select('SHOW TABLES');
foreach ($tables as $table) {
    echo array_values((array)$table)[0] . "\n";
}
?>