<?php
declare(strict_types=1);

namespace Sijos\Http\Controllers;

use Sijos\Application\Auth\AuthService;
use Sijos\Http\Request;

final class UserController
{
    public function __construct(private readonly AuthService $auth) {}

    /**
     * POST /auth/login
     * Body: { "email": "...", "password": "..." }
     *
     * @param array<string,string> $params
     * @return array{status:int, body:mixed}
     */
    public function login(Request $req, array $params): array
    {
        $body = $req->json ?? [];
        $email = is_string($body['email'] ?? null) ? $body['email'] : '';
        $password = is_string($body['password'] ?? null) ? $body['password'] : '';

        $result = $this->auth->login($email, $password);

        return [
            'status' => 200,
            'body' => $result,
        ];
    }
}

