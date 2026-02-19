<?php
declare(strict_types=1);

namespace Sijos\Application\Ports;

interface PatientStore
{
    /**
     * @return array{data:list<array<string,mixed>>, total:int}
     */
    public function list(?string $q, int $limit, int $offset): array;

    /**
     * @return array<string,mixed>|null
     */
    public function get(int $id): ?array;

    /**
     * @param array<string,mixed> $data sanitized
     * @return int new id
     */
    public function create(array $data): int;

    /**
     * @param array<string,mixed> $data sanitized
     */
    public function update(int $id, array $data): bool;

    public function delete(int $id): bool;
}

