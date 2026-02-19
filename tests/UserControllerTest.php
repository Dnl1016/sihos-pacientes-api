<?php
declare(strict_types=1);

namespace Sijos\Tests;

use PHPUnit\Framework\TestCase;
use Sijos\Application\Auth\AuthService;
use Sijos\Application\Auth\JwtService;
use Sijos\Application\Ports\UserStore;
use Sijos\Http\Controllers\UserController;
use Sijos\Http\Request;

/**
 * Tests para UserController.
 * Verifica el endpoint de login y manejo de errores.
 */
final class UserControllerTest extends TestCase
{
    private UserController $controller;

    protected function setUp(): void
    {
        $jwt = new JwtService('test-secret', 3600);
        $userStore = new MockUserStore();
        $authService = new AuthService($userStore, $jwt);
        $this->controller = new UserController($authService);
    }

    /**
     * Test: Login exitoso retorna status 200 y token.
     */
    public function testLoginReturnsTokenOnSuccess(): void
    {
        $request = new Request(
            method: 'POST',
            path: '/auth/login',
            headers: ['content-type' => 'application/json'],
            query: [],
            json: ['email' => 'admin@sihos.local', 'password' => '1234567890']
        );

        $result = $this->controller->login($request, []);

        self::assertSame(200, $result['status']);
        self::assertArrayHasKey('token', $result['body']);
        self::assertArrayHasKey('user', $result['body']);
        self::assertSame('admin@sihos.local', $result['body']['user']['email']);
    }

    /**
     * Test: Login con credenciales vacías lanza excepción.
     */
    public function testLoginWithEmptyCredentialsThrowsException(): void
    {
        $request = new Request(
            method: 'POST',
            path: '/auth/login',
            headers: ['content-type' => 'application/json'],
            query: [],
            json: ['email' => '', 'password' => '']
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->controller->login($request, []);
    }

    /**
     * Test: Login sin body JSON usa valores vacíos.
     */
    public function testLoginWithNullJsonThrowsException(): void
    {
        $request = new Request(
            method: 'POST',
            path: '/auth/login',
            headers: [],
            query: [],
            json: null
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->controller->login($request, []);
    }

    /**
     * Test: Login con usuario no existente lanza excepción.
     */
    public function testLoginWithNonExistentUserThrowsException(): void
    {
        $request = new Request(
            method: 'POST',
            path: '/auth/login',
            headers: ['content-type' => 'application/json'],
            query: [],
            json: ['email' => 'noexiste@test.com', 'password' => '123456']
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Credenciales inválidas');
        $this->controller->login($request, []);
    }
}

/**
 * Mock UserStore para tests del controller.
 */
final class MockUserStore implements UserStore
{
    public function findByEmail(string $email): ?array
    {
        if ($email === 'admin@sihos.local') {
            return [
                'id' => 1,
                'email' => 'admin@sihos.local',
                'nombre' => 'Administrador',
                'password' => '1234567890',
                'role' => 'admin',
            ];
        }
        return null;
    }
}
