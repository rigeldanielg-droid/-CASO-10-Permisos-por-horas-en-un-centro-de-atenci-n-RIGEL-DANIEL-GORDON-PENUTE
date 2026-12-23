<?php
declare(strict_types=1);

namespace Caso10\Reporte;

use Caso10\Repositorio\RepositorioInterface;

abstract class Reporte
{
    public function __construct(protected readonly RepositorioInterface $repo) {}

    public function filtrar(int $sedeId, string $fechaDesde, string $fechaHasta): array
    {
        return $this->repo->obtenerResumenSede($sedeId, $fechaDesde, $fechaHasta);
    }

    public function calcularTotalMinutos(array $filas): int
    {
        $total = 0;
        foreach ($filas as $fila) {
            $total += (int)$fila['minutos_usados'];
        }
        return $total;
    }

    abstract public function renderizar(array $filas): string;
}
