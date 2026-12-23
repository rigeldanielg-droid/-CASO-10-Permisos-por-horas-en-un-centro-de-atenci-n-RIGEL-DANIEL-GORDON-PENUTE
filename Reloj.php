<?php
declare(strict_types=1);

namespace Caso10\Infraestructura;

use DateTimeImmutable;

final class Reloj
{
    public function __construct(private ?string $fechaFija = null) {}

    public function ahora(): DateTimeImmutable
    {
        return $this->fechaFija !== null
            ? new DateTimeImmutable($this->fechaFija)
            : new DateTimeImmutable('now');
    }

    public function ahoraSql(): string
    {
        return $this->ahora()->format('Y-m-d H:i:s');
    }

    public function fijar(?string $fecha): void
    {
        $this->fechaFija = $fecha;
    }
}
