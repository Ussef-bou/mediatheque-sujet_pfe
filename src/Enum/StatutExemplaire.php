<?php

namespace App\Enum;

enum StatutExemplaire: string
{
    case DISPONIBLE = 'DISPONIBLE';
    case EMPRUNTE = 'EMPRUNTE';
    case RESERVE = 'RESERVE';
    case EN_TRANSFERT = 'EN_TRANSFERT';
    case ENDOMMAGE = 'ENDOMMAGE';
    case PERDU = 'PERDU';
}
