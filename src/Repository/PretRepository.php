<?php

namespace App\Repository;

use App\Entity\Pret;
use App\Enum\StatutPret;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Pret>
 */
class PretRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Pret::class);
    }

    public function countActifs(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.statut = :statut')
            ->setParameter('statut', StatutPret::EN_COURS)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countEnRetard(?\DateTimeInterface $reference = null): int
    {
        $todayStart = \DateTimeImmutable::createFromInterface($reference ?? new \DateTimeImmutable('today'))
            ->setTime(0, 0, 0);

        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.statut = :statut')
            ->andWhere('p.date_fin_prevue < :today')
            ->setParameter('statut', StatutPret::EN_COURS)
            ->setParameter('today', $todayStart)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<int, array{id: int, titre: string, totalEmprunts: int}>
     */
    public function findTopOeuvresEmpruntees(int $limit = 5): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('o.id AS id, o.titre AS titre, COUNT(p.id) AS totalEmprunts')
            ->join('p.exemplaire', 'ex')
            ->join('ex.edition', 'ed')
            ->join('ed.oeuvre', 'o')
            ->groupBy('o.id, o.titre')
            ->orderBy('totalEmprunts', 'DESC')
            ->addOrderBy('o.titre', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'id' => (int) $row['id'],
            'titre' => (string) $row['titre'],
            'totalEmprunts' => (int) $row['totalEmprunts'],
        ], $rows);
    }

//    /**
//     * @return Pret[] Returns an array of Pret objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Pret
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
