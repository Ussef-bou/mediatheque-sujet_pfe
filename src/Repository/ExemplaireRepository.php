<?php

namespace App\Repository;

use App\Entity\Exemplaire;
use App\Enum\EtatExemplaire;
use App\Enum\StatutExemplaire;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Exemplaire>
 */
class ExemplaireRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Exemplaire::class);
    }

    /**
     * Calcule en une requête le nombre d'exemplaires réellement disponibles (hors ABIME/PERDU) par œuvre.
     *
     * @param int[] $oeuvreIds
     * @return array<int, int>
     */
    public function countDisponiblesByOeuvreIds(array $oeuvreIds): array
    {
        if ($oeuvreIds === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('ex')
            ->select('IDENTITY(ed.oeuvre) AS oeuvreId, COUNT(ex.id) AS total')
            ->join('ex.edition', 'ed')
            ->andWhere('ed.oeuvre IN (:ids)')
            ->andWhere('ex.statut = :dispo')
            ->andWhere('ex.etat NOT IN (:exclus)')
            ->setParameter('ids', $oeuvreIds)
            ->setParameter('dispo', StatutExemplaire::DISPONIBLE)
            ->setParameter('exclus', [EtatExemplaire::ABIME, EtatExemplaire::PERDU])
            ->groupBy('ed.oeuvre')
            ->getQuery()
            ->getArrayResult();

        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['oeuvreId']] = (int) $row['total'];
        }

        return $result;
    }

    public function countTotal(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function countDisponibles(): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->andWhere('e.statut = :dispo')
            ->andWhere('e.etat NOT IN (:exclus)')
            ->setParameter('dispo', StatutExemplaire::DISPONIBLE)
            ->setParameter('exclus', [EtatExemplaire::ABIME, EtatExemplaire::PERDU])
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return array<int, array{site: string, total: int}>
     */
    public function countRepartitionParSite(): array
    {
        $rows = $this->createQueryBuilder('e')
            ->select('e.site AS site, COUNT(e.id) AS total')
            ->groupBy('e.site')
            ->orderBy('e.site', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'site' => $row['site'] instanceof \BackedEnum ? $row['site']->value : (string) $row['site'],
            'total' => (int) $row['total'],
        ], $rows);
    }

//    /**
//     * @return Exemplaire[] Returns an array of Exemplaire objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('e.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Exemplaire
//    {
//        return $this->createQueryBuilder('e')
//            ->andWhere('e.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
