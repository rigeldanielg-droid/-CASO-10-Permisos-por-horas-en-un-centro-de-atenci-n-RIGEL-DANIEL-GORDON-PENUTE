<?php
declare(strict_types=1);

namespace Caso10\Servicio;

use Caso10\Dominio\Aplicacion;
use Caso10\Dominio\BolsaHoras;
use Caso10\Dominio\Cuenta;
use Caso10\Dominio\EstadoPermiso;
use Caso10\Dominio\Permiso;
use Caso10\Dominio\Rol;
use Caso10\Infraestructura\Reloj;
use Caso10\Repositorio\RepositorioInterface;
use Throwable;

final class ServicioPermiso
{
    public function __construct(
        private readonly RepositorioInterface $repo,
        private readonly Reloj $reloj,
        private bool $simularFallaP06 = false
    ) {}

    public function activarFallaP06(bool $activo): void
    {
        $this->simularFallaP06 = $activo;
    }

    public function validarAlcance(Cuenta $cuenta, Permiso $permiso, string $accion): void
    {
        // Aislamiento estricto por sede: contrasta $_SESSION['cuenta']['sede_id'] con permiso.sede_id
        if ($cuenta->sedeId !== $permiso->sedeId) {
            throw new ExcepcionHttp(403, 'Acceso denegado: el expediente pertenece a otra sede.');
        }

        if ($accion === 'CONSULTAR') {
            if ($cuenta->rol === Rol::ASESOR && $permiso->solicitanteId !== $cuenta->id) {
                throw new ExcepcionHttp(403, 'Un asesor solo puede consultar sus propios expedientes.');
            }
            return;
        }

        if ($accion === 'APROBAR' || $accion === 'DEVOLVER') {
            if ($cuenta->rol !== Rol::SUPERVISOR) {
                throw new ExcepcionHttp(403, 'Solo un supervisor de la sede puede resolver solicitudes.');
            }
            if ($permiso->solicitanteId === $cuenta->id) {
                throw new ExcepcionHttp(403, 'Un supervisor no puede aprobar ni devolver sus propias solicitudes.');
            }
        }
    }

    public function calcularMinutos(string $horaInicio, string $horaFin): int
    {
        if ($horaInicio < '08:00' || $horaFin > '18:00' || $horaInicio >= $horaFin) {
            throw new ExcepcionHttp(422, 'El intervalo debe estar dentro del mismo día entre 08:00 y 18:00 con inicio < fin.');
        }
        $ini = strtotime('2026-01-01 ' . $horaInicio);
        $fin = strtotime('2026-01-01 ' . $horaFin);
        $minutos = (int)(($fin - $ini) / 60);
        if ($minutos <= 0) {
            throw new ExcepcionHttp(422, 'La duración en minutos debe ser positiva.');
        }
        return $minutos;
    }

    public function enviarSolicitud(Cuenta $cuenta, ?int $permisoId, string $fecha, string $horaInicio, string $horaFin, string $motivo): int
    {
        if ($cuenta->rol !== Rol::ASESOR) {
            throw new ExcepcionHttp(403, 'Solo los asesores pueden preparar y enviar solicitudes.');
        }
        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '') {
            throw new ExcepcionHttp(422, 'Debe indicar el motivo de la solicitud.');
        }
        $minutos = $this->calcularMinutos($horaInicio, $horaFin);

        $this->repo->iniciarTransaccion();
        try {
            $id = $this->repo->crearOActualizarSolicitud(
                $cuenta,
                $permisoId,
                $fecha,
                strlen($horaInicio) === 5 ? $horaInicio . ':00' : $horaInicio,
                strlen($horaFin) === 5 ? $horaFin . ':00' : $horaFin,
                $minutos,
                $motivoLimpio,
                $this->reloj->ahoraSql()
            );
            $this->repo->confirmarTransaccion();
            return $id;
        } catch (Throwable $e) {
            $this->repo->revertirTransaccion();
            throw $e;
        }
    }

    /**
     * Resuelve Rama A (una bolsa cubre) o Rama B (combinar bolsas vigentes en orden).
     * @param BolsaHoras[] $bolsasVigentes
     * @return array{rama: string, aplicaciones: Aplicacion[]}
     */
    public function resolverRama(int $minutosSolicitados, array $bolsasVigentes): array
    {
        $saldoTotal = 0;
        foreach ($bolsasVigentes as $b) {
            $saldoTotal += $b->saldoDisponible;
        }
        if ($saldoTotal < $minutosSolicitados) {
            throw new ExcepcionHttp(
                409,
                "Saldo insuficiente: requiere {$minutosSolicitados} min, disponible vigente {$saldoTotal} min."
            );
        }

        $pendiente = $minutosSolicitados;
        $aplicaciones = [];
        foreach ($bolsasVigentes as $bolsa) {
            if ($pendiente <= 0) {
                break;
            }
            $tomar = min($pendiente, $bolsa->saldoDisponible);
            $aplicaciones[] = new Aplicacion(
                $bolsa->id,
                $bolsa->codigo,
                $tomar,
                $bolsa->saldoDisponible - $tomar
            );
            $pendiente -= $tomar;
        }

        $rama = count($aplicaciones) === 1 ? 'RAMA_A_UNA_BOLSA' : 'RAMA_B_COMBINAR_BOLSAS';
        return ['rama' => $rama, 'aplicaciones' => $aplicaciones];
    }

    public function calcularHuella(int $permisoId, int $version, string $accion, string $extra = ''): string
    {
        return hash('sha256', json_encode([
            'permiso_id' => $permisoId,
            'version' => $version,
            'accion' => $accion,
            'extra' => $extra,
        ], JSON_UNESCAPED_UNICODE));
    }

    public function confirmar(Cuenta $cuenta, int $permisoId, int $versionEsperada, string $claveEnvio, string $contenidoExtra = ''): array
    {
        if (trim($claveEnvio) === '') {
            throw new ExcepcionHttp(422, 'Se requiere una clave de envío por solicitud.');
        }

        // Validación previa de alcance (403 rápido sin abrir bloqueo)
        $permisoPrevio = $this->repo->obtenerPermiso($permisoId);
        if ($permisoPrevio === null) {
            throw new ExcepcionHttp(404, 'Expediente no encontrado.');
        }
        $this->validarAlcance($cuenta, $permisoPrevio, 'APROBAR');

        $huella = $this->calcularHuella($permisoId, $versionEsperada, 'APROBAR', $contenidoExtra);

        $this->repo->iniciarTransaccion();
        try {
            // Bloquea el expediente primero y revalida permisos dentro de la transacción
            $permiso = $this->repo->bloquearPermiso($permisoId);
            if ($permiso === null) {
                throw new ExcepcionHttp(404, 'Expediente no encontrado.');
            }
            $this->validarAlcance($cuenta, $permiso, 'APROBAR');

            // 1. Verificar clave de envío ANTES de evaluar la versión (Reto adicional / P07)
            $previa = $this->repo->buscarClave($claveEnvio, true);
            if ($previa !== null) {
                if (
                    $previa->cuentaId === $cuenta->id
                    && $previa->permisoId === $permisoId
                    && hash_equals($previa->huella, $huella)
                ) {
                    $this->repo->revertirTransaccion();
                    return array_merge($previa->resultado, ['idempotente' => true]);
                }
                throw new ExcepcionHttp(409, 'Conflicto: la clave de envío ya fue utilizada con distinto contenido o contexto.');
            }

            // 2. Validar versión optimista y estado vigente (P08 concurrencia)
            if ($permiso->estado !== EstadoPermiso::EN_REVISION || $permiso->version !== $versionEsperada) {
                throw new ExcepcionHttp(
                    409,
                    "Conflicto de versión o estado: se esperaba EN_REVISION v{$versionEsperada}, vigente {$permiso->estado->value} v{$permiso->version}."
                );
            }

            // 3. Regla 1: sin cruce con permisos aprobados en la misma sede y día [inicio, fin)
            if ($this->repo->existeCruceAprobado(
                $permiso->sedeId,
                $permiso->fechaPermiso,
                $permiso->horaInicio,
                $permiso->horaFin,
                $permiso->id
            )) {
                throw new ExcepcionHttp(409, 'Conflicto de cobertura: existe cruce horario con otro permiso aprobado en el módulo.');
            }

            // 4. Regla 2: bolsas vigentes en la fecha del permiso (vence ASC, codigo ASC)
            $bolsas = $this->repo->obtenerBolsasVigentesBloqueadas($permiso->solicitanteId, $permiso->fechaPermiso);
            $calculo = $this->resolverRama($permiso->minutosSolicitados, $bolsas);

            $resultado = [
                'permiso_id' => $permiso->id,
                'estado' => 'APROBADO',
                'version' => $permiso->version + 1,
                'rama' => $calculo['rama'],
                'minutos_aprobados' => $permiso->minutosSolicitados,
                'aplicaciones' => array_map(
                    static fn(Aplicacion $a): array => [
                        'bolsa' => $a->codigoBolsa,
                        'minutos_usados' => $a->minutosUsados,
                        'saldo_restante' => $a->saldoPosterior,
                    ],
                    $calculo['aplicaciones']
                ),
                'idempotente' => false,
            ];

            $this->repo->guardarAprobacion(
                $permiso->id,
                $versionEsperada,
                $calculo['rama'],
                $cuenta->id,
                $this->reloj->ahoraSql(),
                $calculo['aplicaciones'],
                $claveEnvio,
                $huella,
                $resultado,
                $permiso->sedeId,
                $this->simularFallaP06
            );

            $this->repo->confirmarTransaccion();
            return $resultado;
        } catch (ExcepcionHttp $e) {
            $this->repo->revertirTransaccion();
            throw $e;
        } catch (Throwable $e) {
            $this->repo->revertirTransaccion();
            throw new ExcepcionHttp(500, 'Error interno al confirmar permiso (ROLLBACK ejecutado): ' . $e->getMessage());
        }
    }

    public function devolver(Cuenta $cuenta, int $permisoId, int $versionEsperada, string $motivo): void
    {
        $motivoLimpio = trim($motivo);
        if ($motivoLimpio === '') {
            throw new ExcepcionHttp(422, 'Debe registrar un motivo obligatorio para devolver la solicitud.');
        }

        $this->repo->iniciarTransaccion();
        try {
            $permiso = $this->repo->bloquearPermiso($permisoId);
            if ($permiso === null) {
                throw new ExcepcionHttp(404, 'Expediente no encontrado.');
            }
            $this->validarAlcance($cuenta, $permiso, 'DEVOLVER');
            if ($permiso->estado !== EstadoPermiso::EN_REVISION || $permiso->version !== $versionEsperada) {
                throw new ExcepcionHttp(409, 'Solo se puede devolver un expediente EN_REVISION en su versión vigente.');
            }
            $this->repo->guardarDevolucion($permiso->id, $versionEsperada, $permiso->sedeId, $cuenta->id, $motivoLimpio, $this->reloj->ahoraSql());
            $this->repo->confirmarTransaccion();
        } catch (Throwable $e) {
            $this->repo->revertirTransaccion();
            throw $e;
        }
    }
}
