<?php
declare(strict_types=1);

namespace Caso10\Repositorio;

use Caso10\Dominio\Aplicacion;
use Caso10\Dominio\BolsaHoras;
use Caso10\Dominio\Confirmacion;
use Caso10\Dominio\Cuenta;
use Caso10\Dominio\EstadoPermiso;
use Caso10\Dominio\Permiso;
use PDO;
use RuntimeException;

final class RepositorioPDO implements RepositorioInterface
{
    public function __construct(private readonly PDO $pdo) {}

    public function iniciarTransaccion(): void
    {
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
        }
    }

    public function confirmarTransaccion(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    public function revertirTransaccion(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    public function buscarCuentaPorUsuario(string $usuario): ?array
    {
        $sql = 'SELECT c.*, s.nombre AS sede_nombre
                FROM cuentas c
                INNER JOIN sedes s ON s.id = c.sede_id
                WHERE c.usuario = :usuario AND c.activo = 1';
        $st = $this->pdo->prepare($sql);
        $st->execute([':usuario' => $usuario]);
        $row = $st->fetch();
        return $row ?: null;
    }

    public function obtenerPermiso(int $permisoId): ?Permiso
    {
        return $this->leerPermiso($permisoId, false);
    }

    public function bloquearPermiso(int $permisoId): ?Permiso
    {
        return $this->leerPermiso($permisoId, true);
    }

    private function leerPermiso(int $permisoId, bool $forUpdate): ?Permiso
    {
        $sql = 'SELECT p.*, c.nombre_completo AS solicitante_nombre, s.nombre AS sede_nombre
                FROM permisos p
                INNER JOIN cuentas c ON c.id = p.solicitante_id
                INNER JOIN sedes s ON s.id = p.sede_id
                WHERE p.id = :id' . ($forUpdate ? ' FOR UPDATE' : '');
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => $permisoId]);
        $r = $st->fetch();
        if (!$r) {
            return null;
        }
        return new Permiso(
            (int)$r['id'],
            (int)$r['sede_id'],
            (int)$r['solicitante_id'],
            (string)$r['fecha_permiso'],
            (string)$r['hora_inicio'],
            (string)$r['hora_fin'],
            (int)$r['minutos_solicitados'],
            EstadoPermiso::from((string)$r['estado']),
            (int)$r['version'],
            (string)$r['motivo_solicitud'],
            $r['motivo_devolucion'] !== null ? (string)$r['motivo_devolucion'] : null,
            $r['rama_aplicada'] !== null ? (string)$r['rama_aplicada'] : null,
            $r['aprobado_por'] !== null ? (int)$r['aprobado_por'] : null,
            $r['aprobado_en'] !== null ? (string)$r['aprobado_en'] : null,
            (string)$r['solicitante_nombre'],
            (string)$r['sede_nombre']
        );
    }

    public function listarPermisosPorSede(int $sedeId): array
    {
        $sql = 'SELECT p.id, p.fecha_permiso, p.hora_inicio, p.hora_fin, p.minutos_solicitados,
                       p.estado, p.version, c.nombre_completo AS solicitante
                FROM permisos p
                INNER JOIN cuentas c ON c.id = p.solicitante_id
                WHERE p.sede_id = :sede_id
                ORDER BY p.fecha_permiso DESC, p.hora_inicio ASC';
        $st = $this->pdo->prepare($sql);
        $st->execute([':sede_id' => $sedeId]);
        return $st->fetchAll();
    }

    public function obtenerHistorial(int $permisoId): array
    {
        $sql = 'SELECT m.fecha_evento, m.accion, m.detalle, c.usuario, c.nombre_completo
                FROM movimientos_control m
                INNER JOIN cuentas c ON c.id = m.cuenta_id
                WHERE m.permiso_id = :id
                ORDER BY m.fecha_evento ASC, m.id ASC';
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => $permisoId]);
        return $st->fetchAll();
    }

    public function obtenerAplicaciones(int $permisoId): array
    {
        $sql = 'SELECT a.minutos_usados, b.codigo, b.fecha_vencimiento, b.saldo_disponible
                FROM aplicaciones_bolsa a
                INNER JOIN bolsas_horas b ON b.id = a.bolsa_id
                WHERE a.permiso_id = :id
                ORDER BY b.fecha_vencimiento ASC, b.codigo ASC';
        $st = $this->pdo->prepare($sql);
        $st->execute([':id' => $permisoId]);
        return $st->fetchAll();
    }

    public function buscarClave(string $clave, bool $forUpdate = false): ?Confirmacion
    {
        $sql = 'SELECT * FROM confirmaciones WHERE clave = :clave' . ($forUpdate ? ' FOR UPDATE' : '');
        $st = $this->pdo->prepare($sql);
        $st->execute([':clave' => $clave]);
        $r = $st->fetch();
        if (!$r) {
            return null;
        }
        return new Confirmacion(
            (string)$r['clave'],
            (string)$r['huella'],
            (int)$r['cuenta_id'],
            (int)$r['permiso_id'],
            (int)$r['version_aplicada'],
            (int)$r['codigo_http'],
            json_decode((string)$r['resultado_json'], true) ?: []
        );
    }

    public function existeCruceAprobado(int $sedeId, string $fecha, string $horaInicio, string $horaFin, int $excluirPermisoId): bool
    {
        // Intervalos [inicio, fin): se cruzan si inicio < otro_fin AND otro_inicio < fin
        // Bloquea filas aprobadas de la sede/fecha para evitar cruces por concurrencia
        $sql = 'SELECT id
                FROM permisos
                WHERE sede_id = :sede_id
                  AND fecha_permiso = :fecha
                  AND estado = "APROBADO"
                  AND id <> :excluir_id
                  AND hora_inicio < :hora_fin
                  AND :hora_inicio < hora_fin
                FOR UPDATE';
        $st = $this->pdo->prepare($sql);
        $st->execute([
            ':sede_id' => $sedeId,
            ':fecha' => $fecha,
            ':excluir_id' => $excluirPermisoId,
            ':hora_inicio' => $horaInicio,
            ':hora_fin' => $horaFin,
        ]);
        return (bool)$st->fetch();
    }

    public function obtenerBolsasVigentesBloqueadas(int $cuentaId, string $fechaPermiso): array
    {
        // Vigentes el día del permiso, incluida la fecha de vencimiento
        // Orden estricto: fecha_vencimiento ASC, codigo ASC
        $sql = 'SELECT id, cuenta_id, codigo, minutos_iniciales, saldo_disponible, fecha_vencimiento
                FROM bolsas_horas
                WHERE cuenta_id = :cuenta_id
                  AND fecha_vencimiento >= :fecha_permiso
                  AND saldo_disponible > 0
                ORDER BY fecha_vencimiento ASC, codigo ASC
                FOR UPDATE';
        $st = $this->pdo->prepare($sql);
        $st->execute([
            ':cuenta_id' => $cuentaId,
            ':fecha_permiso' => $fechaPermiso,
        ]);
        $bolsas = [];
        foreach ($st->fetchAll() as $r) {
            $bolsas[] = new BolsaHoras(
                (int)$r['id'],
                (int)$r['cuenta_id'],
                (string)$r['codigo'],
                (int)$r['minutos_iniciales'],
                (int)$r['saldo_disponible'],
                (string)$r['fecha_vencimiento']
            );
        }
        return $bolsas;
    }

    public function crearOActualizarSolicitud(
        Cuenta $cuenta,
        ?int $permisoId,
        string $fecha,
        string $horaInicio,
        string $horaFin,
        int $minutos,
        string $motivo,
        string $ahoraSql
    ): int {
        if ($permisoId === null) {
            $st = $this->pdo->prepare(
                'INSERT INTO permisos (sede_id, solicitante_id, fecha_permiso, hora_inicio, hora_fin, minutos_solicitados, estado, version, motivo_solicitud)
                 VALUES (:sede_id, :solicitante_id, :fecha, :ini, :fin, :min, "EN_REVISION", 1, :motivo)'
            );
            $st->execute([
                ':sede_id' => $cuenta->sedeId,
                ':solicitante_id' => $cuenta->id,
                ':fecha' => $fecha,
                ':ini' => $horaInicio,
                ':fin' => $horaFin,
                ':min' => $minutos,
                ':motivo' => $motivo,
            ]);
            $id = (int)$this->pdo->lastInsertId();
            $version = 1;
            $accion = 'ENVIAR_REVISION';
        } else {
            $permiso = $this->bloquearPermiso($permisoId);
            if ($permiso === null || $permiso->solicitanteId !== $cuenta->id || $permiso->estado !== EstadoPermiso::DEVUELTO) {
                throw new RuntimeException('Solo el autor puede reenviar una solicitud en estado DEVUELTO.');
            }
            $version = $permiso->version + 1;
            $st = $this->pdo->prepare(
                'UPDATE permisos
                 SET fecha_permiso = :fecha, hora_inicio = :ini, hora_fin = :fin,
                     minutos_solicitados = :min, motivo_solicitud = :motivo,
                     estado = "EN_REVISION", version = :version
                 WHERE id = :id'
            );
            $st->execute([
                ':fecha' => $fecha,
                ':ini' => $horaInicio,
                ':fin' => $horaFin,
                ':min' => $minutos,
                ':motivo' => $motivo,
                ':version' => $version,
                ':id' => $permisoId,
            ]);
            $id = $permisoId;
            $accion = 'REENVIAR_REVISION';
        }

        $stVer = $this->pdo->prepare(
            'INSERT INTO permiso_versiones (permiso_id, version, fecha_permiso, hora_inicio, hora_fin, minutos_solicitados, estado, motivo, cuenta_id, registrado_en)
             VALUES (:pid, :ver, :fecha, :ini, :fin, :min, "EN_REVISION", :motivo, :cid, :ahora)'
        );
        $stVer->execute([
            ':pid' => $id,
            ':ver' => $version,
            ':fecha' => $fecha,
            ':ini' => $horaInicio,
            ':fin' => $horaFin,
            ':min' => $minutos,
            ':motivo' => $motivo,
            ':cid' => $cuenta->id,
            ':ahora' => $ahoraSql,
        ]);

        $this->registrarMovimiento($cuenta->sedeId, $id, $cuenta->id, $accion, "Versión {$version}: {$fecha} {$horaInicio}-{$horaFin} ({$minutos} min)", $ahoraSql);
        return $id;
    }

    /**
     * @param Aplicacion[] $aplicaciones
     */
    public function guardarAprobacion(
        int $permisoId,
        int $versionEsperada,
        string $rama,
        int $aprobadorId,
        string $ahoraSql,
        array $aplicaciones,
        string $clave,
        string $huella,
        array $resultado,
        int $sedeId,
        bool $simularFallaP06 = false
    ): void {
        $stDesc = $this->pdo->prepare(
            'UPDATE bolsas_horas SET saldo_disponible = saldo_disponible - :usados WHERE id = :bolsa_id AND saldo_disponible >= :usados_chk'
        );
        $stApl = $this->pdo->prepare(
            'INSERT INTO aplicaciones_bolsa (permiso_id, bolsa_id, minutos_usados, creado_en)
             VALUES (:pid, :bid, :min, :ahora)'
        );

        $primeraEscritura = true;
        foreach ($aplicaciones as $apl) {
            $stDesc->execute([
                ':usados' => $apl->minutosUsados,
                ':bolsa_id' => $apl->bolsaId,
                ':usados_chk' => $apl->minutosUsados,
            ]);
            if ($stDesc->rowCount() !== 1) {
                throw new RuntimeException('Saldo concurrente modificado en bolsa ' . $apl->codigoBolsa);
            }
            $stApl->execute([
                ':pid' => $permisoId,
                ':bid' => $apl->bolsaId,
                ':min' => $apl->minutosUsados,
                ':ahora' => $ahoraSql,
            ]);

            if ($simularFallaP06 && $primeraEscritura) {
                throw new RuntimeException('FALLA_PARCIAL_P06: Error forzado tras la primera escritura de bolsa.');
            }
            $primeraEscritura = false;
        }

        $nuevaVersion = $versionEsperada + 1;
        $stPerm = $this->pdo->prepare(
            'UPDATE permisos
             SET estado = "APROBADO", version = :nueva_ver, rama_aplicada = :rama,
                 aprobado_por = :aprobador, aprobado_en = :ahora
             WHERE id = :id AND version = :ver_esperada AND estado = "EN_REVISION"'
        );
        $stPerm->execute([
            ':nueva_ver' => $nuevaVersion,
            ':rama' => $rama,
            ':aprobador' => $aprobadorId,
            ':ahora' => $ahoraSql,
            ':id' => $permisoId,
            ':ver_esperada' => $versionEsperada,
        ]);
        if ($stPerm->rowCount() !== 1) {
            throw new RuntimeException('Conflicto de versión optimista al confirmar permiso.');
        }

        $stConf = $this->pdo->prepare(
            'INSERT INTO confirmaciones (clave, huella, cuenta_id, permiso_id, version_aplicada, codigo_http, resultado_json, creado_en)
             VALUES (:clave, :huella, :cid, :pid, :ver, 303, :res, :ahora)'
        );
        $stConf->execute([
            ':clave' => $clave,
            ':huella' => $huella,
            ':cid' => $aprobadorId,
            ':pid' => $permisoId,
            ':ver' => $nuevaVersion,
            ':res' => json_encode($resultado, JSON_UNESCAPED_UNICODE),
            ':ahora' => $ahoraSql,
        ]);

        $this->registrarMovimiento(
            $sedeId,
            $permisoId,
            $aprobadorId,
            'APROBAR_PERMISO',
            "Aprobado v{$nuevaVersion} ({$rama}) con clave {$clave}",
            $ahoraSql
        );
    }

    public function guardarDevolucion(int $permisoId, int $versionEsperada, int $sedeId, int $supervisorId, string $motivo, string $ahoraSql): void
    {
        $st = $this->pdo->prepare(
            'UPDATE permisos
             SET estado = "DEVUELTO", motivo_devolucion = :motivo
             WHERE id = :id AND version = :ver AND estado = "EN_REVISION"'
        );
        $st->execute([
            ':motivo' => $motivo,
            ':id' => $permisoId,
            ':ver' => $versionEsperada,
        ]);
        if ($st->rowCount() !== 1) {
            throw new RuntimeException('Conflicto de versión o estado al devolver solicitud.');
        }
        $this->registrarMovimiento($sedeId, $permisoId, $supervisorId, 'DEVOLVER_SOLICITUD', "Devuelto en v{$versionEsperada}: {$motivo}", $ahoraSql);
    }

    public function obtenerResumenSede(int $sedeId, string $fechaDesde, string $fechaHasta): array
    {
        $st = $this->pdo->prepare('CALL sp_resumen_minutos_sede(:sede_id, :desde, :hasta)');
        $st->execute([
            ':sede_id' => $sedeId,
            ':desde' => $fechaDesde,
            ':hasta' => $fechaHasta,
        ]);
        $filas = $st->fetchAll();
        $st->closeCursor();
        return $filas;
    }

    private function registrarMovimiento(int $sedeId, int $permisoId, int $cuentaId, string $accion, string $detalle, string $ahoraSql): void
    {
        $st = $this->pdo->prepare(
            'INSERT INTO movimientos_control (sede_id, permiso_id, cuenta_id, accion, detalle, fecha_evento)
             VALUES (:sede, :pid, :cid, :accion, :detalle, :fecha)'
        );
        $st->execute([
            ':sede' => $sedeId,
            ':pid' => $permisoId,
            ':cid' => $cuentaId,
            ':accion' => $accion,
            ':detalle' => $detalle,
            ':fecha' => $ahoraSql,
        ]);
    }
}
