<?php
declare(strict_types=1);

namespace Sijos\Application\Auth;

/**
 * Servicio para generar y verificar tokens JWT (JSON Web Token).
 * Implementa el algoritmo HS256 (HMAC-SHA256) para firmar los tokens.
 */
final class JwtService
{
    /**
     * @param string $secret Clave secreta para firmar tokens (debe ser larga y aleatoria)
     * @param int $ttlSeconds Tiempo de vida del token en segundos
     */
    public function __construct(
        private readonly string $secret,
        private readonly int $ttlSeconds,
    ) {}

    /**
     * Genera un nuevo token JWT con los claims proporcionados.
     * Añade automáticamente 'iat' (issued at) y 'exp' (expiration).
     * 
     * @param array<string,mixed> $claims Datos a incluir en el payload del token
     * @return string Token JWT en formato header.payload.signature
     */
    public function issue(array $claims): string
    {
        $now = time();
        $payload = array_merge($claims, [
            'iat' => $now,
            'exp' => $now + $this->ttlSeconds,
        ]);

        $header = ['alg' => 'HS256', 'typ' => 'JWT'];
        $segments = [
            self::b64url(json_encode($header, JSON_UNESCAPED_SLASHES)),
            self::b64url(json_encode($payload, JSON_UNESCAPED_SLASHES)),
        ];
        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, $this->secret, true);
        $segments[] = self::b64url($signature);

        return implode('.', $segments);
    }

    /**
     * Verifica la validez de un token JWT.
     * Comprueba: formato, algoritmo, firma y expiración.
     * 
     * @param string $jwt Token JWT a verificar
     * @return array<string,mixed>|null Payload decodificado si es válido, null si no
     */
    public function verify(string $jwt): ?array
    {
        $parts = explode('.', $jwt);
        if (count($parts) !== 3) {
            return null;
        }

        [$h64, $p64, $s64] = $parts;
        $headerJson = self::b64urlDecode($h64);
        $payloadJson = self::b64urlDecode($p64);
        $signature = self::b64urlDecode($s64, binary: true);
        if ($headerJson === null || $payloadJson === null || $signature === null) {
            return null;
        }

        $header = json_decode($headerJson, true);
        $payload = json_decode($payloadJson, true);
        if (!is_array($header) || !is_array($payload)) {
            return null;
        }

        if (($header['alg'] ?? null) !== 'HS256') {
            return null;
        }

        $expected = hash_hmac('sha256', $h64 . '.' . $p64, $this->secret, true);
        if (!hash_equals($expected, $signature)) {
            return null;
        }

        $now = time();
        $exp = $payload['exp'] ?? null;
        if (!is_int($exp) && !is_float($exp) && !is_string($exp)) {
            return null;
        }
        $expInt = (int)$exp;
        if ($now >= $expInt) {
            return null;
        }

        return $payload;
    }

    private static function b64url(?string $data): string
    {
        if ($data === null) {
            $data = '';
        }
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function b64urlDecode(string $data, bool $binary = false): ?string
    {
        $data = strtr($data, '-_', '+/');
        $pad = strlen($data) % 4;
        if ($pad > 0) {
            $data .= str_repeat('=', 4 - $pad);
        }
        $decoded = base64_decode($data, strict: true);
        if ($decoded === false) {
            return null;
        }
        return $binary ? $decoded : $decoded;
    }
}

