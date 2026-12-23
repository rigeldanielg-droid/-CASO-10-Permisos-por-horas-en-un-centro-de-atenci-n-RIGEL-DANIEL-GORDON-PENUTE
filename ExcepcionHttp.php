<?php
declare(strict_types=1);

namespace Caso10\Servicio;

use RuntimeException;

final class ExcepcionHttp extends RuntimeException
{
    public function __construct(
        public readonly int $codigoHttp,
        string $mensaje
    ) {
        parent::__construct($mensaje, $codigoHttp);
    }
}
