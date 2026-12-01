<?php
declare(strict_types=1);

require_once __DIR__ . '/cabit-cms/site-statistics.php';

header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
$host = $_SERVER['HTTP_HOST'] ?? '';
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!in_array($origin, ['https://' . $host, 'http://' . $host], true)
    || ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin') !== 'same-origin') {
    http_response_code(403);
    exit;
}
if (($_SERVER['HTTP_DNT'] ?? '') === '1' || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1') {
    http_response_code(204);
    exit;
}
$body = file_get_contents('php://input', false, null, 0, 65);
$event = is_string($body) && strlen($body) <= 64 ? json_decode($body, true) : null;
if (!is_string($event) || !in_array($event, ['views', 'phone', 'whatsapp', 'email'], true)) {
    http_response_code(400);
    exit;
}
try {
    cms_stats_record($event, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '');
    http_response_code(204);
} catch (Throwable $error) {
    error_log('CAB-IT: măsurarea locală a traficului este indisponibilă.');
    http_response_code(503);
}
