<?php

namespace App\Repository;

use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * @return list<array{nom: string, billetsVendus: int}>
     */
    public function getTicketsSoldByCategory(): array
    {
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('c.nom AS nom, COALESCE(SUM(tt.totalVendu), 0) AS billetsVendus')
            ->from(Category::class, 'c')
            ->leftJoin('c.events', 'e')
            ->leftJoin('e.typeTickets', 'tt')
            ->groupBy('c.id')
            ->orderBy('billetsVendus', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $r): array => [
            'nom' => (string) $r['nom'],
            'billetsVendus' => (int) $r['billetsVendus'],
        ], $rows);
    }
}
