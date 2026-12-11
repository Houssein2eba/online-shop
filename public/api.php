<?php
declare(strict_types=1);

use App\Core\Response;

require dirname(__DIR__) . '/app/bootstrap.php';

try {
    require dirname(__DIR__) . '/routes/api.php';
} catch (Throwable $exception) {
    error_log((string) $exception);
    Response::json(['error' => 'The server could not complete the request.'], 500);
}
