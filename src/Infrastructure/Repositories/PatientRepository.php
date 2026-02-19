<?php
declare(strict_types=1);

namespace Sijos\Infrastructure\Repositories;

use PDO;
use Sijos\Application\Ports\PatientStore;

/**
 * Repositorio de pacientes - Capa de infraestructura.
 * Implementa el acceso a datos usando PDO con prepared statements.
 * Todas las consultas usan parámetros enlazados para prevenir SQL injection.
 */
final class PatientRepository implements PatientStore
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * Lista pacientes con paginación y búsqueda opcional.
     * Búsqueda por nombre completo (CONCAT_WS) o correo electrónico.
     * 
     * @param string|null $q Término de búsqueda (nombre o correo)
     * @param int $limit Cantidad máxima de registros (max 100)
     * @param int $offset Registros a omitir para paginación
     * @return array{data:list<array<string,mixed>>, total:int}
     */
    public function list(?string $q, int $limit, int $offset): array
    {
        $q = $q !== null ? trim($q) : null;
        $limit = max(1, min(100, $limit));
        $offset = max(0, $offset);

        $where = '';
        $params = [];
        if ($q !== null && $q !== '') {
            $where = "WHERE (p.correo LIKE :q1 OR CONCAT_WS(' ', p.nombre1, p.nombre2, p.apellido1, p.apellido2) LIKE :q2)";
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }

        $countSql = "SELECT COUNT(*) FROM paciente p $where";
        $stmt = $this->pdo->prepare($countSql);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        $sql = "
            SELECT
              p.*,
              td.nombre AS tipo_documento,
              g.nombre AS genero,
              d.nombre AS departamento,
              m.nombre AS municipio
            FROM paciente p
            JOIN tipos_documento td ON td.id = p.tipo_documento_id
            JOIN genero g ON g.id = p.genero_id
            JOIN departamentos d ON d.id = p.departamento_id
            JOIN municipios m ON m.id = p.municipio_id
            $where
            ORDER BY p.id DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        /** @var list<array<string,mixed>> $rows */
        $rows = $stmt->fetchAll();

        return ['data' => $rows, 'total' => $total];
    }

    /**
     * @return array<string,mixed>|null
     */
    public function get(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT
              p.*,
              td.nombre AS tipo_documento,
              g.nombre AS genero,
              d.nombre AS departamento,
              m.nombre AS municipio
            FROM paciente p
            JOIN tipos_documento td ON td.id = p.tipo_documento_id
            JOIN genero g ON g.id = p.genero_id
            JOIN departamentos d ON d.id = p.departamento_id
            JOIN municipios m ON m.id = p.municipio_id
            WHERE p.id = :id
            LIMIT 1
        ");
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        return $row;
    }

    /**
     * @param array<string,mixed> $data sanitized
     * @return int new id
     */
    public function create(array $data): int
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO paciente (
              tipo_documento_id, numero_documento,
              nombre1, nombre2, apellido1, apellido2,
              genero_id, departamento_id, municipio_id,
              correo, foto_url
            ) VALUES (
              :tipo_documento_id, :numero_documento,
              :nombre1, :nombre2, :apellido1, :apellido2,
              :genero_id, :departamento_id, :municipio_id,
              :correo, :foto_url
            )
        ");
        $stmt->execute([
            'tipo_documento_id' => $data['tipo_documento_id'],
            'numero_documento' => $data['numero_documento'],
            'nombre1' => $data['nombre1'],
            'nombre2' => $data['nombre2'],
            'apellido1' => $data['apellido1'],
            'apellido2' => $data['apellido2'],
            'genero_id' => $data['genero_id'],
            'departamento_id' => $data['departamento_id'],
            'municipio_id' => $data['municipio_id'],
            'correo' => $data['correo'],
            'foto_url' => $data['foto_url'],
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * @param array<string,mixed> $data sanitized
     */
    public function update(int $id, array $data): bool
    {
        $stmt = $this->pdo->prepare("
            UPDATE paciente SET
              tipo_documento_id = :tipo_documento_id,
              numero_documento = :numero_documento,
              nombre1 = :nombre1,
              nombre2 = :nombre2,
              apellido1 = :apellido1,
              apellido2 = :apellido2,
              genero_id = :genero_id,
              departamento_id = :departamento_id,
              municipio_id = :municipio_id,
              correo = :correo,
              foto_url = :foto_url
            WHERE id = :id
        ");
        $stmt->execute([
            'id' => $id,
            'tipo_documento_id' => $data['tipo_documento_id'],
            'numero_documento' => $data['numero_documento'],
            'nombre1' => $data['nombre1'],
            'nombre2' => $data['nombre2'],
            'apellido1' => $data['apellido1'],
            'apellido2' => $data['apellido2'],
            'genero_id' => $data['genero_id'],
            'departamento_id' => $data['departamento_id'],
            'municipio_id' => $data['municipio_id'],
            'correo' => $data['correo'],
            'foto_url' => $data['foto_url'],
        ]);

        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM paciente WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }
}

