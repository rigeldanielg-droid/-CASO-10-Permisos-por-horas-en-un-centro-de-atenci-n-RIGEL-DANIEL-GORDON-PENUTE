<?php
declare(strict_types=1);

namespace Caso10\Dominio;

final class BolsaHoras
{
    public function __construct(
        public readonly int $id,
        public readonly int $cuentaId,
        public readonly string $codigo,
        public readonly int $minutosIniciales,
        public readonly int $saldoDisponible,
        public readonly string $fechaVencimiento
    ) {}
}
