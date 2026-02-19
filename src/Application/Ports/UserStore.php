<?php
declare(strict_types=1);

namespace Sijos\Application\Ports;

interface UserStore
{
    /**
     * @return array<string,mixed>|null
     */
    public function findByEmail(string $email): ?array;
}

