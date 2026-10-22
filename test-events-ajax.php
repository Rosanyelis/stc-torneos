<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Event;
use Yajra\DataTables\Facades\DataTables;

echo "=== Simulate events index AJAX ===\n";
try {
    $data = Event::withCount(['clubs', 'suppliers'])->orderBy('created_at', 'desc');
    $result = DataTables::eloquent($data)
        ->addColumn('clubs_count', fn ($row) => $row->clubs_count ?? 0)
        ->addColumn('suppliers_count', fn ($row) => $row->suppliers_count ?? 0)
        ->addColumn('actions', fn ($row) => view('events.actions', ['id' => $row->id])->render())
        ->rawColumns(['actions'])
        ->make(true);
    echo "OK - JSON length: " . strlen($result->getContent()) . "\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
}

echo "\n=== Render events.index view ===\n";
try {
    $html = view('events.index')->render();
    echo "OK - HTML length: " . strlen($html) . "\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
}
