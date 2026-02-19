<?php
declare(strict_types=1);

/**
 * Front Controller - Punto de entrada único de la API.
 * 
 * Todas las peticiones HTTP pasan por este archivo.
 * Responsabilidades:
 * - Cargar el autoloader (Composer o fallback PSR-4)
 * - Cargar variables de entorno desde .env
 * - Configurar el manejador global de excepciones
 * - Iniciar el Kernel HTTP y procesar la petición
 * 
 * Ejecutar localmente con:
 * php -S 127.0.0.1:8080 -t public
 */

use Sijos\Config\Env;
use Sijos\Application\Validation\ValidationException;
use Sijos\Http\Kernel;
use Sijos\Http\Response\JsonResponse;

error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);

// ═══════════════════════════════════════════════════════════════════════════
// AUTOLOADER: Composer (si existe) o fallback PSR-4 manual
// Permite que el proyecto funcione con o sin composer install
// ═══════════════════════════════════════════════════════════════════════════
$composerAutoload = $root . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require $composerAutoload;
} else {
    spl_autoload_register(function (string $class) use ($root): void {
        $prefix = 'Sijos\\';
        if (!str_starts_with($class, $prefix)) {
            return;
        }
        $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
        $path = $root . '/src/' . $relative . '.php';
        if (is_file($path)) {
            require $path;
        }
    });
}

// Cargar variables de entorno desde archivo .env
Env::load($root . '/.env');

// ═══════════════════════════════════════════════════════════════════════════
// MANEJADOR GLOBAL DE EXCEPCIONES
// Convierte excepciones en respuestas JSON con códigos HTTP apropiados
// ═══════════════════════════════════════════════════════════════════════════
set_exception_handler(static function (Throwable $e): void {
    $status = 500;
    $body = ['error' => ['message' => 'Internal Server Error']];

    if ($e instanceof ValidationException) {
        $status = 422;
        $body['error']['message'] = $e->getMessage();
        $body['error']['details'] = $e->errors();
    } elseif ($e instanceof InvalidArgumentException) {
        $status = 400;
        $body['error']['message'] = $e->getMessage();
    } elseif ($e instanceof RuntimeException) {
        $status = 500;
        $body['error']['message'] = $e->getMessage();
    }

    if (getenv('APP_ENV') === 'local') {
        $body['error']['debug'] = [
            'type' => get_class($e),
            'message' => $e->getMessage(),
            'trace' => explode("\n", $e->getTraceAsString()),
        ];
    }

    JsonResponse::send($status, $body);
});

$kernel = Kernel::build($root);
$kernel->handle();

