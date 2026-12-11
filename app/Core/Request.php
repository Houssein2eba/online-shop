<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function body(): array
    {
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_starts_with(strtolower($contentType), 'multipart/form-data')) {
            return $_POST;
        }

        $body = json_decode(file_get_contents('php://input'), true);

        if (!is_array($body)) {
            Response::json(['error' => 'يجب أن يكون محتوى الطلب بصيغة JSON صحيحة.'], 400);
        }

        return $body;
    }
}
