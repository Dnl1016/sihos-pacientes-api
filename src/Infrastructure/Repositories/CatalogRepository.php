<?php
declare(strict_types=1);

namespace Sijos\Infrastructure\Repositories;

use PDO;
use Sijos\Application\Ports\CatalogStore;

final class CatalogRepository implements CatalogStore
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @return list<array{id:int,nombre:string}>
     */
    public function departamentos(): array
    {
        $stmt = $this->pdo->query('SELECT id, nombre FROM departamentos ORDER BY nombre ASC');
        /** @var list<array{id:int,nombre:string}> $rows */
        $rows = $stmt->fetchAll();
        return $rows;
    }

    /**
     * @return list<array{id:int,departamento_id:int,nombre:string}>
     */
    public function municipiosByDepartamento(int $departamentoId): array
    {
        $stmt = $this->pdo->prepare('SELECT id, departamento_id, nombre FROM municipios WHERE departamento_id = :id ORDER BY nombre ASC');
        $stmt->execute(['id' => $departamentoId]);
        /** @var list<array{id:int,departamento_id:int,nombre:string}> $rows */
        $rows = $stmt->fetchAll();
        return $rows;
    }

    public function departamentoExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM departamentos WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetchColumn();
    }

    public function municipioBelongsToDepartamento(int $municipioId, int $departamentoId): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM municipios WHERE id = :m AND departamento_id = :d');
        $stmt->execute(['m' => $municipioId, 'd' => $departamentoId]);
        return (bool)$stmt->fetchColumn();
    }

    public function tipoDocumentoExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM tipos_documento WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetchColumn();
    }

    public function generoExists(int $id): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM genero WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * @return list<array{id:int,nombre:string}>
     */
    public function tiposDocumento(): array
    {
        $stmt = $this->pdo->query('SELECT id, nombre FROM tipos_documento ORDER BY nombre ASC');
        /** @var list<array{id:int,nombre:string}> $rows */
        $rows = $stmt->fetchAll();
        return $rows;
    }

    /**
     * @return list<array{id:int,nombre:string}>
     */
    public function generos(): array
    {
        $stmt = $this->pdo->query('SELECT id, nombre FROM genero ORDER BY nombre ASC');
        /** @var list<array{id:int,nombre:string}> $rows */
        $rows = $stmt->fetchAll();
        return $rows;
    }
}

