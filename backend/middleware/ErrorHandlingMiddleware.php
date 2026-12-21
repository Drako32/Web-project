<?php
function logApiError(Throwable $error): void
{
    $line = sprintf("[%s] %s: %s in %s:%d\n", date('Y-m-d H:i:s'), get_class($error),
        $error->getMessage(), $error->getFile(), $error->getLine());
    file_put_contents(__DIR__ . '/../logs/error.log', $line, FILE_APPEND | LOCK_EX);
}
