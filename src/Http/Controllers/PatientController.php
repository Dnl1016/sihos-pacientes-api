<?php
declare(strict_types=1);

namespace Sijos\Http\Controllers;

use Sijos\Application\Patients\PatientService;
use Sijos\Http\Request;

final class PatientController
{
    public function __construct(private readonly PatientService $patients) {}

    /**
     * @param array<string,string> $params
     */
    public function list(Request $req, array $params): array
    {
        $page = isset($req->query['page']) ? (int)$req->query['page'] : 1;
        $pageSize = isset($req->query['pageSize']) ? (int)$req->query['pageSize'] : 10;
        $q = isset($req->query['q']) && is_string($req->query['q']) ? $req->query['q'] : null;

        $result = $this->patients->list($q, $page, $pageSize);
        return ['status' => 200, 'body' => $result];
    }

    /**
     * @param array<string,string> $params
     */
    public function get(Request $req, array $params): array
    {
        $id = isset($params['id']) ? (int)$params['id'] : 0;
        if ($id <= 0) {
            throw new \InvalidArgumentException('id inválido');
        }
        return ['status' => 200, 'body' => ['data' => $this->patients->get($id)]];
    }

    /**
     * @param array<string,string> $params
     */
    public function create(Request $req, array $params): array
    {
        if ($req->json === null) {
            throw new \InvalidArgumentException('Content-Type application/json requerido');
        }
        $created = $this->patients->create($req->json);
        return ['status' => 201, 'body' => ['data' => $created]];
    }

    /**
     * @param array<string,string> $params
     */
    public function update(Request $req, array $params): array
    {
        $id = isset($params['id']) ? (int)$params['id'] : 0;
        if ($id <= 0) {
            throw new \InvalidArgumentException('id inválido');
        }
        if ($req->json === null) {
            throw new \InvalidArgumentException('Content-Type application/json requerido');
        }
        $updated = $this->patients->update($id, $req->json);
        return ['status' => 200, 'body' => ['data' => $updated]];
    }

    /**
     * @param array<string,string> $params
     */
    public function delete(Request $req, array $params): array
    {
        $id = isset($params['id']) ? (int)$params['id'] : 0;
        if ($id <= 0) {
            throw new \InvalidArgumentException('id inválido');
        }
        $this->patients->delete($id);
        return ['status' => 204, 'body' => (object)[]];
    }
}

