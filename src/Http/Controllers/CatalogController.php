<?php
declare(strict_types=1);

namespace Sijos\Http\Controllers;

use Sijos\Application\Ports\CatalogStore;
use Sijos\Http\Request;

final class CatalogController
{
    public function __construct(private readonly CatalogStore $catalog) {}

    /**
     * @param array<string,string> $params
     */
    public function departamentos(Request $req, array $params): array
    {
        return ['status' => 200, 'body' => ['data' => $this->catalog->departamentos()]];
    }

    /**
     * @param array<string,string> $params
     */
    public function municipiosByDepartamento(Request $req, array $params): array
    {
        $id = isset($params['id']) ? (int)$params['id'] : 0;
        if ($id <= 0) {
            throw new \InvalidArgumentException('departamento id inválido');
        }
        return ['status' => 200, 'body' => ['data' => $this->catalog->municipiosByDepartamento($id)]];
    }

    /**
     * @param array<string,string> $params
     */
    public function tiposDocumento(Request $req, array $params): array
    {
        return ['status' => 200, 'body' => ['data' => $this->catalog->tiposDocumento()]];
    }

    /**
     * @param array<string,string> $params
     */
    public function generos(Request $req, array $params): array
    {
        return ['status' => 200, 'body' => ['data' => $this->catalog->generos()]];
    }
}

