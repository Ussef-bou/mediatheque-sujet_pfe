<?php

namespace App\Repository;

use App\Entity\Adherent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<Adherent>
 */
class AdherentRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Adherent::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof Adherent) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    /**
     * @return Adherent[]
     */
    public function search(?string $query): array
    {
        $qb = $this->createQueryBuilder('a')
            ->orderBy('a.nom', 'ASC')
            ->addOrderBy('a.prenom', 'ASC');

        $trimmed = $query !== null ? trim($query) : '';
        if ($trimmed !== '') {
            $like = '%' . mb_strtolower($trimmed) . '%';
            $qb
                ->andWhere(
                    'LOWER(a.numero_adherent) LIKE :q OR LOWER(a.nom) LIKE :q OR LOWER(a.prenom) LIKE :q OR LOWER(a.email) LIKE :q'
                )
                ->setParameter('q', $like);
        }

        return $qb->getQuery()->getResult();
    }

    public function countActifs(): int
    {
        return (int) $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->andWhere('a.actif = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

//    /**
//     * @return Adherent[] Returns an array of Adherent objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('a.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Adherent
//    {
//        return $this->createQueryBuilder('a')
//            ->andWhere('a.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
