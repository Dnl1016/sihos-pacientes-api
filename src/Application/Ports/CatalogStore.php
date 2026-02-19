<?php
declare(strict_types=1);

namespace Sijos\Application\Ports;

interface CatalogStore
{
    /** @return list<array{id:int,nombre:string}> */
    public function departamentos(): array;

    /** @return list<array{id:int,departamento_id:int,nombre:string}> */
    public function municipiosByDepartamento(int $departamentoId): array;

    /** @return list<array{id:int,nombre:string}> */
    public function tiposDocumento(): array;

    /** @return list<array{id:int,nombre:string}> */
    public function generos(): array;

    public function departamentoExists(int $id): bool;
    public function municipioBelongsToDepartamento(int $municipioId, int $departamentoId): bool;
    public function tipoDocumentoExists(int $id): bool;
    public function generoExists(int $id): bool;
}

