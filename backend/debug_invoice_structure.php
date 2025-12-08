<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Invoice Table Structure ===\n";
$columns = DB::select("DESCRIBE invoices");
foreach ($columns as $column) {
    echo "Column: {$column->Field}, Type: {$column->Type}, Null: {$column->Null}, Key: {$column->Key}, Default: {$column->Default}\n";
}

echo "\n=== Sample Invoice Data ===\n";
$sampleInvoices = DB::table('invoices')->limit(3)->get();
foreach ($sampleInvoices as $invoice) {
    echo "Invoice: " . json_encode($invoice, JSON_PRETTY_PRINT) . "\n";
}
?>