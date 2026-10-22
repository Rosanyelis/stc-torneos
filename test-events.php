<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make('Illuminate\Contracts\Console\Kernel');
$kernel->bootstrap();

use App\Models\Event;
use App\Http\Controllers\EventController;
use Illuminate\Http\Request;

echo "=== Test Event::withCount ===\n";
try {
    $events = Event::withCount(['clubs', 'suppliers'])->orderBy('created_at', 'desc')->limit(3)->get();
    echo "OK - " . $events->count() . " events\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== Test history page data ===\n";
try {
    $event = Event::find(22);
    if (!$event) throw new Exception('Event 22 not found');
    $clubs = $event->clubs()->orderBy('name', 'asc')->get();
    echo "OK - Event: {$event->name}, clubs: {$clubs->count()}\n";
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== Test EventMovementView ===\n";
try {
    if (!class_exists('App\Models\EventMovementView')) {
        echo "ERROR: EventMovementView class not found\n";
    } else {
        $count = App\Models\EventMovementView::where('event_id', 22)->count();
        echo "OK - movements: $count\n";
    }
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
