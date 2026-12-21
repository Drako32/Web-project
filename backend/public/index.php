<?php

declare(strict_types=1);

// Let PHP's built-in server serve existing assets such as swagger.html directly.
if (PHP_SAPI === 'cli-server') {
    $requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestedFile = __DIR__ . $requestedPath;
    if ($requestedPath !== '/' && is_file($requestedFile)) {
        return false;
    }
}

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../routes/api.php';

Flight::start();
