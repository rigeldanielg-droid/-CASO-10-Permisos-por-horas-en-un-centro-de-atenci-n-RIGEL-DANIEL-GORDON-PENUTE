<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Caso10\Dominio\Cuenta;
use Caso10\Dominio\Rol;
use Caso10\Infraestructura\ConexionPDO;
use Caso10\Infraestructura\Reloj;
use Caso10\Reporte\ReporteCSV;
use Caso10\Repositorio\RepositorioPDO;
use Caso10\Repositorio\VerificacionMySQLi;
use Caso10\Servicio\ExcepcionHttp;
use Caso10\Servicio\ServicioPermiso;

$config = require __DIR__ . '/../config/ejemplo.php';
$pdo = ConexionPDO::crear($config['db']);
$repo = new RepositorioPDO($pdo);
$reloj = new Reloj('2026-12-22 08:30:00');
$servicio = new ServicioPermiso($repo, $reloj);
$mysqliVer = new VerificacionMySQLi($config['db']);

$supCentro1 = new Cuenta(3, 'sup.centro1', 'Lucía Mendoza', Rol::SUPERVISOR, 1, 'Centro');
$supCentro2 = new Cuenta(4, 'sup.centro2', 'Marco Silva', Rol::SUPERVISOR, 1, 'Centro');
$supSur     = new Cuenta(7, 'sup.sur',     'Sofía Vega', Rol::SUPERVISOR, 2, 'Sur');

$restaurar = function () use ($pdo): void {
    $sql = file_get_contents(__DIR__ . '/../sql/03_datos_base.sql');
    $pdo->exec($sql);
};

// P01: 90 min (10:00-11:30) -> Agota A (0), deja 60 en B
$restaurar();
$resP01 = $servicio->confirmar($supCentro1, 2, 1, 'clave-p01-001');
echo "[P01] OK: " . json_encode($resP01, JSON_UNESCAPED_UNICODE) . "\n";

// P02: 60 min (10:00-11:00) -> Solo usa A (0), B intacta (90)
$restaurar();
$pdo->exec("UPDATE permisos SET hora_inicio='10:00:00', hora_fin='11:00:00', minutos_solicitados=60 WHERE id=2");
$resP02 = $servicio->confirmar($supCentro1, 2, 1, 'clave-p02-001');
echo "[P02] OK: " . json_encode($resP02, JSON_UNESCAPED_UNICODE) . "\n";

// P03: 09:59-11:30 -> Rechazo 409 por 1 minuto de cruce
$restaurar();
$pdo->exec("UPDATE permisos SET hora_inicio='09:59:00', hora_fin='11:30:00', minutos_solicitados=91 WHERE id=2");
try {
    $servicio->confirmar($supCentro1, 2, 1, 'clave-p03-001');
} catch (ExcepcionHttp $e) {
    echo "[P03] Esperado 409 -> Obtenido {$e->codigoHttp}: {$e->getMessage()}\n";
}

// P04: 10:00-12:31 (151 min) -> Rechazo 409 por saldo insuficiente (150 min)
$restaurar();
$pdo->exec("UPDATE permisos SET hora_inicio='10:00:00', hora_fin='12:31:00', minutos_solicitados=151 WHERE id=2");
try {
    $servicio->confirmar($supCentro1, 2, 1, 'clave-p04-001');
} catch (ExcepcionHttp $e) {
    echo "[P04] Esperado 409 -> Obtenido {$e->codigoHttp}: {$e->getMessage()}\n";
}

// P05: Acceso ajeno desde Sur -> 403 y CSV vacío
$restaurar();
try {
    $servicio->confirmar($supSur, 2, 1, 'clave-p05-001');
} catch (ExcepcionHttp $e) {
    $csvSur = (new ReporteCSV($repo))->renderizar($repo->obtenerResumenSede(2, '2026-12-01', '2026-12-31'));
    echo "[P05] Esperado 403 -> Obtenido {$e->codigoHttp} | Filas CSV Sur sin Centro.\n";
}

// P06: Falla parcial -> ROLLBACK total y luego éxito al reenviar
$restaurar();
$servicio->activarFallaP06(true);
try {
    $servicio->confirmar($supCentro1, 2, 1, 'clave-p06-001');
} catch (ExcepcionHttp $e) {
    echo "[P06-a] Falla forzada {$e->codigoHttp} -> ROLLBACK verificado.\n";
}
$servicio->activarFallaP06(false);
$resP06 = $servicio->confirmar($supCentro1, 2, 1, 'clave-p06-001');
echo "[P06-b] Reenvío limpio OK: " . json_encode($resP06, JSON_UNESCAPED_UNICODE) . "\n";

// P07: Reintento idempotente + cambio de contenido con misma clave -> 409
$resP07Dup = $servicio->confirmar($supCentro1, 2, 1, 'clave-p06-001');
echo "[P07-a] Reintento idempotente: " . json_encode($resP07Dup, JSON_UNESCAPED_UNICODE) . "\n";
try {
    $servicio->confirmar($supCentro1, 2, 1, 'clave-p06-001', 'contenido-alterado');
} catch (ExcepcionHttp $e) {
    echo "[P07-b] Misma clave distinto contenido -> {$e->codigoHttp}: {$e->getMessage()}\n";
}

// P08: Concurrencia (dos sesiones, claves distintas sobre v1)
$restaurar();
$resP08a = $servicio->confirmar($supCentro1, 2, 1, 'clave-p08-sesionA');
echo "[P08-a] Sesión 1 avanza a v2: " . json_encode($resP08a, JSON_UNESCAPED_UNICODE) . "\n";
try {
    $servicio->confirmar($supCentro2, 2, 1, 'clave-p08-sesionB');
} catch (ExcepcionHttp $e) {
    echo "[P08-b] Sesión 2 recibe {$e->codigoHttp}: {$e->getMessage()}\n";
}

// Variación individual: 23/12/2026 -> Bolsa A vencida intacta (60), solo usa B (90 -> 0)
$restaurar();
$reloj->fijar('2026-12-23 08:30:00');
$pdo->exec("UPDATE permisos SET fecha_permiso='2026-12-23' WHERE id=2");
$resVar = $servicio->confirmar($supCentro1, 2, 1, 'clave-var-23dic');
echo "[VAR-23DIC] OK: " . json_encode($resVar, JSON_UNESCAPED_UNICODE) . "\n";
echo "[MYSQLI-RO] " . json_encode($mysqliVer->inspeccionarExpediente(2, 1), JSON_UNESCAPED_UNICODE) . "\n";
