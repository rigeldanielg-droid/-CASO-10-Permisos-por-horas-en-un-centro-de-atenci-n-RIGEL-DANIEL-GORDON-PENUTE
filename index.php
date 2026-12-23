<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Caso10\Controlador\AuthControlador;
use Caso10\Controlador\PermisoControlador;
use Caso10\Controlador\ReporteControlador;
use Caso10\Infraestructura\ConexionPDO;
use Caso10\Infraestructura\Reloj;
use Caso10\Infraestructura\Sesion;
use Caso10\Repositorio\RepositorioPDO;
use Caso10\Servicio\ServicioPermiso;

$configFile = file_exists(__DIR__ . '/../config/local.php')
    ? __DIR__ . '/../config/local.php'
    : __DIR__ . '/../config/ejemplo.php';
$config = require $configFile;

$pdo = ConexionPDO::crear($config['db']);
$repo = new RepositorioPDO($pdo);
$reloj = new Reloj($config['reloj_fijo'] ?? null);
$servicio = new ServicioPermiso($repo, $reloj, (bool)($config['simular_falla_p06'] ?? false));

$authCtrl = new AuthControlador($repo);
$permCtrl = new PermisoControlador($servicio, $repo);
$repCtrl  = new ReporteControlador($repo);

$ruta = (string)($_GET['ruta'] ?? 'resumen');
$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($ruta === 'login') {
    $metodo === 'POST' ? $authCtrl->iniciarSesion($_POST) : $authCtrl->mostrarLogin();
    exit;
}
if ($ruta === 'logout' && $metodo === 'POST') {
    $authCtrl->cerrarSesion();
    exit;
}

$cuenta = Sesion::cuentaActual();
if ($cuenta === null) {
    header('Location: index.php?ruta=login', true, 303);
    exit;
}

// Regla de implementación: GET solo consulta, POST modifica
match (true) {
    $ruta === 'resumen' && $metodo === 'GET' => $repCtrl->mostrarResumen($cuenta, $_GET),
    $ruta === 'csv' && $metodo === 'GET' => $repCtrl->exportarCSV($cuenta, $_GET),
    $ruta === 'expediente' && $metodo === 'GET' => $permCtrl->verExpediente($cuenta, (int)($_GET['id'] ?? 0)),
    $ruta === 'aprobar' && $metodo === 'POST' => $permCtrl->confirmar($cuenta, $_POST),
    $ruta === 'devolver' && $metodo === 'POST' => $permCtrl->devolver($cuenta, $_POST),
    $ruta === 'enviar' && $metodo === 'POST' => $permCtrl->enviar($cuenta, $_POST),
    default => (function (): void {
        http_response_code(405);
        echo 'Método no permitido o ruta inválida.';
    })(),
};
