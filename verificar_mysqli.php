<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use Caso10\Repositorio\VerificacionMySQLi;

$config = require __DIR__ . '/../config/ejemplo.php';
$verificador = new VerificacionMySQLi($config['db']);
$datos = $verificador->inspeccionarExpediente(2, 1);

echo "=== VERIFICACIÓN MYSQLI DE SOLO LECTURA ===\n";
echo json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
