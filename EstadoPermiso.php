<?php
declare(strict_types=1);

namespace Caso10\Dominio;

enum EstadoPermiso: string
{
    case EN_REVISION = 'EN_REVISION';
    case APROBADO = 'APROBADO';
    case DEVUELTO = 'DEVUELTO';
    case RECHAZADO = 'RECHAZADO';
}
