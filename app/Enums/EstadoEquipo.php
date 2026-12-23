<?php

namespace App\Enums;

enum EstadoEquipo: string
{
    case OPERATIVO = 'operativo';
    case EN_MANTENCION = 'en_mantencion';
    case FUERA_DE_SERVICIO = 'fuera_de_servicio';
}
