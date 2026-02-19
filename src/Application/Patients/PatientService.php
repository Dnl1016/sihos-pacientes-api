<?php
declare(strict_types=1);

namespace Sijos\Application\Patients;

use PDOException;
use Sijos\Application\Validation\ValidationException;
use Sijos\Application\Ports\PatientStore;

/**
 * Servicio de pacientes - Capa de aplicación.
 * Contiene la lógica de negocio para operaciones CRUD de pacientes.
 * Actúa como intermediario entre los controladores y el repositorio.
 */
final class PatientService
{
    /**
     * @param PatientStore $repo Repositorio de pacientes (acceso a datos)
     * @param PatientValidator $validator Validador de datos de pacientes
     */
    public function __construct(
        private readonly PatientStore $repo,
        private readonly PatientValidator $validator,
    ) {}

    /**
     * @return array{data:list<array<string,mixed>>, total:int, page:int, pageSize:int}
     */
    public function list(?string $q, int $page, int $pageSize): array
    {
        $page = max(1, $page);
        $pageSize = max(1, min(100, $pageSize));
        $offset = ($page - 1) * $pageSize;

        $result = $this->repo->list($q, $pageSize, $offset);
        return [
            'data' => $result['data'],
            'total' => $result['total'],
            'page' => $page,
            'pageSize' => $pageSize,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    public function get(int $id): array
    {
        $row = $this->repo->get($id);
        if ($row === null) {
            throw new \InvalidArgumentException('Paciente no encontrado');
        }
        return $row;
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function create(array $data): array
    {
        $sanitized = $this->validator->validateForCreate($data);

        try {
            $id = $this->repo->create($sanitized);
        } catch (PDOException $e) {
            throw $this->mapPdoException($e);
        }

        return $this->get($id);
    }

    /**
     * @param array<string,mixed> $data
     * @return array<string,mixed>
     */
    public function update(int $id, array $data): array
    {
        $sanitized = $this->validator->validateForUpdate($data);

        try {
            $updated = $this->repo->update($id, $sanitized);
        } catch (PDOException $e) {
            throw $this->mapPdoException($e);
        }

        if (!$updated) {
            throw new \InvalidArgumentException('Paciente no encontrado');
        }
        return $this->get($id);
    }

    public function delete(int $id): void
    {
        if (!$this->repo->delete($id)) {
            throw new \InvalidArgumentException('Paciente no encontrado');
        }
    }

    /**
     * Convierte excepciones de PDO en ValidationException con mensajes amigables.
     * SQLSTATE 23000 = violación de restricción (duplicado o FK inválida).
     */
    private function mapPdoException(PDOException $e): ValidationException
    {
        $sqlState = $e->getCode();
        if ($sqlState === '23000') {
            return new ValidationException('Restricción de datos (duplicado o FK)', [
                'db' => ['Constraint violation'],
            ]);
        }
        return new ValidationException('Error de base de datos', [
            'db' => [$e->getMessage()],
        ]);
    }
}

