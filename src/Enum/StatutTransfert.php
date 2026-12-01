<?php

namespace App\Enum;

enum StatutTransfert: string
{
    case DEMANDE = 'DEMANDE';
    case EXPEDIE = 'EXPEDIE';
    case RECU = 'RECU';
    case ANNULE = 'ANNULE';
}
