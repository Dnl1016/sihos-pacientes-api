<?php
declare(strict_types=1);

namespace Sijos\Tests;

use PHPUnit\Framework\TestCase;
use Sijos\Application\Auth\AuthService;
use Sijos\Application\Auth\JwtService;
use Sijos\Application\Ports\UserStore;

/**
 * Tests para AuthService.
 * Verifica el flujo de autenticación y generación de tokens.
 */
final class AuthServiceTest extends TestCase
{
    private JwtService $jwt;
    private AuthService $auth;

    protected function setUp(): void
    {
        $this->jwt = new JwtService('test-secret-key', 3600);
        $userStore = new FakeUserStore();
        $this->auth = new AuthService($userStore, $this->jwt);
    }

    /**
     * Test: Login exitoso con credenciales válidas.
     */
    public function testLoginSuccessWithValidCredentials(): void
    {
        $result = $this->auth->login('admin@sihos.local', '1234567890');

        self::assertArrayHasKey('token', $result);
        self::assertArrayHasKey('user', $result);
        self::assertSame('admin@sihos.local', $result['user']['email']);
        self::assertSame('Administrador', $result['user']['nombre']);
        self::assertSame('admin', $result['user']['role']);
        
        // Verificar que el token es válido
        $claims = $this->jwt->verify($result['token']);
        self::assertNotNull($claims);
        self::assertSame(1, $claims['sub']);
    }

    /**
     * Test: Login falla con email inválido.
     */
    public function testLoginFailsWithInvalidEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Email inválido');
        
        $this->auth->login('no-es-email', '1234567890');
    }

    /**
     * Test: Login falla con email vacío.
     */
    public function testLoginFailsWithEmptyEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Email inválido');
        
        $this->auth->login('', '1234567890');
    }

    /**
     * Test: Login falla con password vacío.
     */
    public function testLoginFailsWithEmptyPassword(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Password requerido');
        
        $this->auth->login('admin@sihos.local', '');
    }

    /**
     * Test: Login falla con usuario no existente.
     */
    public function testLoginFailsWithNonExistentUser(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Credenciales inválidas');
        
        $this->auth->login('noexiste@sijos.local', '1234567890');
    }

    /**
     * Test: Login falla con contraseña incorrecta.
     */
    public function testLoginFailsWithWrongPassword(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Credenciales inválidas');
        
        $this->auth->login('admin@sihos.local', 'contraseña-incorrecta');
    }
}

/**
 * Fake UserStore para tests.
 * Simula un usuario admin con credenciales conocidas.
 */
final class FakeUserStore implements UserStore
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
