<?php

namespace App\Repository;

use App\Entity\PropositionCorrection;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PropositionCorrection>
 */
class PropositionCorrectionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PropositionCorrection::class);
    }

    /**
     * @return array<int, array{statut: string, source: string, total: int|string}>
     */
    public function compterParStatutEtSource(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.statut AS statut, p.source AS source, COUNT(p.id) AS total')
            ->groupBy('p.statut, p.source')
            ->getQuery()
            ->getArrayResult();
    }
}
