# Actividad 06 — Caso 10: Permisos por Horas en un Centro de Atención

- **Estudiante:** Rigel Daniel Gordon Puente
- **Institución / Curso:** IESTP Benjamín Franklin / Taller de Programación Web
- **Docente:** Ing. Fernando Leandro Flores Coayla
- **Fecha:** 22 de diciembre de 2026
- **Enlace Git:** `[Pegar aquí el enlace de tu repositorio Git tras subir la carpeta]`

## 1. Descripción general

Aplicación web en **PHP 8.1+ y MySQL 8.0+ (InnoDB)** que gestiona solicitudes de permiso por horas en dos sedes independientes (**Centro** y **Sur**). Implementa arquitectura en capas (Vistas, Controlador, Servicio y Repositorio PDO), autocarga PSR-4 mediante Composer, transacciones atómicas con bloqueo pesimista (`SELECT ... FOR UPDATE`), control de concurrencia optimista por versión (`version`), clave de idempotencia con huella SHA-256, procedimiento almacenado para resumen pantalla/CSV (`sp_resumen_minutos_sede`) y verificación de solo lectura con **MySQLi**.

## 2. Estructura del proyecto

```text
Gordon_Rigel_Actividad06_Caso10/
├── composer.json
├── composer.lock
├── config/ejemplo.php
├── diagramas/
│   ├── 01_casos_de_uso.{png,svg,mmd}
│   ├── 02_secuencia_cu03.{png,svg,mmd}
│   └── 03_clases.{png,svg,mmd}
├── imagenes/
│   └── centro_atencion_foto.jpg
├── public/
│   ├── index.php
│   ├── estilos.css
│   └── .htaccess
├── sql/
│   ├── 01_esquema.sql
│   ├── 02_procedimiento_resumen.sql
│   ├── 03_datos_base.sql
│   ├── 04_escenarios_pruebas.sql
│   └── 05_consulta_verificacion_readonly.sql
├── src/
│   ├── Controlador/
│   ├── Dominio/
│   ├── Infraestructura/
│   ├── Reporte/
│   ├── Repositorio/
│   └── Servicio/
├── vistas/
├── pruebas/
│   ├── ejecutar_pruebas.php
│   └── verificar_mysqli.php
├── LEEME.md
└── evidencias.md
```

## 3. Instalación reproducible

1. **Crear base de datos, tablas InnoDB, procedimiento y datos base:**
   ```bash
   mysql -u root -p < sql/01_esquema.sql
   mysql -u root -p < sql/02_procedimiento_resumen.sql
   mysql -u root -p < sql/03_datos_base.sql
   ```
2. **Configurar conexión local:**
   Copiar `config/ejemplo.php` a `config/local.php` y ajustar usuario/clave de MySQL.
3. **Generar autocarga PSR-4 con Composer:**
   ```bash
   composer dump-autoload -o
   ```
4. **Levantar servidor local PHP:**
   ```bash
   php -S 127.0.0.1:8080 -t public
   ```
5. **Ejecutar suite de pruebas P01–P08 y Variación individual:**
   ```bash
   php pruebas/ejecutar_pruebas.php
   php pruebas/verificar_mysqli.php
   ```

## 4. Cuentas de prueba (clave común: `Caso10#2026`)

| Usuario | Rol | Sede | Uso principal |
| :--- | :--- | :--- | :--- |
| `ana.centro` | ASESOR | Centro | Solicitante del expediente #2 (bolsas A=60, B=90) |
| `carlos.centro` | ASESOR | Centro | Permiso aprobado 09:00–10:00 el 22/12/2026 |
| `sup.centro1` | SUPERVISOR | Centro | Aprobación/devolución principal en Centro |
| `sup.centro2` | SUPERVISOR | Centro | Segunda sesión concurrente en P08 |
| `aud.centro` | AUDITORIA | Centro | Consulta de resumen HTML y exportación CSV |
| `sup.sur` | SUPERVISOR | Sur | Prueba de acceso ajeno P05 (HTTP 403) |
| `aud.sur` | AUDITORIA | Sur | Verificación de aislamiento de resumen/CSV en Sur |
