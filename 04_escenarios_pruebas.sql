-- ============================================================================
-- Preparación SQL por escenario (restaurar 03_datos_base.sql antes de cada uno)
-- ============================================================================

-- P01 (Base): Ana 22/12/2026 10:00-11:30 (90 min), EN_REVISION, v1 -> Sin cambios sobre 03_datos_base.sql

-- P02: Ana 22/12/2026 10:00-11:00 (60 min) -> Solo usa bolsa A
-- UPDATE permisos SET hora_inicio='10:00:00', hora_fin='11:00:00', minutos_solicitados=60 WHERE id=2;

-- P03: Ana 22/12/2026 09:59-11:30 (91 min) -> Rechazo por 1 minuto de cruce con 09:00-10:00
-- UPDATE permisos SET hora_inicio='09:59:00', hora_fin='11:30:00', minutos_solicitados=91 WHERE id=2;

-- P04: Ana 22/12/2026 10:00-12:31 (151 min) -> Falta 1 minuto (60+90=150), no descuenta ninguna bolsa
-- UPDATE permisos SET hora_inicio='10:00:00', hora_fin='12:31:00', minutos_solicitados=151 WHERE id=2;

-- P05: Igual a P01, ejecutado con sup.sur (id=7, sede=2) y aud.sur (id=8, sede=2) -> HTTP 403 y CSV vacío

-- P06: Igual a P01, con simular_falla_p06=true en ServicioPermiso -> ROLLBACK total; luego retirar y reenviar

-- P07: Continuidad tras P01 -> Repetir misma clave y datos (idempotente); luego cambiar contenido con misma clave (409)

-- P08: Igual a P01 -> Dos sesiones autorizadas (sup.centro1 y sup.centro2) confirman v1 con claves distintas

-- VARIACIÓN INDIVIDUAL (23/12/2026): Trasladar solicitud original de Ana al 23/12/2026 (10:00-11:30, 90 min)
-- Bolsa A venció el 22/12/2026 -> queda intacta (60 min). Solo se usa bolsa B (90 min -> saldo 0).
-- UPDATE permisos SET fecha_permiso='2026-12-23' WHERE id=2;
-- UPDATE permiso_versiones SET fecha_permiso='2026-12-23' WHERE permiso_id=2 AND version=1;
