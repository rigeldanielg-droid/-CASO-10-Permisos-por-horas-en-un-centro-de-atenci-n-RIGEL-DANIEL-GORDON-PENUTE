<?php
declare(strict_types=1);

namespace Caso10\Dominio;

final class Aplicacion
{
    public function __construct(
        public readonly int $bolsaId,
        public readonly string $codigoBolsa,
        public readonly int $minutosUsados,
        public readonly int $saldoPosterior
    ) {}
}
