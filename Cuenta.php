<?php
declare(strict_types=1);

namespace Caso10\Dominio;

final class Cuenta
{
    public function __construct(
        public readonly int $id,
        public readonly string $usuario,
        public readonly string $nombreCompleto,
        public readonly Rol $rol,
        public readonly int $sedeId,
        public readonly string $sedeNombre = ''
    ) {}
}
