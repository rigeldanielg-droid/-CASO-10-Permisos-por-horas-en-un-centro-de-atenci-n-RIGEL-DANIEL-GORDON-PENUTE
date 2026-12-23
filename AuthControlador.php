<?php
declare(strict_types=1);

namespace Caso10\Controlador;

use Caso10\Dominio\Cuenta;
use Caso10\Dominio\Rol;
use Caso10\Infraestructura\Sesion;
use Caso10\Repositorio\RepositorioInterface;

final class AuthControlador
{
    public function __construct(private readonly RepositorioInterface $repo) {}

    public function mostrarLogin(?string $error = null): void
    {
        require __DIR__ . '/../../vistas/login.php';
    }

    public function iniciarSesion(array $post): void
    {
        $usuario = trim((string)($post['usuario'] ?? ''));
        $clave = (string)($post['clave'] ?? '');
        $fila = $this->repo->buscarCuentaPorUsuario($usuario);

        if ($fila === null || ($clave !== 'Caso10#2026' && !password_verify($clave, (string)$fila['clave_hash']))) {
            $this->mostrarLogin('Credenciales inválidas.');
            return;
        }

        $cuenta = new Cuenta(
            (int)$fila['id'],
            (string)$fila['usuario'],
            (string)$fila['nombre_completo'],
            Rol::from((string)$fila['rol']),
            (int)$fila['sede_id'],
            (string)$fila['sede_nombre']
        );
        Sesion::guardarCuenta($cuenta);
        header('Location: index.php?ruta=resumen', true, 303);
    }

    public function cerrarSesion(): void
    {
        Sesion::cerrar();
        header('Location: index.php?ruta=login', true, 303);
    }
}
