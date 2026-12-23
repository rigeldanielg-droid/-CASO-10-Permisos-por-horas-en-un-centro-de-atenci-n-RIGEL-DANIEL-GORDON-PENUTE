<?php
declare(strict_types=1);

namespace Caso10\Controlador;

use Caso10\Dominio\Cuenta;
use Caso10\Repositorio\RepositorioInterface;
use Caso10\Servicio\ExcepcionHttp;
use Caso10\Servicio\ServicioPermiso;

final class PermisoControlador
{
    public function __construct(
        private readonly ServicioPermiso $servicio,
        private readonly RepositorioInterface $repo
    ) {}

    public function verExpediente(Cuenta $cuenta, int $permisoId): void
    {
        $permiso = $this->repo->obtenerPermiso($permisoId);
        if ($permiso === null) {
            http_response_code(404);
            $mensaje = 'Expediente no encontrado.';
            require __DIR__ . '/../../vistas/error.php';
            return;
        }
        try {
            $this->servicio->validarAlcance($cuenta, $permiso, 'CONSULTAR');
        } catch (ExcepcionHttp $e) {
            http_response_code($e->codigoHttp);
            $mensaje = $e->getMessage();
            require __DIR__ . '/../../vistas/error.php';
            return;
        }

        $historial = $this->repo->obtenerHistorial($permisoId);
        $aplicaciones = $this->repo->obtenerAplicaciones($permisoId);
        $claveSugerida = bin2hex(random_bytes(16));
        require __DIR__ . '/../../vistas/expediente.php';
    }

    public function confirmar(Cuenta $cuenta, array $post): void
    {
        $permisoId = (int)($post['permiso_id'] ?? 0);
        $version = (int)($post['version'] ?? 0);
        $clave = (string)($post['clave_envio'] ?? '');
        try {
            $this->servicio->confirmar($cuenta, $permisoId, $version, $clave);
            header("Location: index.php?ruta=expediente&id={$permisoId}&ok=1", true, 303);
        } catch (ExcepcionHttp $e) {
            http_response_code($e->codigoHttp);
            $mensaje = $e->getMessage();
            require __DIR__ . '/../../vistas/error.php';
        }
    }

    public function devolver(Cuenta $cuenta, array $post): void
    {
        $permisoId = (int)($post['permiso_id'] ?? 0);
        $version = (int)($post['version'] ?? 0);
        $motivo = (string)($post['motivo_devolucion'] ?? '');
        try {
            $this->servicio->devolver($cuenta, $permisoId, $version, $motivo);
            header("Location: index.php?ruta=expediente&id={$permisoId}&devuelto=1", true, 303);
        } catch (ExcepcionHttp $e) {
            http_response_code($e->codigoHttp);
            $mensaje = $e->getMessage();
            require __DIR__ . '/../../vistas/error.php';
        }
    }

    public function enviar(Cuenta $cuenta, array $post): void
    {
        try {
            $id = $this->servicio->enviarSolicitud(
                $cuenta,
                !empty($post['permiso_id']) ? (int)$post['permiso_id'] : null,
                (string)($post['fecha_permiso'] ?? ''),
                (string)($post['hora_inicio'] ?? ''),
                (string)($post['hora_fin'] ?? ''),
                (string)($post['motivo_solicitud'] ?? '')
            );
            header("Location: index.php?ruta=expediente&id={$id}", true, 303);
        } catch (ExcepcionHttp $e) {
            http_response_code($e->codigoHttp);
            $mensaje = $e->getMessage();
            require __DIR__ . '/../../vistas/error.php';
        }
    }
}
