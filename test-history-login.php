<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Login request
$login = Illuminate\Http\Request::create('/login', 'POST', [
    'email' => 'administrador@gmail.com',
    'password' => 'admin',
], [], [], ['HTTP_ACCEPT' => 'text/html']);
$loginResponse = $kernel->handle($login);
$cookies = $loginResponse->headers->getCookies();
$cookieHeader = implode('; ', array_map(fn($c) => $c->getName().'='.$c->getValue(), $cookies));

echo "Login status: " . $loginResponse->getStatusCode() . "\n";

$history = Illuminate\Http\Request::create('/eventos/22/history', 'GET', [], [], [], [
    'HTTP_COOKIE' => $cookieHeader,
    'HTTP_ACCEPT' => 'text/html',
]);
$historyResponse = $kernel->handle($history);
echo "History status: " . $historyResponse->getStatusCode() . "\n";
if ($historyResponse->getStatusCode() >= 400) {
    $body = $historyResponse->getContent();
    if (preg_match('/<title>(.*?)<\/title>/s', $body, $m)) echo "Title: " . $m[1] . "\n";
    if (preg_match('/class="message"[^>]*>(.*?)<\/div>/s', $body, $m)) echo "Message: " . strip_tags($m[1]) . "\n";
    if (preg_match('/<!--(.*?)-->/s', $body, $m)) echo "Comment: " . substr($m[1], 0, 500) . "\n";
    // extract exception from igniter page
    if (preg_match('/exception-message[^>]*>(.*?)<\/div>/s', $body, $m)) echo "Exception: " . strip_tags($m[1]) . "\n";
    file_put_contents('/tmp/history-500.html', $body);
    echo "Saved body to /tmp/history-500.html (" . strlen($body) . " bytes)\n";
}
