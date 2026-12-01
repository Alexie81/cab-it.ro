<?php
declare(strict_types=1);

// Validation only: no database writes, browser subscriptions or network requests.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once __DIR__ . '/../cabit-cms/notifications.php';

$encode = static fn(string $bytes): string => rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
$keys = ['p256dh' => $encode("\x04" . str_repeat("\x01", 64)), 'auth' => $encode(str_repeat("\x02", 16))];
$accepted = [
    'https://fcm.googleapis.com/fcm/send/fixture',
    'https://fcm.googleapis.com/wp/fixture',
    'https://jmt17.google.com/fcm/send/fixture',
    'https://updates.push.services.mozilla.com/wpush/v2/fixture',
    'https://web.push.apple.com/fixture',
    'https://wns2.notify.windows.com/fixture',
];
$rejected = [
    'https://jmt17.google.com.evil.test/fixture',
    'https://unrelated.google.com/fixture',
    'https://fcm.googleapis.com.evil.test/fixture',
    'https://fcm.googleapis.com@localhost/fixture',
    'https://user:password@jmt17.google.com/fixture',
    'https://127.0.0.1/fixture',
    'http://jmt17.google.com/fcm/send/fixture',
    'https://jmt17.google.com:443/fixture',
    'https://jmt17.google.com/fixture#fragment',
    'https://notify.windows.com.evil.test/fixture',
];
foreach ($accepted as $url) {
    $result = cms_push_validate(['endpoint' => $url, 'keys' => $keys]);
    if ($result['endpoint'] !== $url || $result['keys'] !== $keys) {
        throw new RuntimeException('Accepted subscription was modified.');
    }
}
foreach ($rejected as $url) {
    try { cms_push_validate(['endpoint' => $url, 'keys' => $keys]); }
    catch (InvalidArgumentException $expected) { continue; }
    throw new RuntimeException('Unsafe endpoint accepted: ' . $url);
}
foreach (['p256dh', 'auth'] as $name) {
    $invalidKeys = $keys;
    $invalidKeys[$name] = $encode('too short');
    try { cms_push_validate(['endpoint' => $accepted[2], 'keys' => $invalidKeys]); }
    catch (InvalidArgumentException $expected) { continue; }
    throw new RuntimeException('Invalid push key accepted: ' . $name);
}
echo 'PASS: 6 providers/endpoints, 10 rejected URLs, 2 invalid keys; no writes or requests.' . PHP_EOL;
