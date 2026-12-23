<?php
declare(strict_types=1);

namespace Caso10\Repositorio;

use mysqli;
use RuntimeException;

/**
 * Consulta de verificación de solo lectura con extensión MySQLi.
 * Permite contrastar el estado real de MySQL tras cada prueba sin mutar datos.
 */
final class VerificacionMySQLi
{
    private mysqli $conn;

    public function __construct(array $dbConfig)
    {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = new mysqli(
            $dbConfig['host'],
            $dbConfig['usuario_ro'] ?? $dbConfig['usuario'],
            $dbConfig['clave_ro'] ?? $dbConfig['clave'],
            $dbConfig['dbname'],
            (int)($dbConfig['port'] ?? 3306)
        );
        $this->conn->set_charset($dbConfig['charset'] ?? 'utf8mb4');
        // Fuerza transacción de solo lectura en la sesión MySQLi
        $this->conn->query('SET SESSION TRANSACTION READ ONLY');
    }

    public function inspeccionarExpediente(int $permisoId, int $solicitanteId): array
    {
        $stmt = $this->conn->prepare(
            'SELECT p.id, s.nombre AS sede, c.usuario AS solicitante, p.fecha_permiso,
                    p.hora_inicio, p.hora_fin, p.minutos_solicitados, p.estado, p.version,
                    p.rama_aplicada,
                    (SELECT COUNT(*) FROM confirmaciones cf WHERE cf.permiso_id = p.id) AS total_confirmaciones,
                    (SELECT COALESCE(SUM(ab.minutos_usados), 0) FROM aplicaciones_bolsa ab WHERE ab.permiso_id = p.id) AS total_minutos_aplicados
             FROM permisos p
             INNER JOIN sedes s ON s.id = p.sede_id
             INNER JOIN cuentas c ON c.id = p.solicitante_id
             WHERE p.id = ?'
        );
        $stmt->bind_param('i', $permisoId);
        $stmt->execute();
        $expediente = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $stmtB = $this->conn->prepare(
            'SELECT codigo, minutos_iniciales, saldo_disponible, fecha_vencimiento
             FROM bolsas_horas
             WHERE cuenta_id = ?
             ORDER BY fecha_vencimiento ASC, codigo ASC'
        );
        $stmtB->bind_param('i', $solicitanteId);
        $stmtB->execute();
        $bolsas = $stmtB->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmtB->close();

        return [
            'expediente' => $expediente,
            'bolsas' => $bolsas,
        ];
    }

    public function __destruct()
    {
        if (isset($this->conn)) {
            $this->conn->close();
        }
    }
}
