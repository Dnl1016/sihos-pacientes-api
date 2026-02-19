<?php
declare(strict_types=1);

namespace Sijos\Application\Auth;

use Sijos\Application\Ports\UserStore;

/**
 * Servicio de autenticación.
 * Gestiona el proceso de login y generación de tokens JWT.
 */
final class AuthService
{
    /**
     * @param UserStore $users Repositorio de usuarios (inyección de dependencias)
     * @param JwtService $jwt Servicio de tokens JWT
     */
    public function __construct(
        private readonly UserStore $users,
        private readonly JwtService $jwt,
    ) {}

    /**
     * @return array{token:string, user: array{id:int,email:string,nombre:string,role:string}}
     */
    public function login(string $email, string $password): array
    {
        $email = trim($email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Email inválido');
        }
        if ($password === '') {
            throw new \InvalidArgumentException('Password requerido');
        }

        $user = $this->users->findByEmail($email);
        if ($user === null) {
            throw new \InvalidArgumentException('Credenciales inválidas');
        }

        if (!$this->verifyPassword($password, (string)$user['password'])) {
            throw new \InvalidArgumentException('Credenciales inválidas');
        }

        $token = $this->jwt->issue([
            'sub' => (int)$user['id'],
            'email' => (string)$user['email'],
            'role' => (string)$user['role'],
        ]);

        return [
            'token' => $token,
            'user' => [
                'id' => (int)$user['id'],
                'email' => (string)$user['email'],
                'nombre' => (string)$user['nombre'],
                'role' => (string)$user['role'],
            ],
        ];
    }

    /**
     * Verifica la contraseña del usuario.
     * Soporta contraseñas hasheadas (bcrypt/argon2) y texto plano (solo para desarrollo).
     * Usa hash_equals() para prevenir ataques de timing.
     * 
     * @param string $plain Contraseña ingresada por el usuario
     * @param string $stored Contraseña almacenada en la base de datos
     * @return bool True si la contraseña es correcta
     */
    private function verifyPassword(string $plain, string $stored): bool
    {
        $stored = trim($stored);
        if ($stored === '') {
            return false;
        }

        // Soporta contraseñas hasheadas (bcrypt/argon2) o texto plano (solo seed de prueba)
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$argon2')) {
            return password_verify($plain, $stored);
        }
        return hash_equals($stored, $plain);
    }
}

