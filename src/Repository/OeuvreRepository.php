<?php

namespace App\Repository;

use App\Entity\Oeuvre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Oeuvre>
 */
class OeuvreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Oeuvre::class);
    }

    /**
     * Recherche paginée des œuvres par titre, nom/prénom d'auteur ou ISBN d'édition.
     *
     * @return Paginator<Oeuvre>
     */
    public function searchPaginated(?string $query, int $page = 1, int $limit = 10): Paginator
    {
        $page = max(1, $page);
        $limit = max(1, $limit);

        $qb = $this->createQueryBuilder('o')
            ->distinct()
            ->leftJoin('o.auteurs', 'a')
            ->leftJoin('o.editions', 'e')
            ->orderBy('o.titre', 'ASC')
            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit);

        $trimmed = $query !== null ? trim($query) : '';
        if ($trimmed !== '') {
            $like = '%' . mb_strtolower($trimmed) . '%';
            $qb
                ->andWhere(
                    'LOWER(o.titre) LIKE :q OR LOWER(a.nom) LIKE :q OR LOWER(a.prenom) LIKE :q OR LOWER(e.isbn) LIKE :q'
                )
                ->setParameter('q', $like);
        }

        return new Paginator($qb->getQuery(), true);
    }

    /**
     * Retourne les œuvres n'ayant jamais fait l'objet d'aucun emprunt.
     *
     * @return Oeuvre[]
     */
    public function findOeuvresJamaisEmpruntees(int $limit = 10): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere(
                'NOT EXISTS (SELECT p.id FROM App\Entity\Pret p JOIN p.exemplaire ex JOIN ex.edition ed WHERE ed.oeuvre = o)'
            )
            ->orderBy('o.titre', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return Oeuvre[] Returns an array of Oeuvre objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('o.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Oeuvre
//    {
//        return $this->createQueryBuilder('o')
//            ->andWhere('o.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
