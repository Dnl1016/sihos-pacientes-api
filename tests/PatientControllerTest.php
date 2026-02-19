<?php
declare(strict_types=1);

namespace Sijos\Tests;

use PHPUnit\Framework\TestCase;
use Sijos\Application\Patients\PatientService;
use Sijos\Application\Patients\PatientValidator;
use Sijos\Application\Ports\CatalogStore;
use Sijos\Application\Ports\PatientStore;
use Sijos\Http\Controllers\PatientController;
use Sijos\Http\Request;

/**
 * Tests para PatientController.
 * Verifica los endpoints CRUD de pacientes.
 */
final class PatientControllerTest extends TestCase
{
    private PatientController $controller;
    private InMemoryPatientStore $patientStore;

    protected function setUp(): void
    {
        $this->patientStore = new InMemoryPatientStore();
        $catalogStore = new TestCatalogStore();
        $validator = new PatientValidator($catalogStore);
        $service = new PatientService($this->patientStore, $validator);
        $this->controller = new PatientController($service);
    }

    /**
     * Test: Listar pacientes retorna status 200.
     */
    public function testListReturnsPatients(): void
    {
        $request = new Request('GET', '/patients', [], ['page' => '1', 'pageSize' => '10'], null);
        
        $result = $this->controller->list($request, []);

        self::assertSame(200, $result['status']);
        self::assertArrayHasKey('data', $result['body']);
        self::assertArrayHasKey('total', $result['body']);
        self::assertArrayHasKey('page', $result['body']);
        self::assertArrayHasKey('pageSize', $result['body']);
    }

    /**
     * Test: Listar con búsqueda filtra resultados.
     */
    public function testListWithSearchQuery(): void
    {
        $request = new Request('GET', '/patients', [], ['q' => 'juan', 'page' => '1', 'pageSize' => '10'], null);
        
        $result = $this->controller->list($request, []);

        self::assertSame(200, $result['status']);
        self::assertIsArray($result['body']['data']);
    }

    /**
     * Test: Obtener paciente existente retorna datos.
     */
    public function testGetExistingPatient(): void
    {
        $request = new Request('GET', '/patients/1', [], [], null);
        
        $result = $this->controller->get($request, ['id' => '1']);

        self::assertSame(200, $result['status']);
        self::assertArrayHasKey('data', $result['body']);
        self::assertSame(1, $result['body']['data']['id']);
    }

    /**
     * Test: Obtener paciente con ID inválido lanza excepción.
     */
    public function testGetWithInvalidIdThrowsException(): void
    {
        $request = new Request('GET', '/patients/0', [], [], null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('id inválido');
        $this->controller->get($request, ['id' => '0']);
    }

    /**
     * Test: Obtener paciente no existente lanza excepción.
     */
    public function testGetNonExistentPatientThrowsException(): void
    {
        $request = new Request('GET', '/patients/999', [], [], null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Paciente no encontrado');
        $this->controller->get($request, ['id' => '999']);
    }

    /**
     * Test: Crear paciente retorna status 201.
     */
    public function testCreatePatientReturns201(): void
    {
        $request = new Request(
            'POST',
            '/patients',
            ['content-type' => 'application/json'],
            [],
            [
                'tipo_documento_id' => 1,
                'numero_documento' => '999999999',
                'nombre1' => 'Nuevo',
                'apellido1' => 'Paciente',
                'genero_id' => 1,
                'departamento_id' => 1,
                'municipio_id' => 1,
                'correo' => 'nuevo@test.com',
            ]
        );

        $result = $this->controller->create($request, []);

        self::assertSame(201, $result['status']);
        self::assertArrayHasKey('data', $result['body']);
        self::assertSame('Nuevo', $result['body']['data']['nombre1']);
    }

    /**
     * Test: Crear paciente sin JSON lanza excepción.
     */
    public function testCreateWithoutJsonThrowsException(): void
    {
        $request = new Request('POST', '/patients', [], [], null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Content-Type application/json requerido');
        $this->controller->create($request, []);
    }

    /**
     * Test: Eliminar paciente existente retorna 204.
     */
    public function testDeletePatientReturns204(): void
    {
        $request = new Request('DELETE', '/patients/1', [], [], null);

        $result = $this->controller->delete($request, ['id' => '1']);

        self::assertSame(204, $result['status']);
    }

    /**
     * Test: Eliminar paciente con ID inválido lanza excepción.
     */
    public function testDeleteWithInvalidIdThrowsException(): void
    {
        $request = new Request('DELETE', '/patients/-1', [], [], null);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('id inválido');
        $this->controller->delete($request, ['id' => '-1']);
    }
}

/**
 * PatientStore en memoria para tests.
 */
final class InMemoryPatientStore implements PatientStore
{
    /** @var array<int, array<string, mixed>> */
    private array $patients = [];
    private int $nextId = 1;

    public function __construct()
    {
        // Paciente de prueba inicial
        $this->patients[1] = [
            'id' => 1,
            'tipo_documento_id' => 1,
            'tipo_documento' => 'CC',
            'numero_documento' => '100000001',
            'nombre1' => 'Juan',
            'nombre2' => null,
            'apellido1' => 'Pérez',
            'apellido2' => null,
            'genero_id' => 1,
            'genero' => 'Masculino',
            'departamento_id' => 1,
            'departamento' => 'Antioquia',
            'municipio_id' => 1,
            'municipio' => 'Medellín',
            'correo' => 'juan.perez@example.com',
            'foto_url' => null,
        ];
        $this->nextId = 2;
    }

    public function list(?string $q, int $limit, int $offset): array
    {
        $filtered = $this->patients;
        
        if ($q !== null && $q !== '') {
            $filtered = array_filter($filtered, function ($p) use ($q) {
                $name = implode(' ', array_filter([$p['nombre1'], $p['nombre2'], $p['apellido1'], $p['apellido2']]));
                return stripos($name, $q) !== false || stripos($p['correo'], $q) !== false;
            });
        }

        $total = count($filtered);
        $data = array_slice(array_values($filtered), $offset, $limit);

        return ['data' => $data, 'total' => $total];
    }

    public function get(int $id): ?array
    {
        return $this->patients[$id] ?? null;
    }

    public function create(array $data): int
    {
        $id = $this->nextId++;
        $this->patients[$id] = array_merge($data, [
            'id' => $id,
            'tipo_documento' => 'CC',
            'genero' => 'Masculino',
            'departamento' => 'Antioquia',
            'municipio' => 'Medellín',
        ]);
        return $id;
    }

    public function update(int $id, array $data): bool
    {
        if (!isset($this->patients[$id])) {
            return false;
        }
        $this->patients[$id] = array_merge($this->patients[$id], $data);
        return true;
    }

    public function delete(int $id): bool
    {
        if (!isset($this->patients[$id])) {
            return false;
        }
        unset($this->patients[$id]);
        return true;
    }
}

/**
 * CatalogStore de prueba.
 */
final class TestCatalogStore implements CatalogStore
{
    public function departamentos(): array { return []; }
    public function municipiosByDepartamento(int $departamentoId): array { return []; }
    public function tiposDocumento(): array { return []; }
    public function generos(): array { return []; }
    public function departamentoExists(int $id): bool { return $id > 0; }
    public function municipioBelongsToDepartamento(int $municipioId, int $departamentoId): bool { return $municipioId > 0 && $departamentoId > 0; }
    public function tipoDocumentoExists(int $id): bool { return $id > 0; }
    public function generoExists(int $id): bool { return $id > 0; }
}
