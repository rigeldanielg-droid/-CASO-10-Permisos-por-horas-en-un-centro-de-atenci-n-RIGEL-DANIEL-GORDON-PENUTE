<?php
declare(strict_types=1);

namespace Caso10\Infraestructura;

use PDO;

final class ConexionPDO
{
    public static function crear(array $dbConfig): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $dbConfig['host'],
            $dbConfig['port'],
            $dbConfig['dbname'],
            $dbConfig['charset'] ?? 'utf8mb4'
        );

        return new PDO($dsn, $dbConfig['usuario'], $dbConfig['clave'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
