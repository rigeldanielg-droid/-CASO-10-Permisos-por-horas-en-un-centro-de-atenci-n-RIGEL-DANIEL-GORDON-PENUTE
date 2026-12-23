<?php
declare(strict_types=1);

namespace Caso10\Dominio;

final class Confirmacion
{
    public function __construct(
        public readonly string $clave,
        public readonly string $huella,
        public readonly int $cuentaId,
        public readonly int $permisoId,
        public readonly int $versionAplicada,
        public readonly int $codigoHttp,
        public readonly array $resultado
    ) {}
}
