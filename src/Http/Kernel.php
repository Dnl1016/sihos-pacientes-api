<?php
declare(strict_types=1);

namespace Sijos\Http;

use PDO;
use Sijos\Application\Auth\AuthService;
use Sijos\Application\Auth\JwtService;
use Sijos\Application\Patients\PatientService;
use Sijos\Application\Patients\PatientValidator;
use Sijos\Config\AppConfig;
use Sijos\Http\Controllers\CatalogController;
use Sijos\Http\Controllers\PatientController;
use Sijos\Http\Controllers\UserController;
use Sijos\Http\Response\JsonResponse;
use Sijos\Infrastructure\DB\PdoFactory;
use Sijos\Infrastructure\Repositories\CatalogRepository;
use Sijos\Infrastructure\Repositories\PatientRepository;
use Sijos\Infrastructure\Repositories\UserRepository;

/**
 * Kernel HTTP - Núcleo de la aplicación.
 * Responsable de:
 * - Inicializar dependencias (inyección de dependencias manual)
 * - Registrar rutas de la API
 * - Manejar el ciclo de vida de las peticiones HTTP
 * - Gestionar autenticación JWT y CORS
 */
final class Kernel
{
    private function __construct(
        private readonly AppConfig $config,
        private readonly Router $router,
        private readonly JwtService $jwt,
    ) {}

    public static function build(string $root): self
    {
        $config = AppConfig::fromEnv();

        $pdo = PdoFactory::fromConfig($config->db);
        self::ensureUtc($pdo);

        $jwt = new JwtService($config->jwt->secret, $config->jwt->ttlSeconds);

        $userRepo = new UserRepository($pdo);
        $authService = new AuthService($userRepo, $jwt);

        $catalogRepo = new CatalogRepository($pdo);

        $patientRepo = new PatientRepository($pdo);
        $patientValidator = new PatientValidator($catalogRepo);
        $patientService = new PatientService($patientRepo, $patientValidator);

        $userController = new UserController($authService);
        $patientController = new PatientController($patientService);
        $catalogController = new CatalogController($catalogRepo);

        $router = new Router();

        // ═══════════════════════════════════════════════════════════════════
        // RUTAS PÚBLICAS (no requieren autenticación)
        // ═══════════════════════════════════════════════════════════════════
        $router->add(
            'GET',
            '/health',
            static fn(Request $req, array $params) => ['status' => 200, 'body' => ['status' => 'ok']],
            authRequired: false
        );
        $router->add('POST', '/auth/login', [$userController, 'login'], authRequired: false);

        // ═══════════════════════════════════════════════════════════════════
        // RUTAS PROTEGIDAS - PACIENTES (requieren Bearer token)
        // ═══════════════════════════════════════════════════════════════════
        $router->add('GET', '/patients', [$patientController, 'list']);
        $router->add('GET', '/patients/{id}', [$patientController, 'get']);
        $router->add('POST', '/patients', [$patientController, 'create']);
        $router->add('PUT', '/patients/{id}', [$patientController, 'update']);
        $router->add('DELETE', '/patients/{id}', [$patientController, 'delete']);

        // ═══════════════════════════════════════════════════════════════════
        // RUTAS PROTEGIDAS - CATÁLOGOS (requieren Bearer token)
        // ═══════════════════════════════════════════════════════════════════
        $router->add('GET', '/catalog/departamentos', [$catalogController, 'departamentos']);
        $router->add('GET', '/catalog/departamentos/{id}/municipios', [$catalogController, 'municipiosByDepartamento']);
        $router->add('GET', '/catalog/tipos-documento', [$catalogController, 'tiposDocumento']);
        $router->add('GET', '/catalog/generos', [$catalogController, 'generos']);

        return new self($config, $router, $jwt);
    }

    public function handle(): void
    {
        $req = Request::fromGlobals();

        // CORS
        header('Access-Control-Allow-Origin: ' . $this->config->allowCorsOrigin);
        header('Access-Control-Allow-Headers: Authorization, Content-Type');
        header('Access-Control-Allow-Methods: GET,POST,PUT,DELETE,OPTIONS');
        if ($req->method === 'OPTIONS') {
            JsonResponse::send(204, (object)[]);
            return;
        }

        $match = $this->router->match($req);
        if ($match === null) {
            JsonResponse::send(404, ['error' => ['message' => 'Not Found']]);
            return;
        }

        /** @var Route $route */
        $route = $match['route'];
        $params = $match['params'];

        if ($route->authRequired) {
            $authz = $req->header('authorization') ?? '';
            if (!str_starts_with($authz, 'Bearer ')) {
                JsonResponse::send(401, ['error' => ['message' => 'Missing Bearer token']]);
                return;
            }
            $token = trim(substr($authz, 7));
            $claims = $this->jwt->verify($token);
            if ($claims === null) {
                JsonResponse::send(401, ['error' => ['message' => 'Invalid token']]);
                return;
            }
            // If needed later: attach claims via request wrapper; keeping minimal for the test.
        }

        $handler = $route->handler;
        $result = $handler($req, $params);

        $status = (int)($result['status'] ?? 200);
        $body = $result['body'] ?? (object)[];
        $headers = $result['headers'] ?? [];

        JsonResponse::send($status, $body, is_array($headers) ? $headers : []);
    }

    private static function ensureUtc(PDO $pdo): void
    {
        $pdo->exec("SET time_zone = '+00:00'");
    }
}

