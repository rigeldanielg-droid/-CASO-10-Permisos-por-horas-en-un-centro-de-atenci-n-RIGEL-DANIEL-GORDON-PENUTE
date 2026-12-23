<?php
declare(strict_types=1);

namespace Caso10\Dominio;

enum Rol: string
{
    case ASESOR = 'ASESOR';
    case SUPERVISOR = 'SUPERVISOR';
    case AUDITORIA = 'AUDITORIA';
}
