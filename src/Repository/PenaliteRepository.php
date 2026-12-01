<?php

namespace App\Repository;

use App\Entity\Adherent;
use App\Entity\Penalite;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Penalite>
 */
class PenaliteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Penalite::class);
    }

    /**
     * @return Penalite[]
     */
    public function findByAdherent(Adherent $adherent): array
    {
        return $this->findBy(['adherent' => $adherent], ['date_creation' => 'DESC']);
    }
}
