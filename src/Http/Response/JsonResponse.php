<?php
declare(strict_types=1);

namespace Sijos\Http\Response;

final class JsonResponse
{
    /**
     * @param array<string,string> $headers
     * @param mixed $body
     */
    public static function send(int $status, $body, array $headers = []): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        foreach ($headers as $k => $v) {
            header($k . ': ' . $v);
        }
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}

