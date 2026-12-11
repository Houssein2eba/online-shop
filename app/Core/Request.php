<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function body(): array
    {
        $body = json_decode(file_get_contents('php://input'), true);

        if (!is_array($body)) {
            Response::json(['error' => 'Request body must be valid JSON.'], 400);
        }

        return $body;
    }
}
