<?php

namespace App\Repository;

use App\Entity\Event;
use App\Enum\EventStatut;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /**
     * @param array{q?: ?string, category?: ?int, ville?: ?string, date?: ?string, maxPrice?: ?float} $filters
     */
    public function createCatalogQueryBuilder(array $filters = []): QueryBuilder
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')->addSelect('c')
            ->leftJoin('e.venue', 'v')->addSelect('v')
            ->leftJoin('e.typeTickets', 'tt')->addSelect('tt')
            ->where('e.statut != :annule')
            ->setParameter('annule', EventStatut::ANNULE);

        if (!empty($filters['q'])) {
            $qb->andWhere('LOWER(e.titre) LIKE :q OR LOWER(e.description) LIKE :q OR LOWER(v.nom) LIKE :q')
                ->setParameter('q', '%' . mb_strtolower(trim((string) $filters['q'])) . '%');
        }

        if (!empty($filters['category'])) {
            $qb->andWhere('c.id = :categoryId')
                ->setParameter('categoryId', (int) $filters['category']);
        }

        if (!empty($filters['ville'])) {
            $qb->andWhere('v.ville = :ville')
                ->setParameter('ville', (string) $filters['ville']);
        }

        if (!empty($filters['date'])) {
            $date = \DateTimeImmutable::createFromFormat('Y-m-d', (string) $filters['date']);
            if ($date !== false) {
                $start = $date->setTime(0, 0, 0);
                $end = $date->setTime(23, 59, 59);
                $qb->andWhere('e.date BETWEEN :dateStart AND :dateEnd')
                    ->setParameter('dateStart', $start)
                    ->setParameter('dateEnd', $end);
            }
        }

        if (isset($filters['maxPrice']) && $filters['maxPrice'] !== '' && $filters['maxPrice'] !== null) {
            $qb->andWhere('EXISTS (SELECT 1 FROM App\Entity\TypeTicket tt2 WHERE tt2.event = e AND tt2.prix <= :maxPrice)')
                ->setParameter('maxPrice', (float) $filters['maxPrice']);
        }

        return $qb->orderBy('e.date', 'ASC');
    }

    /**
     * @return list<Event>
     */
    public function findAllWithRelations(): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')->addSelect('c')
            ->leftJoin('e.venue', 'v')->addSelect('v')
            ->leftJoin('e.typeTickets', 'tt')->addSelect('tt')
            ->orderBy('e.date', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
