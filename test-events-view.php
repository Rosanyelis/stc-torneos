<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\User;
use Illuminate\Support\Facades\Auth;

$user = User::first();
Auth::login($user);

echo "=== Render events.index as user {$user->email} ===\n";
try {
    $html = view('events.index')->render();
    echo "OK - HTML length: " . strlen($html) . "\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
}

echo "\n=== Render events.history event 22 ===\n";
try {
    $event = App\Models\Event::find(22);
    $clubs = $event->clubs()->orderBy('name', 'asc')->get();
    $suppliers = App\Models\Supplier::orderBy('name', 'asc')->get();
    $expenses = App\Models\Expense::with('categoryExpense')->get();
    $currencies = App\Models\Currency::all();
    $categoryIncomes = App\Models\CategoryIncome::all();
    $categoryEgress = App\Models\CategoryEgress::all();
    $html = view('events.history', compact('event', 'clubs', 'suppliers', 'expenses', 'currencies', 'categoryIncomes', 'categoryEgress'))->render();
    echo "OK - HTML length: " . strlen($html) . "\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
}
