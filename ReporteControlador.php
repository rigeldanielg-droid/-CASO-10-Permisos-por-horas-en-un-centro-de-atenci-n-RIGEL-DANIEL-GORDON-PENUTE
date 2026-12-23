<?php
declare(strict_types=1);

namespace Caso10\Controlador;

use Caso10\Dominio\Cuenta;
use Caso10\Reporte\ReporteCSV;
use Caso10\Reporte\ReporteHTML;
use Caso10\Repositorio\RepositorioInterface;

final class ReporteControlador
{
    public function __construct(private readonly RepositorioInterface $repo) {}

    public function mostrarResumen(Cuenta $cuenta, array $get): void
    {
        $desde = (string)($get['desde'] ?? '2026-12-01');
        $hasta = (string)($get['hasta'] ?? '2026-12-31');

        // Siempre filtra por la sede real de la sesión (nunca acepta sede_id arbitraria del GET)
        $reporte = new ReporteHTML($this->repo);
        $filas = $reporte->filtrar($cuenta->sedeId, $desde, $hasta);
        $tablaHtml = $reporte->renderizar($filas);
        $expedientes = $this->repo->listarPermisosPorSede($cuenta->sedeId);
        require __DIR__ . '/../../vistas/resumen.php';
    }

    public function exportarCSV(Cuenta $cuenta, array $get): void
    {
        $desde = (string)($get['desde'] ?? '2026-12-01');
        $hasta = (string)($get['hasta'] ?? '2026-12-31');

        $reporte = new ReporteCSV($this->repo);
        $filas = $reporte->filtrar($cuenta->sedeId, $desde, $hasta);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="resumen_sede_' . $cuenta->sedeId . '.csv"');
        echo $reporte->renderizar($filas);
    }
}
