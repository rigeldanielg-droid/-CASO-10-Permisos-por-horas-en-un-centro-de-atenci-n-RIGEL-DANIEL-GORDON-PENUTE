USE caso10_permisos;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE movimientos_control;
TRUNCATE TABLE confirmaciones;
TRUNCATE TABLE aplicaciones_bolsa;
TRUNCATE TABLE permiso_versiones;
TRUNCATE TABLE permisos;
TRUNCATE TABLE bolsas_horas;
TRUNCATE TABLE cuentas;
TRUNCATE TABLE sedes;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO sedes (id, codigo, nombre) VALUES
(1, 'CENTRO', 'Centro'),
(2, 'SUR', 'Sur');

-- Clave de prueba para todas las cuentas: "Caso10#2026" (password_hash BCRYPT)
INSERT INTO cuentas (id, usuario, nombre_completo, clave_hash, rol, sede_id) VALUES
(1, 'ana.centro',   'Ana Paredes (Asesor Centro)',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ASESOR',     1),
(2, 'carlos.centro','Carlos Quispe (Asesor Centro)',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ASESOR',     1),
(3, 'sup.centro1',  'Lucía Mendoza (Supervisor Centro)',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SUPERVISOR', 1),
(4, 'sup.centro2',  'Marco Silva (Supervisor Centro 2)',  '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SUPERVISOR', 1),
(5, 'aud.centro',   'Elena Torres (Auditoría Centro)',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'AUDITORIA',  1),
(6, 'luis.sur',     'Luis Ramos (Asesor Sur)',            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ASESOR',     2),
(7, 'sup.sur',      'Sofía Vega (Supervisor Sur)',        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'SUPERVISOR', 2),
(8, 'aud.sur',      'Jorge León (Auditoría Sur)',         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'AUDITORIA',  2);

-- Bolsas de Ana (Centro): A = 60 min hasta 22/12/2026; B = 90 min hasta 31/12/2026
INSERT INTO bolsas_horas (id, cuenta_id, codigo, minutos_iniciales, saldo_disponible, fecha_vencimiento) VALUES
(1, 1, 'A', 60, 60, '2026-12-22'),
(2, 1, 'B', 90, 90, '2026-12-31'),
-- Bolsa de Carlos (para su permiso ya aprobado de 09:00 a 10:00)
(3, 2, 'C', 120, 60, '2026-12-31'),
-- Bolsa de Luis en Sur
(4, 6, 'S1', 120, 120, '2026-12-31');

-- Permiso #1: Otro asesor (Carlos) falta de 09:00 a 10:00 el 22/12/2026 (APROBADO)
INSERT INTO permisos (id, sede_id, solicitante_id, fecha_permiso, hora_inicio, hora_fin, minutos_solicitados, estado, version, motivo_solicitud, rama_aplicada, aprobado_por, aprobado_en)
VALUES (1, 1, 2, '2026-12-22', '09:00:00', '10:00:00', 60, 'APROBADO', 2, 'Trámite personal', 'RAMA_A_UNA_BOLSA', 3, '2026-12-21 17:00:00');

INSERT INTO aplicaciones_bolsa (permiso_id, bolsa_id, minutos_usados, creado_en)
VALUES (1, 3, 60, '2026-12-21 17:00:00');

-- Permiso #2 (Expediente base de Ana): 22/12/2026 de 10:00 a 11:30 (90 min), EN_REVISION, versión 1
INSERT INTO permisos (id, sede_id, solicitante_id, fecha_permiso, hora_inicio, hora_fin, minutos_solicitados, estado, version, motivo_solicitud)
VALUES (2, 1, 1, '2026-12-22', '10:00:00', '11:30:00', 90, 'EN_REVISION', 1, 'Compensación por horas extras');

INSERT INTO permiso_versiones (permiso_id, version, fecha_permiso, hora_inicio, hora_fin, minutos_solicitados, estado, motivo, cuenta_id, registrado_en)
VALUES (2, 1, '2026-12-22', '10:00:00', '11:30:00', 90, 'EN_REVISION', 'Compensación por horas extras', 1, '2026-12-22 08:15:00');

INSERT INTO movimientos_control (sede_id, permiso_id, cuenta_id, accion, detalle, fecha_evento)
VALUES (1, 2, 1, 'ENVIAR_REVISION', 'Expediente #2 enviado en versión 1 (10:00-11:30, 90 min)', '2026-12-22 08:15:00');
