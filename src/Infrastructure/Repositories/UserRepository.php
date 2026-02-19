<?php
declare(strict_types=1);

namespace Sijos\Infrastructure\Repositories;

use PDO;
use Sijos\Application\Ports\UserStore;

final class UserRepository implements UserStore
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * @return array<string,mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, email, nombre, password, role FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        if (!is_array($row)) {
            return null;
        }
        return $row;
    }
}

