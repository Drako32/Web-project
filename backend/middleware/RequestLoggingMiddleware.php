<?php
function logApiRequest(): void
{
    $line = sprintf("[%s] %s %s %s\n", date('Y-m-d H:i:s'), $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    file_put_contents(__DIR__ . '/../logs/info.log', $line, FILE_APPEND | LOCK_EX);
}
