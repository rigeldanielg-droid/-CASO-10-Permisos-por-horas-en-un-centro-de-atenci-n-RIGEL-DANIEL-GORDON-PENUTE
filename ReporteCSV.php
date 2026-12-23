<?php
declare(strict_types=1);

namespace Caso10\Reporte;

final class ReporteCSV extends Reporte
{
    public function renderizar(array $filas): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, ['sede', 'asesor_usuario', 'asesor_nombre', 'codigo_bolsa', 'fecha_vencimiento', 'permisos_aprobados', 'minutos_usados', 'saldo_restante']);
        foreach ($filas as $f) {
            fputcsv($stream, [
                $f['sede'],
                $f['asesor_usuario'],
                $f['asesor_nombre'],
                $f['codigo_bolsa'],
                $f['fecha_vencimiento'],
                $f['permisos_aprobados'],
                $f['minutos_usados'],
                $f['saldo_restante'],
            ]);
        }
        fputcsv($stream, ['TOTAL', '', '', '', '', '', $this->calcularTotalMinutos($filas), '']);
        rewind($stream);
        $csv = (string)stream_get_contents($stream);
        fclose($stream);
        return $csv;
    }
}
