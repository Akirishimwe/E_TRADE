<?php
declare(strict_types=1);

$requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($requestedPath === '/app' || $requestedPath === '/app/') {
    require __DIR__ . '/app.php';
    exit;
}
if ($requestedPath === '/swagger' || $requestedPath === '/swagger/') {
    require __DIR__ . '/swagger.php';
    exit;
}

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/src/api.php';

handle_request();
