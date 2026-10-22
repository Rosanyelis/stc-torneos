<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

// Step 1: get login page for CSRF
$getLogin = Illuminate\Http\Request::create('/login', 'GET');
$loginPage = $kernel->handle($getLogin);
preg_match('/name="_token" value="([^"]+)"/', $loginPage->getContent(), $tokenMatch);
$token = $tokenMatch[1] ?? '';
$cookies = [];
foreach ($loginPage->headers->getCookies() as $c) {
    $cookies[$c->getName()] = $c->getValue();
}

// Step 2: login POST
$cookieStr = http_build_query($cookies, '', '; ');
$cookieStr = str_replace('&', '; ', $cookieStr);
$loginPost = Illuminate\Http\Request::create('/login', 'POST', [
    'email' => 'administrador@gmail.com',
    'password' => 'admin',
    '_token' => $token,
], [], [], [
    'HTTP_COOKIE' => $cookieStr,
    'HTTP_ACCEPT' => 'text/html',
]);
$loginResp = $kernel->handle($loginPost);
foreach ($loginResp->headers->getCookies() as $c) {
    $cookies[$c->getName()] = $c->getValue();
}
$cookieStr = implode('; ', array_map(fn($k, $v) => "$k=$v", array_keys($cookies), $cookies));
echo "Login: " . $loginResp->getStatusCode() . "\n";

// Step 3: history
$historyReq = Illuminate\Http\Request::create('/eventos/22/history', 'GET', [], [], [], [
    'HTTP_COOKIE' => $cookieStr,
]);
$historyResp = $kernel->handle($historyReq);
echo "History: " . $historyResp->getStatusCode() . "\n";
$body = $historyResp->getContent();
file_put_contents('/tmp/history-result.html', $body);
if ($historyResp->getStatusCode() >= 400) {
    if (preg_match('/<div class="exception-title">.*?<\/div>\s*<div class="exception-message[^"]*">\s*<div class="open">(.*?)<\/div>/s', $body, $m)) {
        echo "Exception: " . trim(strip_tags($m[1])) . "\n";
    } elseif (preg_match('/ErrorException|Error:|Exception/', $body, $m)) {
        echo substr(strip_tags($body), 0, 1500) . "\n";
    }
}
