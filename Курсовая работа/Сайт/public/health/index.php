<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/app/db.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    one('SELECT 1 FROM tours LIMIT 1');
    echo '{"status":"ok"}';
} catch (Throwable $exception) {
    error_log($exception->getMessage());
    http_response_code(503);
    echo '{"status":"unavailable"}';
}
