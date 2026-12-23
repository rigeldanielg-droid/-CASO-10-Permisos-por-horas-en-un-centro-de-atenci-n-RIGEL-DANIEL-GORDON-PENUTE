<?php
declare(strict_types=1);

namespace Caso10\Dominio;

final class Permiso
{
    public function __construct(
        public readonly int $id,
        public readonly int $sedeId,
        public readonly int $solicitanteId,
        public readonly string $fechaPermiso,
        public readonly string $horaInicio,
        public readonly string $horaFin,
        public readonly int $minutosSolicitados,
        public readonly EstadoPermiso $estado,
        public readonly int $version,
        public readonly string $motivoSolicitud,
        public readonly ?string $motivoDevolucion = null,
        public readonly ?string $ramaAplicada = null,
        public readonly ?int $aprobadoPor = null,
        public readonly ?string $aprobadoEn = null,
        public readonly string $solicitanteNombre = '',
        public readonly string $sedeNombre = ''
    ) {}
}
