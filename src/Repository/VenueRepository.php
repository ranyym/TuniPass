<?php

namespace App\Repository;

use App\Entity\Venue;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Venue>
 */
class VenueRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Venue::class);
    }

    /**
     * @return list<string>
     */
    public function findDistinctCities(): array
    {
        $rows = $this->createQueryBuilder('v')
            ->select('DISTINCT v.ville')
            ->orderBy('v.ville', 'ASC')
            ->getQuery()
            ->getScalarResult();

        return array_column($rows, 'ville');
    }
}
