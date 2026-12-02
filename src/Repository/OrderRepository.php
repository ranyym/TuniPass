<?php

namespace App\Repository;

use App\Entity\Order;
use App\Enum\CmdStatut;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Order>
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function getTotalRevenue(): float
    {
        $result = $this->createQueryBuilder('o')
            ->select('COALESCE(SUM(o.montantTotal), 0)')
            ->where('o.statut = :paye')
            ->setParameter('paye', CmdStatut::PAYE)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $result;
    }

    /**
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('o')
            ->select('o.statut AS statut, COUNT(o.id) AS total')
            ->groupBy('o.statut')
            ->getQuery()
            ->getArrayResult();

        $counts = [];
        foreach ($rows as $row) {
            $statut = $row['statut'] instanceof CmdStatut ? $row['statut']->value : (string) $row['statut'];
            $counts[$statut] = (int) $row['total'];
        }

        return $counts;
    }

    /**
     * @return list<array{mois: string, chiffreAffaires: float}>
     */
    public function getMonthlyRevenue(int $limit = 6): array
    {
        $orders = $this->createQueryBuilder('o')
            ->where('o.statut = :paye')
            ->setParameter('paye', CmdStatut::PAYE)
            ->orderBy('o.dateCommande', 'ASC')
            ->getQuery()
            ->getResult();

        $byMonth = [];
        foreach ($orders as $order) {
            $key = $order->getDateCommande()->format('Y-m');
            $byMonth[$key] = ($byMonth[$key] ?? 0.0) + (float) $order->getMontantTotal();
        }

        if (count($byMonth) > $limit) {
            $byMonth = array_slice($byMonth, -$limit, $limit, true);
        }

        $result = [];
        foreach ($byMonth as $month => $amount) {
            $result[] = [
                'mois' => $month,
                'chiffreAffaires' => round($amount, 2),
            ];
        }

        return $result;
    }
}
