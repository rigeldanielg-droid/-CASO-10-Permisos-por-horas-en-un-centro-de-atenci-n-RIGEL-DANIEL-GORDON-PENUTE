# Evidencias de Pruebas y Validación — Caso 10

**Estudiante:** Rigel Daniel Gordon Puente  
**Curso:** IESTP Benjamín Franklin / Taller de Programación Web  
**Docente:** Ing. Fernando Leandro Flores Coayla  
**Fecha de referencia:** 22 de diciembre de 2026

---

## 1. Matriz de pruebas P01–P08

En cada escenario se restaura previamente `sql/03_datos_base.sql` (salvo continuidad explícita en P07), con el expediente #2 de Ana en estado `EN_REVISION`, `version = 1`, y el reloj fijado a `2026-12-22 08:30:00`.

### P01 — Aprobación combinando dos bolsas (90 min)
- **Cuenta:** `sup.centro1` (Supervisor, Centro, id=3; distinta de Ana id=1)
- **Datos:** Permiso #2 `2026-12-22 10:00–11:30` (90 min). Otro asesor (Carlos) aprobado `09:00–10:00`. Bolsas de Ana: `A=60` (vence `2026-12-22`), `B=90` (vence `2026-12-31`).
- **Pasos:** Enviar `POST /index.php?ruta=aprobar` con `permiso_id=2`, `version=1`, `clave_envio=clave-p01-001`.
- **Resultado esperado:** HTTP 303. Intervalos `[09:00, 10:00)` y `[10:00, 11:30)` se tocan sin cruzarse. Rama B: agota `A` (60 min -> saldo 0) y descuenta 30 min de `B` (saldo 60). Estado `APROBADO`, `version = 2`.
- **Resultado real:** Aprobado `v2`, `RAMA_B_COMBINAR_BOLSAS`, `A=0`, `B=60`, 1 confirmación registrada.
- **Consulta SQL de verificación:** `SELECT codigo, saldo_disponible FROM bolsas_horas WHERE cuenta_id = 1 ORDER BY fecha_vencimiento, codigo;`
- **Commit de referencia:** `feat(p01): aprobar permiso 90 min combinando bolsas A y B`

### P02 — Aprobación con una sola bolsa (60 min)
- **Cuenta:** `sup.centro1` (Supervisor, Centro)
- **Datos:** Permiso #2 actualizado a `10:00–11:00` (60 min).
- **Pasos:** Ejecutar `UPDATE` de preparación y enviar `POST` de aprobación con `clave-p02-001`.
- **Resultado esperado y real:** Rama A (`RAMA_A_UNA_BOLSA`). Solo se consume `A` (60 min -> saldo 0); `B` permanece intacta en 90 min.
- **Consulta SQL:** `SELECT b.codigo, a.minutos_usados, b.saldo_disponible FROM aplicaciones_bolsa a JOIN bolsas_horas b ON b.id=a.bolsa_id WHERE a.permiso_id=2;`
- **Commit:** `test(p02): validar rama A con descuento exclusivo de bolsa A`

### P03 — Cruce por un minuto (09:59–11:30)
- **Cuenta:** `sup.centro1` (Supervisor, Centro)
- **Datos:** Permiso #2 actualizado a `09:59–11:30` (91 min), superponiéndose 1 minuto con `09:00–10:00`.
- **Pasos:** Enviar `POST` de aprobación.
- **Resultado esperado y real:** HTTP `409 Conflict` (`existeCruceAprobado` detecta `09:00 < 11:30 AND 09:59 < 10:00`). `ROLLBACK` sin tocar bolsas (`A=60`, `B=90`) ni versión (`v1`).
- **Commit:** `test(p03): rechazar cruce de 1 minuto en intervalos semiabiertos`

### P04 — Saldo insuficiente por un minuto (10:00–12:31, 151 min)
- **Cuenta:** `sup.centro1` (Supervisor, Centro)
- **Datos:** Permiso #2 actualizado a `10:00–12:31` (151 min). Saldo total vigente = `60 + 90 = 150` min.
- **Pasos:** Enviar `POST` de aprobación.
- **Resultado esperado y real:** HTTP `409 Conflict`. Ninguna bolsa sufre descuento (`A=60`, `B=90`), 0 filas en `aplicaciones_bolsa`.
- **Commit:** `test(p04): rechazar solicitud cuando falta 1 minuto sin descuentos parciales`

### P05 — Acceso ajeno desde sede Sur (HTTP 403 y aislamiento CSV)
- **Cuenta:** `sup.sur` (Supervisor, Sur, `sede_id = 2`) y `aud.sur` (Auditoría, Sur, `sede_id = 2`).
- **Datos:** Expediente #2 pertenece a Centro (`sede_id = 1`).
- **Pasos:**
  1. Abrir `GET /index.php?ruta=expediente&id=2` con `sup.sur`.
  2. Enviar `POST /index.php?ruta=aprobar` directo con `permiso_id=2`.
  3. Consultar `GET /index.php?ruta=resumen` y `GET /index.php?ruta=csv` con `aud.sur`.
- **Resultado esperado y real:** HTTP `403 Forbidden` en detalle y `POST`; el resumen HTML y el CSV de Sur devuelven 0 filas de Centro (total = 0).
- **Commit:** `test(p05): bloquear acceso cruzado entre sedes en GET, POST y CSV`

### P06 — Falla parcial y rollback atómico
- **Cuenta:** `sup.centro1` (Supervisor, Centro)
- **Datos:** `simular_falla_p06 = true` (lanza excepción justo tras descontar bolsa A e insertar su aplicación).
- **Pasos:** Enviar `POST` con `clave-p06-001` -> falla con HTTP `500`. Verificar en MySQL que `A=60`, `B=90`, `confirmaciones` sin la clave y `permisos.version=1`. Desactivar la falla y reenviar con la **misma clave**.
- **Resultado esperado y real:** Rollback total en el primer intento (sin cambios ni clave consumida); el reenvío posterior aprueba limpiamente (`v2`, `A=0`, `B=60`).
- **Commit:** `test(p06): verificar rollback total tras falla parcial y reenvio limpio`

### P07 — Reintento idempotente y conflicto por cambio de contenido
- **Cuenta:** `sup.centro1` (continuidad tras P01/P06)
- **Datos:** Clave ya confirmada `clave-p06-001`.
- **Pasos:** (a) Repetir `POST` con misma clave y mismos datos; (b) Repetir `POST` con misma clave pero alterando el contenido/huella.
- **Resultado esperado y real:** (a) Devuelve el comprobante original (`idempotente: true`) sin nuevos movimientos; (b) Responde HTTP `409 Conflict` sin alterar saldos ni versiones.
- **Commit:** `test(p07): distinguir reintento idempotente de reutilizacion con cambios`

### P08 — Concurrencia desde dos sesiones autorizadas
- **Cuentas:** `sup.centro1` (clave `clave-p08-sesionA`) y `sup.centro2` (clave `clave-p08-sesionB`).
- **Datos:** Ambas leen `version = 1` del expediente #2 y envían `POST` simultáneamente.
- **Pasos:** `SELECT ... FOR UPDATE` bloquea la fila del permiso #2. La primera transacción confirma (`v2`, `COMMIT`); la segunda despierta, lee `version = 2 != 1`, ejecuta `ROLLBACK` y recibe HTTP `409`.
- **Resultado esperado y real:** Solo una avanza a `v2`. El resumen HTML y el CSV coinciden exactamente con P01 (`A: 60 min`, `B: 30 min`, total `90 min`).
- **Commit:** `test(p08): serializar aprobacion concurrente con bloqueo FOR UPDATE y version`

---

## 2. Variación individual — Traslado al 23 de diciembre de 2026

- **Escenario:** Se traslada la solicitud original de Ana (`10:00–11:30`, 90 min) del `22/12/2026` al `23/12/2026`.
- **Predicción antes de ejecutar:**
  - La bolsa **A** (60 min, vence `2026-12-22`) **ya está vencida** el `2026-12-23` (`fecha_vencimiento < fecha_permiso`), por lo que **no puede usarse** y su fila en `bolsas_horas` debe quedar **completamente intacta** (`saldo_disponible = 60`).
  - Solo la bolsa **B** (90 min, vence `2026-12-31`) está vigente el `23/12/2026` y cubre exactamente los 90 minutos solicitados -> se ejecuta **Rama A (`RAMA_A_UNA_BOLSA`)**.
- **Contraste con MySQL (verificación MySQLi de solo lectura):**
  - `permisos`: `id=2`, `fecha_permiso='2026-12-23'`, `estado='APROBADO'`, `version=2`, `rama_aplicada='RAMA_A_UNA_BOLSA'`.
  - `bolsas_horas`: fila `A` intacta en `saldo_disponible = 60`; fila `B` en `saldo_disponible = 0`.
  - `aplicaciones_bolsa`: 1 único registro por `90` minutos sobre bolsa `B`.

---

## 3. Recorrido de prueba desde el navegador y punto exacto de bloqueo (P05)

1. Iniciar sesión en el navegador con `sup.centro1` (`sede_id = 1`, Centro) y abrir `http://127.0.0.1:8080/index.php?ruta=expediente&id=2`.
2. Copiar la URL completa del detalle y cerrar sesión (o abrir una ventana privada).
3. Iniciar sesión con `sup.sur` (`sede_id = 2`, Sur) y pegar la URL copiada.
4. **Dónde se bloquea el recurso:** En el servidor, dentro de `ServicioPermiso::validarAlcance()` (invocado desde `PermisoControlador::verExpediente()` para GET y desde `ServicioPermiso::confirmar()` tanto antes como dentro de la transacción para POST). Se contrasta el dato de sesión `$_SESSION['cuenta']['sede_id']` (`2`, Sur) contra la sede real leída de la base de datos en `permisos.sede_id` (`1`, Centro). Al diferir, se lanza `ExcepcionHttp(403)` sin exponer datos ni modificar tablas. En `ReporteControlador::mostrarResumen()` y `exportarCSV()`, el procedimiento `sp_resumen_minutos_sede` recibe exclusivamente `$cuenta->sedeId` desde la sesión, nunca un parámetro editable del usuario.

## 4. Justificación de la restricción MySQL contra confirmación duplicada

En `sql/01_esquema.sql`, la tabla `confirmaciones` define dos restricciones `UNIQUE` sobre motor InnoDB:
1. `UNIQUE (clave)` (`uk_confirmacion_clave`): impide que dos conexiones inserten la misma clave de envío simultáneamente.
2. `UNIQUE (permiso_id, version_aplicada)` (`uk_confirmacion_permiso_version`): impide que dos conexiones con claves distintas registren dos confirmaciones sobre la misma transición de versión del expediente (por ejemplo, ambas avanzando a versión 2).

Combinadas con `SELECT ... FOR UPDATE` y `UPDATE permisos ... WHERE id = :id AND version = :ver_esperada`, incluso ante dos conexiones concurrentes el motor InnoDB rechaza cualquier duplicado con error de integridad (`SQLSTATE 23000 / 1062`), forzando el `ROLLBACK` seguro de la segunda operación.

## 5. Uso responsable de Inteligencia Artificial

- **Sugerencia recibida:** Al diseñar la lógica de idempotencia (P07) y concurrencia (P08), la IA sugirió inicialmente validar primero `permiso.version === versionEsperada` antes de consultar la tabla `confirmaciones`.
- **Cómo se verificó:** Al trazar el diagrama de secuencia de la página 3 del caso y probar P07 tras P01, se detectó que tras aprobar el expediente la versión vigente ya había subido a `2`; si se evaluaba la versión primero, un reintento legítimo de la pestaña con `version = 1` y la misma `clave_envio` devolvía erróneamente `409 Conflict` en lugar de recuperar el comprobante original.
- **Qué se ajustó:** Se reordenó el flujo en `ServicioPermiso::confirmar()` para consultar `buscarClave($claveEnvio, true)` y verificar la huella SHA-256 **antes** de evaluar `permiso->version !== $versionEsperada`, cumpliendo exactamente la nota del diagrama de secuencia oficial.
