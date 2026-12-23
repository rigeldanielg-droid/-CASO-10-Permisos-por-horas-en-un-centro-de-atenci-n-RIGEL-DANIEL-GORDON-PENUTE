<?php
declare(strict_types=1);

return [
    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'dbname'   => 'caso10_permisos',
        'charset'  => 'utf8mb4',
        'usuario'  => 'root',
        'clave'    => '',
        // Usuario de solo lectura recomendado para VerificacionMySQLi
        'usuario_ro' => 'root',
        'clave_ro'   => '',
    ],
    // Fijar fecha/hora para pruebas reproducibles (null = reloj real del sistema)
    'reloj_fijo' => '2026-12-22 08:30:00',
    // Bandera exclusiva para prueba P06 (falla parcial controlada)
    'simular_falla_p06' => false,
];
