<?php
declare(strict_types=1);

namespace Caso10\Reporte;

final class ReporteHTML extends Reporte
{
    public function renderizar(array $filas): string
    {
        $total = $this->calcularTotalMinutos($filas);
        ob_start();
        echo '<table class="tabla-datos"><thead><tr>';
        echo '<th>Sede</th><th>Asesor</th><th>Bolsa</th><th>Vencimiento</th><th>Permisos</th><th>Minutos usados</th><th>Saldo restante</th>';
        echo '</tr></thead><tbody>';
        if (empty($filas)) {
            echo '<tr><td colspan="7">Sin registros aprobados para esta sede y rango de fechas.</td></tr>';
        } else {
            foreach ($filas as $f) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars((string)$f['sede']) . '</td>';
                echo '<td>' . htmlspecialchars((string)$f['asesor_nombre']) . '</td>';
                echo '<td>' . htmlspecialchars((string)$f['codigo_bolsa']) . '</td>';
                echo '<td>' . htmlspecialchars((string)$f['fecha_vencimiento']) . '</td>';
                echo '<td class="num">' . (int)$f['permisos_aprobados'] . '</td>';
                echo '<td class="num">' . (int)$f['minutos_usados'] . '</td>';
                echo '<td class="num">' . (int)$f['saldo_restante'] . '</td>';
                echo '</tr>';
            }
        }
        echo '</tbody><tfoot><tr><th colspan="5">Total minutos usados</th><th class="num">' . $total . '</th><th></th></tr></tfoot></table>';
        return (string)ob_get_clean();
    }
}
