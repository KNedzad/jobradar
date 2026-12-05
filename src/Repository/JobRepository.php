<?php

namespace App\Repository;

use App\Entity\Job;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Job> */
class JobRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Job::class);
    }

    /**
     * @param string[] $refnrs
     * @return string[] referenznummern that are already stored
     */
    public function findExistingRefnrs(array $refnrs): array
    {
        if ($refnrs === []) {
            return [];
        }

        $rows = $this->createQueryBuilder('j')
            ->select('j.refnr')
            ->where('j.refnr IN (:refnrs)')
            ->setParameter('refnrs', $refnrs)
            ->getQuery()
            ->getScalarResult();

        return array_column($rows, 'refnr');
    }

        /** @return Job[] */
    public function findUnnotified(int $limit = 100): array
    {
        return $this->createQueryBuilder('j')
            ->where('j.notifiedAt IS NULL')
            ->orderBy('j.publishedAt', 'DESC')
            ->addOrderBy('j.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}