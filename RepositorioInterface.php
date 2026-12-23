<?php
declare(strict_types=1);

namespace Caso10\Repositorio;

use Caso10\Dominio\BolsaHoras;
use Caso10\Dominio\Confirmacion;
use Caso10\Dominio\Cuenta;
use Caso10\Dominio\Permiso;

interface RepositorioInterface
{
    public function buscarCuentaPorUsuario(string $usuario): ?array;
    public function obtenerPermiso(int $permisoId): ?Permiso;
    public function bloquearPermiso(int $permisoId): ?Permiso;
    public function listarPermisosPorSede(int $sedeId): array;
    public function obtenerHistorial(int $permisoId): array;
    public function obtenerAplicaciones(int $permisoId): array;
    public function buscarClave(string $clave, bool $forUpdate = false): ?Confirmacion;
    public function existeCruceAprobado(int $sedeId, string $fecha, string $horaInicio, string $horaFin, int $excluirPermisoId): bool;
    /** @return BolsaHoras[] */
    public function obtenerBolsasVigentesBloqueadas(int $cuentaId, string $fechaPermiso): array;
    public function crearOActualizarSolicitud(Cuenta $cuenta, ?int $permisoId, string $fecha, string $horaInicio, string $horaFin, int $minutos, string $motivo, string $ahoraSql): int;
    public function guardarAprobacion(int $permisoId, int $versionEsperada, string $rama, int $aprobadorId, string $ahoraSql, array $aplicaciones, string $clave, string $huella, array $resultado, int $sedeId, bool $simularFallaP06 = false): void;
    public function guardarDevolucion(int $permisoId, int $versionEsperada, int $sedeId, int $supervisorId, string $motivo, string $ahoraSql): void;
    public function obtenerResumenSede(int $sedeId, string $fechaDesde, string $fechaHasta): array;
    public function iniciarTransaccion(): void;
    public function confirmarTransaccion(): void;
    public function revertirTransaccion(): void;
}
