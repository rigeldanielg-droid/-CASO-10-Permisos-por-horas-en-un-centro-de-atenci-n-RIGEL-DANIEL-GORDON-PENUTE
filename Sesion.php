<?php
declare(strict_types=1);

namespace Caso10\Infraestructura;

use Caso10\Dominio\Cuenta;
use Caso10\Dominio\Rol;

final class Sesion
{
    public static function iniciar(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start([
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
            ]);
        }
    }

    public static function guardarCuenta(Cuenta $cuenta): void
    {
        self::iniciar();
        session_regenerate_id(true);
        $_SESSION['cuenta'] = [
            'id' => $cuenta->id,
            'usuario' => $cuenta->usuario,
            'nombre_completo' => $cuenta->nombreCompleto,
            'rol' => $cuenta->rol->value,
            'sede_id' => $cuenta->sedeId,
            'sede_nombre' => $cuenta->sedeNombre,
        ];
    }

    public static function cuentaActual(): ?Cuenta
    {
        self::iniciar();
        if (empty($_SESSION['cuenta'])) {
            return null;
        }
        $c = $_SESSION['cuenta'];
        return new Cuenta(
            (int)$c['id'],
            (string)$c['usuario'],
            (string)$c['nombre_completo'],
            Rol::from((string)$c['rol']),
            (int)$c['sede_id'],
            (string)($c['sede_nombre'] ?? '')
        );
    }

    public static function cerrar(): void
    {
        self::iniciar();
        $_SESSION = [];
        session_destroy();
    }
}
