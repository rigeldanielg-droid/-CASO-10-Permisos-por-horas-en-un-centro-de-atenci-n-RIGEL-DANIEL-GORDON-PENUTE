-- ============================================================================
-- CASO 10: Permisos por horas en un centro de atención
-- Estudiante: Rigel Daniel Gordon Puente
-- Motor: MySQL 8.0+ / InnoDB / utf8mb4
-- ============================================================================

DROP DATABASE IF EXISTS caso10_permisos;
CREATE DATABASE caso10_permisos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE caso10_permisos;

CREATE TABLE sedes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE cuentas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario VARCHAR(50) NOT NULL UNIQUE,
    nombre_completo VARCHAR(120) NOT NULL,
    clave_hash VARCHAR(255) NOT NULL,
    rol ENUM('ASESOR', 'SUPERVISOR', 'AUDITORIA') NOT NULL,
    sede_id INT NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_cuentas_sede FOREIGN KEY (sede_id) REFERENCES sedes(id)
) ENGINE=InnoDB;

CREATE TABLE bolsas_horas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cuenta_id INT NOT NULL,
    codigo VARCHAR(20) NOT NULL,
    minutos_iniciales INT NOT NULL,
    saldo_disponible INT NOT NULL,
    fecha_vencimiento DATE NOT NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bolsas_cuenta FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    CONSTRAINT uk_bolsa_cuenta_codigo UNIQUE (cuenta_id, codigo),
    CONSTRAINT chk_bolsa_saldo CHECK (saldo_disponible >= 0)
) ENGINE=InnoDB;

CREATE TABLE permisos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sede_id INT NOT NULL,
    solicitante_id INT NOT NULL,
    fecha_permiso DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    minutos_solicitados INT NOT NULL,
    estado ENUM('EN_REVISION', 'APROBADO', 'DEVUELTO', 'RECHAZADO') NOT NULL DEFAULT 'EN_REVISION',
    version INT NOT NULL DEFAULT 1,
    motivo_solicitud VARCHAR(255) NOT NULL,
    motivo_devolucion VARCHAR(255) NULL,
    rama_aplicada ENUM('RAMA_A_UNA_BOLSA', 'RAMA_B_COMBINAR_BOLSAS') NULL,
    aprobado_por INT NULL,
    aprobado_en DATETIME NULL,
    creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_permisos_sede FOREIGN KEY (sede_id) REFERENCES sedes(id),
    CONSTRAINT fk_permisos_solicitante FOREIGN KEY (solicitante_id) REFERENCES cuentas(id),
    CONSTRAINT fk_permisos_aprobador FOREIGN KEY (aprobado_por) REFERENCES cuentas(id),
    CONSTRAINT chk_permiso_horario CHECK (
        hora_inicio >= '08:00:00' AND hora_fin <= '18:00:00' AND hora_inicio < hora_fin
    ),
    CONSTRAINT chk_permiso_minutos CHECK (minutos_solicitados > 0),
    INDEX idx_permisos_sede_fecha_estado (sede_id, fecha_permiso, estado)
) ENGINE=InnoDB;

CREATE TABLE permiso_versiones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    permiso_id INT NOT NULL,
    version INT NOT NULL,
    fecha_permiso DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    minutos_solicitados INT NOT NULL,
    estado VARCHAR(20) NOT NULL,
    motivo VARCHAR(255) NULL,
    cuenta_id INT NOT NULL,
    registrado_en DATETIME NOT NULL,
    CONSTRAINT fk_pver_permiso FOREIGN KEY (permiso_id) REFERENCES permisos(id),
    CONSTRAINT fk_pver_cuenta FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    CONSTRAINT uk_permiso_version UNIQUE (permiso_id, version)
) ENGINE=InnoDB;

CREATE TABLE aplicaciones_bolsa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    permiso_id INT NOT NULL,
    bolsa_id INT NOT NULL,
    minutos_usados INT NOT NULL,
    creado_en DATETIME NOT NULL,
    CONSTRAINT fk_apl_permiso FOREIGN KEY (permiso_id) REFERENCES permisos(id),
    CONSTRAINT fk_apl_bolsa FOREIGN KEY (bolsa_id) REFERENCES bolsas_horas(id),
    CONSTRAINT uk_apl_permiso_bolsa UNIQUE (permiso_id, bolsa_id),
    CONSTRAINT chk_apl_minutos CHECK (minutos_usados > 0)
) ENGINE=InnoDB;

-- Tabla de idempotencia y control anti-duplicado a nivel de motor InnoDB
CREATE TABLE confirmaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    clave VARCHAR(100) NOT NULL,
    huella CHAR(64) NOT NULL,
    cuenta_id INT NOT NULL,
    permiso_id INT NOT NULL,
    version_aplicada INT NOT NULL,
    codigo_http SMALLINT NOT NULL DEFAULT 303,
    resultado_json JSON NOT NULL,
    creado_en DATETIME NOT NULL,
    CONSTRAINT fk_conf_cuenta FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    CONSTRAINT fk_conf_permiso FOREIGN KEY (permiso_id) REFERENCES permisos(id),
    -- Restricciones clave que impiden confirmaciones duplicadas incluso con 2 conexiones
    CONSTRAINT uk_confirmacion_clave UNIQUE (clave),
    CONSTRAINT uk_confirmacion_permiso_version UNIQUE (permiso_id, version_aplicada)
) ENGINE=InnoDB;

CREATE TABLE movimientos_control (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sede_id INT NOT NULL,
    permiso_id INT NOT NULL,
    cuenta_id INT NOT NULL,
    accion VARCHAR(50) NOT NULL,
    detalle VARCHAR(255) NOT NULL,
    fecha_evento DATETIME NOT NULL,
    CONSTRAINT fk_mov_sede FOREIGN KEY (sede_id) REFERENCES sedes(id),
    CONSTRAINT fk_mov_permiso FOREIGN KEY (permiso_id) REFERENCES permisos(id),
    CONSTRAINT fk_mov_cuenta FOREIGN KEY (cuenta_id) REFERENCES cuentas(id),
    INDEX idx_mov_permiso (permiso_id, fecha_evento)
) ENGINE=InnoDB;
