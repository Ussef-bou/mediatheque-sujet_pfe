<?php

namespace App\Enum;

enum EtatExemplaire: string
{
    case NEUF = 'NEUF';
    case BON = 'BON';
    case ABIME = 'ABIME';
    case PERDU = 'PERDU';
}
