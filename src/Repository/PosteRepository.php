<?php

namespace App\Repository;

use App\Entity\Poste;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Poste>
 */
class PosteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Poste::class);
    }

    /**
     * @return Poste[]
     */
    public function findByArchive(int $archive): array
    {
        return $this->createQueryBuilder('p')
            ->innerjoin('p.visibilitePostes', 'vp')
            ->andWhere('vp.archive = :archive')
            ->setParameter('archive', $archive)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Poste
     */
    public function findNonArchivedPostesByVisibiltyCode(string $code): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.visibilitePostes', 'vp')
            ->innerJoin('vp.visibilite', 'v')
            ->andWhere('vp.archive = 0')
            ->andWhere('v.code = :code')
            ->setParameter('code', $code)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Poste[]
     */
    public function findArchivesByVisibiliteKeyword(string $keyword): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.visibilitePostes', 'vp')
            ->innerJoin('vp.visibilite', 'v')
            ->andWhere('LOWER(v.libelle) LIKE :kw')
            ->andWhere('vp.archive = 1')
            ->setParameter('kw', '%' . mb_strtolower($keyword) . '%')
            ->orderBy('p.libelle', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Poste[]
     */
    public function findActifsByVisibiliteKeyword(string $keyword): array
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.visibilitePostes', 'vp')
            ->innerJoin('vp.visibilite', 'v')
            ->addSelect('vp', 'v')
            ->addSelect('COALESCE(vp.ordre, p.ordre, 999999) AS HIDDEN sortOrder')
            ->andWhere('LOWER(v.libelle) LIKE :kw')
            ->andWhere('vp.archive = 0 OR vp.archive IS NULL')
            ->setParameter('kw', '%' . mb_strtolower($keyword) . '%')
            ->orderBy('sortOrder', 'ASC')
            ->addOrderBy('p.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
