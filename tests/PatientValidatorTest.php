<?php
declare(strict_types=1);

namespace Sijos\Tests;

use PHPUnit\Framework\TestCase;
use Sijos\Application\Patients\PatientValidator;
use Sijos\Application\Ports\CatalogStore;
use Sijos\Application\Validation\ValidationException;

final class PatientValidatorTest extends TestCase
{
    public function testValidateForCreateOk(): void
    {
        $validator = new PatientValidator(new FakeCatalogStore());

        $sanitized = $validator->validateForCreate([
            'tipo_documento_id' => 1,
            'numero_documento' => '100000001',
            'nombre1' => 'Juan',
            'nombre2' => '',
            'apellido1' => 'Perez',
            'apellido2' => null,
            'genero_id' => 1,
            'departamento_id' => 1,
            'municipio_id' => 1,
            'correo' => 'juan.perez@example.com',
        ]);

        self::assertSame(1, $sanitized['tipo_documento_id']);
        self::assertNull($sanitized['nombre2']);
        self::assertNull($sanitized['apellido2']);
    }

    public function testValidateRejectsInvalidEmail(): void
    {
        $validator = new PatientValidator(new FakeCatalogStore());

        try {
            $validator->validateForCreate([
                'tipo_documento_id' => 1,
                'numero_documento' => '100000001',
                'nombre1' => 'Juan',
                'apellido1' => 'Perez',
                'genero_id' => 1,
                'departamento_id' => 1,
                'municipio_id' => 1,
                'correo' => 'no-es-email',
            ]);
            self::fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $errors = $e->errors();
            self::assertArrayHasKey('correo', $errors);
        }
    }
}

final class FakeCatalogStore implements CatalogStore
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

