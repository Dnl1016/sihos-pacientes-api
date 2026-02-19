<?php
declare(strict_types=1);

namespace Sijos\Tests;

use PHPUnit\Framework\TestCase;
use Sijos\Application\Auth\JwtService;

final class JwtServiceTest extends TestCase
{
    public function testIssueAndVerify(): void
    {
        $jwt = new JwtService('secret', 3600);
        $token = $jwt->issue(['sub' => 1, 'email' => 'a@b.com', 'role' => 'admin']);

        $claims = $jwt->verify($token);
        self::assertIsArray($claims);
        self::assertSame(1, $claims['sub']);
        self::assertSame('a@b.com', $claims['email']);
        self::assertSame('admin', $claims['role']);
        self::assertArrayHasKey('iat', $claims);
        self::assertArrayHasKey('exp', $claims);
    }

    public function testRejectsTamperedToken(): void
    {
        $jwt = new JwtService('secret', 3600);
        $token = $jwt->issue(['sub' => 1]);

        $parts = explode('.', $token);
        $parts[1] = rtrim(strtr(base64_encode('{"sub":2,"iat":1,"exp":9999999999}'), '+/', '-_'), '=');
        $tampered = implode('.', $parts);

        self::assertNull($jwt->verify($tampered));
    }

    public function testRejectsExpiredToken(): void
    {
        $jwt = new JwtService('secret', 1);
        $token = $jwt->issue(['sub' => 1]);
        sleep(2);
        self::assertNull($jwt->verify($token));
    }
}

