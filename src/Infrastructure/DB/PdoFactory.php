<?php
declare(strict_types=1);

namespace Sijos\Infrastructure\DB;

use PDO;
use PDOException;
use Sijos\Config\DbConfig;

/**
 * Fábrica de conexiones PDO.
 * Centraliza la configuración de la conexión a la base de datos.
 */
final class PdoFactory
{
    /**
     * Crea una conexión PDO con configuración segura.
     * 
     * Configuración de seguridad:
     * - ERRMODE_EXCEPTION: Lanza excepciones en errores de BD
     * - FETCH_ASSOC: Retorna arrays asociativos por defecto
     * - EMULATE_PREPARES=false: Usa prepared statements nativos (previene SQL injection)
     */
    public static function fromConfig(DbConfig $db): PDO
    {
        try {
            $pdo = new PDO(
                $db->dsn(),
                $db->user,
                $db->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        } catch (PDOException $e) {
            throw new \RuntimeException('DB connection failed: ' . $e->getMessage(), 0, $e);
        }

        return $pdo;
    }
}

