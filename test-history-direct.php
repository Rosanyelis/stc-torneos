<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Http\Controllers\EventController;
use Illuminate\Support\Facades\Auth;

$user = App\Models\User::first();
Auth::login($user);

echo "=== Direct controller history(22) ===\n";
try {
    $controller = app(EventController::class);
    $response = $controller->history(22);
    if ($response instanceof Illuminate\View\View) {
        $html = $response->render();
        echo "OK View rendered, length: " . strlen($html) . "\n";
    } else {
        echo "Response type: " . get_class($response) . "\n";
    }
} catch (Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
    echo $e->getFile() . ':' . $e->getLine() . "\n";
    echo $e->getTraceAsString() . "\n";
}

echo "\n=== Check storage link ===\n";
echo "public/storage exists: " . (is_link('/var/www/stc-torneos/public/storage') ? 'yes' : 'no') . "\n";
echo "storage writable: " . (is_writable('/var/www/stc-torneos/storage/logs') ? 'yes' : 'no') . "\n";
echo "log owner: ";
system('ls -la /var/www/stc-torneos/storage/logs/laravel-2026-09-02.log 2>/dev/null');
