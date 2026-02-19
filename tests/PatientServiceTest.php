<?php
declare(strict_types=1);

namespace Sijos\Tests;

use PHPUnit\Framework\TestCase;
use Sijos\Application\Patients\PatientService;
use Sijos\Application\Patients\PatientValidator;
use Sijos\Application\Ports\CatalogStore;
use Sijos\Application\Ports\PatientStore;
use Sijos\Application\Validation\ValidationException;

/**
 * Tests para PatientService.
 * Verifica la lógica de negocio del servicio de pacientes.
 */
final class PatientServiceTest extends TestCase
{
    private PatientService $service;
    private MemoryPatientStore $store;

    protected function setUp(): void
    {
        $this->store = new MemoryPatientStore();
        $catalogStore = new MemoryCatalogStore();
        $validator = new PatientValidator($catalogStore);
        $this->service = new PatientService($this->store, $validator);
    }

    /**
     * Test: Listar pacientes con paginación.
     */
    public function testListWithPagination(): void
    {
        $result = $this->service->list(null, 1, 10);

        self::assertArrayHasKey('data', $result);
        self::assertArrayHasKey('total', $result);
        self::assertArrayHasKey('page', $result);
        self::assertArrayHasKey('pageSize', $result);
        self::assertSame(1, $result['page']);
        self::assertSame(10, $result['pageSize']);
    }

    /**
     * Test: Listar con página negativa usa 1.
     */
    public function testListWithNegativePageUsesOne(): void
    {
        $result = $this->service->list(null, -5, 10);

        self::assertSame(1, $result['page']);
    }

    /**
     * Test: Listar con pageSize mayor a 100 usa 100.
     */
    public function testListWithLargePageSizeUses100(): void
    {
        $result = $this->service->list(null, 1, 500);

        self::assertSame(100, $result['pageSize']);
    }

    /**
     * Test: Obtener paciente existente.
     */
    public function testGetExistingPatient(): void
    {
        $patient = $this->service->get(1);

        self::assertSame(1, $patient['id']);
        self::assertSame('Juan', $patient['nombre1']);
    }

    /**
     * Test: Obtener paciente no existente lanza excepción.
     */
    public function testGetNonExistentPatientThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Paciente no encontrado');

        $this->service->get(999);
    }

    /**
     * Test: Crear paciente válido.
     */
    public function testCreateValidPatient(): void
    {
        $data = [
            'tipo_documento_id' => 1,
            'numero_documento' => '888888888',
            'nombre1' => 'María',
            'apellido1' => 'García',
            'genero_id' => 2,
            'departamento_id' => 1,
            'municipio_id' => 1,
            'correo' => 'maria@test.com',
        ];

        $created = $this->service->create($data);

        self::assertArrayHasKey('id', $created);
        self::assertSame('María', $created['nombre1']);
        self::assertSame('maria@test.com', $created['correo']);
    }

    /**
     * Test: Crear paciente con email inválido lanza ValidationException.
     */
    public function testCreateWithInvalidEmailThrowsValidationException(): void
    {
        $data = [
            'tipo_documento_id' => 1,
            'numero_documento' => '888888888',
            'nombre1' => 'María',
            'apellido1' => 'García',
            'genero_id' => 2,
            'departamento_id' => 1,
            'municipio_id' => 1,
            'correo' => 'no-es-email',
        ];

        $this->expectException(ValidationException::class);
        $this->service->create($data);
    }

    /**
     * Test: Crear paciente sin campos requeridos lanza ValidationException.
     */
    public function testCreateWithMissingFieldsThrowsValidationException(): void
    {
        $data = [
            'nombre1' => 'Solo Nombre',
        ];

        $this->expectException(ValidationException::class);
        $this->service->create($data);
    }

    /**
     * Test: Actualizar paciente existente.
     */
    public function testUpdateExistingPatient(): void
    {
        $data = [
            'tipo_documento_id' => 1,
            'numero_documento' => '100000001',
            'nombre1' => 'Juan Actualizado',
            'apellido1' => 'Pérez',
            'genero_id' => 1,
            'departamento_id' => 1,
            'municipio_id' => 1,
            'correo' => 'juan.actualizado@test.com',
        ];

        $updated = $this->service->update(1, $data);

        self::assertSame('Juan Actualizado', $updated['nombre1']);
    }

    /**
     * Test: Actualizar paciente no existente lanza excepción.
     */
    public function testUpdateNonExistentPatientThrowsException(): void
    {
        $data = [
            'tipo_documento_id' => 1,
            'numero_documento' => '100000001',
            'nombre1' => 'Test',
            'apellido1' => 'Test',
            'genero_id' => 1,
            'departamento_id' => 1,
            'municipio_id' => 1,
            'correo' => 'test@test.com',
        ];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Paciente no encontrado');
        $this->service->update(999, $data);
    }

    /**
     * Test: Eliminar paciente existente.
     */
    public function testDeleteExistingPatient(): void
    {
        $this->service->delete(1);

        $this->expectException(\InvalidArgumentException::class);
        $this->service->get(1);
    }

    /**
     * Test: Eliminar paciente no existente lanza excepción.
     */
    public function testDeleteNonExistentPatientThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Paciente no encontrado');

        $this->service->delete(999);
    }
}

/**
 * PatientStore en memoria para tests del servicio.
 */
final class MemoryPatientStore implements PatientStore
{
    /** @var array<int, array<string, mixed>> */
    private array $patients = [];
    private int $nextId = 1;

    public function __construct()
    {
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
                return stripos($p['nombre1'] ?? '', $q) !== false 
                    || stripos($p['correo'] ?? '', $q) !== false;
            });
        }
        return ['data' => array_slice(array_values($filtered), $offset, $limit), 'total' => count($filtered)];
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
 * CatalogStore en memoria para tests.
 */
final class MemoryCatalogStore implements CatalogStore
{
    public function departamentos(): array { return []; }
    public function municipiosByDepartamento(int $departamentoId): array { return []; }
    public function tiposDocumento(): array { return []; }
    public function generos(): array { return []; }
    public function departamentoExists(int $id): bool { return $id > 0; }
    public function municipioBelongsToDepartamento(int $m, int $d): bool { return $m > 0 && $d > 0; }
    public function tipoDocumentoExists(int $id): bool { return $id > 0; }
    public function generoExists(int $id): bool { return $id > 0; }
}
