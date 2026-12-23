-- Consulta de verificación de solo lectura (ejecutada vía MySQLi en pruebas/verificar_mysqli.php)
SELECT
    p.id AS permiso_id,
    s.nombre AS sede,
    c.usuario AS solicitante,
    p.fecha_permiso,
    p.hora_inicio,
    p.hora_fin,
    p.minutos_solicitados,
    p.estado,
    p.version,
    p.rama_aplicada,
    (SELECT COUNT(*) FROM confirmaciones cf WHERE cf.permiso_id = p.id) AS total_confirmaciones,
    (SELECT COALESCE(SUM(ab.minutos_usados), 0) FROM aplicaciones_bolsa ab WHERE ab.permiso_id = p.id) AS total_minutos_aplicados
FROM permisos p
INNER JOIN sedes s ON s.id = p.sede_id
INNER JOIN cuentas c ON c.id = p.solicitante_id
WHERE p.id = 2;

SELECT
    b.codigo,
    b.minutos_iniciales,
    b.saldo_disponible,
    b.fecha_vencimiento
FROM bolsas_horas b
WHERE b.cuenta_id = 1
ORDER BY b.fecha_vencimiento ASC, b.codigo ASC;
