<?php
declare(strict_types=1);

namespace Sijos\Config;

/**
 * Configuración central de la aplicación.
 * Carga las variables de entorno desde el archivo .env
 * y las organiza en objetos de configuración tipados.
 */
final class AppConfig
{
    public function __construct(
        public readonly string $appEnv,
        public readonly DbConfig $db,
        public readonly JwtConfig $jwt,
        public readonly string $allowCorsOrigin,
    ) {}

    public static function fromEnv(): self
    {
        $appEnv = (string)(getenv('APP_ENV') ?: 'local');
        $allowCorsOrigin = (string)(getenv('ALLOW_CORS_ORIGIN') ?: '*');

        $db = new DbConfig(
            host: (string)(getenv('DB_HOST') ?: '127.0.0.1'),
            port: (int)(getenv('DB_PORT') ?: 3306),
            name: (string)(getenv('DB_NAME') ?: 'sijos_prueba'),
            user: (string)(getenv('DB_USER') ?: 'root'),
            password: (string)(getenv('DB_PASSWORD') ?: ''),
        );

        $jwtSecret = (string)(getenv('JWT_SECRET') ?: '');
        if ($jwtSecret === '') {
            throw new \InvalidArgumentException('JWT_SECRET is required');
        }

        $jwt = new JwtConfig(
            secret: $jwtSecret,
            ttlSeconds: (int)(getenv('JWT_TTL_SECONDS') ?: 3600),
        );

        return new self($appEnv, $db, $jwt, $allowCorsOrigin);
    }
}

final class DbConfig
{
    public function __construct(
        public readonly string $host,
        public readonly int $port,
        public readonly string $name,
        public readonly string $user,
        public readonly string $password,
    ) {}

    public function dsn(): string
    {
        return sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $this->host, $this->port, $this->name);
    }
}

final class JwtConfig
{
    public function __construct(
        public readonly string $secret,
        public readonly int $ttlSeconds,
    ) {}
}

