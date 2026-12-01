<?php

namespace App\Enum;

enum StatutReservation: string
{
    case EN_ATTENTE = 'EN_ATTENTE';
    case SERVIE = 'SERVIE';
    case EXPIREE = 'EXPIREE';
    case ANNULEE = 'ANNULEE';
}
