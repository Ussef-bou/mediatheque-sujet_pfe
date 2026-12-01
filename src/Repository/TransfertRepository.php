<?php

namespace App\Repository;

use App\Entity\Exemplaire;
use App\Entity\Transfert;
use App\Enum\StatutTransfert;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Transfert>
 */
class TransfertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Transfert::class);
    }

    public function findActifByExemplaire(Exemplaire $exemplaire): ?Transfert
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.exemplaire = :exemplaire')
            ->andWhere('t.statut IN (:statuts)')
            ->setParameter('exemplaire', $exemplaire)
            ->setParameter('statuts', [StatutTransfert::DEMANDE, StatutTransfert::EXPEDIE])
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
