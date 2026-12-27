<?php
declare(strict_types=1);

// The landing form talks to this file: api.php (phone), ?step=resend, ?step=verify, ?step=complete.
require is_file(__DIR__ . '/../backend/src/app.php') ? __DIR__ . '/../backend/src/app.php' : __DIR__ . '/../src/app.php';

function reply(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

$step = $_GET['step'] ?? 'start';
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    reply(405, ['ok' => false]);
}
if (!in_array($step, ['start', 'resend', 'verify', 'complete'], true)) {
    reply(404, ['ok' => false]);
}
if (!preg_match('#^application/json#i', $_SERVER['CONTENT_TYPE'] ?? '')) {
    reply(415, ['ok' => false]);
}
$raw = (string) file_get_contents('php://input', false, null, 0, 16385);
if (strlen($raw) > 16384) {
    reply(413, ['ok' => false]);
}
$body = json_decode($raw, true, 8);
if (!is_array($body)) {
    reply(400, ['ok' => false, 'error' => 'body']);
}

try {
    // Generous on purpose: many Iranian mobile users share one operator IP. New numbers cost an SMS, so they get less.
    $allowed = $step === 'start' ? within_limit(db(), 'start', 40, 600) : within_limit(db(), 'step', 240, 600);
    if (!$allowed) {
        reply(429, ['ok' => false, 'error' => 'rate']);
    }
    $send = is_demo() ? static function (): void {} : [new Melipayamak(config()['melipayamak']), 'send'];
    [$status, $answer] = (new Leads(db(), landing(), $send, is_demo(), (int) config()['max_sms_per_hour']))->$step($body);
} catch (Throwable $e) {
    error_log('Lead form: ' . $e->getMessage() . ' at ' . basename($e->getFile()) . ':' . $e->getLine());
    [$status, $answer] = [500, ['ok' => false, 'error' => 'storage']];
}
reply($status, $answer);
