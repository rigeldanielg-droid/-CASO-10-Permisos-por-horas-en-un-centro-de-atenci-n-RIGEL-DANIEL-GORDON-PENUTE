USE caso10_permisos;
DROP PROCEDURE IF EXISTS sp_resumen_minutos_sede;

DELIMITER $$
CREATE PROCEDURE sp_resumen_minutos_sede(
    IN p_sede_id INT,
    IN p_fecha_desde DATE,
    IN p_fecha_hasta DATE
)
BEGIN
    -- Una sola consulta base para pantalla HTML y exportación CSV (idénticos filtros y totales)
    SELECT
        s.nombre AS sede,
        c.usuario AS asesor_usuario,
        c.nombre_completo AS asesor_nombre,
        b.codigo AS codigo_bolsa,
        b.fecha_vencimiento,
        COUNT(DISTINCT p.id) AS permisos_aprobados,
        SUM(a.minutos_usados) AS minutos_usados,
        b.saldo_disponible AS saldo_restante
    FROM aplicaciones_bolsa a
    INNER JOIN permisos p ON p.id = a.permiso_id
    INNER JOIN sedes s ON s.id = p.sede_id
    INNER JOIN cuentas c ON c.id = p.solicitante_id
    INNER JOIN bolsas_horas b ON b.id = a.bolsa_id
    WHERE p.sede_id = p_sede_id
      AND p.estado = 'APROBADO'
      AND p.fecha_permiso BETWEEN p_fecha_desde AND p_fecha_hasta
    GROUP BY
        s.nombre, c.usuario, c.nombre_completo, b.codigo, b.fecha_vencimiento, b.saldo_disponible
    ORDER BY
        c.nombre_completo ASC, b.fecha_vencimiento ASC, b.codigo ASC;
END$$
DELIMITER ;
