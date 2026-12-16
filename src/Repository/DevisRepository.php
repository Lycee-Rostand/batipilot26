<?php

namespace App\Repository;

use App\Entity\Devis;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Devis>
 */
class DevisRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Devis::class);
    }

    /**
     * @return Devis[]
     */
    public function findByEtatCode(string $codeEtat): array
    {
        return $this->createQueryBuilder('d')
            ->innerJoin('d.etatDevis', 'e')
            ->leftJoin('d.maison', 'm')->addSelect('m')
            ->leftJoin('m.client', 'c')->addSelect('c')
            ->andWhere('e.nom = :code')
            ->setParameter('code', $codeEtat)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Devis[]
     */
    public function paginateByEtatCode(string $codeEtat, int $page, int $perPage = 5): Paginator
    {
        $qb = $this->createQueryBuilder('d')
            ->innerJoin('d.etatDevis', 'e')
            ->leftJoin('d.maison', 'm')->addSelect('m')
            ->leftJoin('m.client', 'c')->addSelect('c')
            ->leftJoin('d.devisModifs', 'dm')->addSelect('dm')
            ->andWhere('d.archive = 0')
            ->andWhere('e.nom = :code')
            ->setParameter('code', $codeEtat)
            ->orderBy('d.id', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        return new Paginator($qb, true);
    }

    public function paginateArchives(int $page, int $perPage = 10): Paginator
    {
        $qb = $this->createQueryBuilder('d')
            ->leftJoin('d.maison', 'm')->addSelect('m')
            ->leftJoin('m.client', 'c')->addSelect('c')
            ->leftJoin('d.devisModifs', 'dm')->addSelect('dm')
            ->andWhere('d.archive <> 0')
            ->orderBy('d.id', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        return new Paginator($qb, true);
    }

    /**
     * @return int
     */
    public function findMaxId(): int
    {
        $maxId = $this->createQueryBuilder('d')
            ->select('MAX(d.id)')
            ->getQuery()
            ->getSingleScalarResult();

        return $maxId ?? 0;
    }

//    /**
//     * @return Devis[] Returns an array of Devis objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('d.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Devis
//    {
//        return $this->createQueryBuilder('d')
//            ->andWhere('d.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
