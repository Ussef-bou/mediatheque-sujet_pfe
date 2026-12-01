<?php

namespace App\Repository;

use App\Entity\HistoriqueEtatExemplaire;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<HistoriqueEtatExemplaire>
 */
class HistoriqueEtatExemplaireRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, HistoriqueEtatExemplaire::class);
    }
}
