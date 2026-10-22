<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$user = App\Models\User::find(2);
Illuminate\Support\Facades\Auth::login($user);

$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Start session for auth middleware
$session = $app->make('session');
$session->start();
$session->put('login_web_' . sha1(Illuminate\Auth\SessionGuard::class), $user->getAuthIdentifier());
$session->save();

$request = Illuminate\Http\Request::create('/eventos/22/history', 'GET');
$request->setLaravelSession($session);
$request->setUserResolver(fn () => $user);

$response = $kernel->handle($request);
echo "Status: " . $response->getStatusCode() . "\n";
if ($response->getStatusCode() >= 400) {
    $body = $response->getContent();
    file_put_contents('/tmp/history-error.html', $body);
    // Try to find error text
    if (preg_match('/Symfony\\\\Component\\\\[^<]+/', $body, $m)) echo "Error: " . html_entity_decode(strip_tags($m[0])) . "\n";
    if (preg_match('/"message":"([^"]+)"/', $body, $m)) echo "JSON message: " . $m[1] . "\n";
    // search for common patterns in laravel error page
    preg_match_all('/<span class="text-gray-900[^"]*">([^<]+)<\/span>/', $body, $matches);
    if (!empty($matches[1])) echo "Spans: " . implode(' | ', array_slice($matches[1], 0, 5)) . "\n";
    echo "Body length: " . strlen($body) . "\n";
    echo substr(strip_tags($body), 0, 800) . "\n";
}
