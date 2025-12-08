<?php
require_once 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== User-Organization Debug ===\n";

$users = DB::table('users')->select('id', 'name', 'email', 'org_id')->get();
foreach ($users as $user) {
    echo "User ID: {$user->id}, Name: {$user->name}, Email: {$user->email}, Org ID: {$user->org_id}\n";
}
?>