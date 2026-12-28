<?php

namespace App\Repository;

use App\Entity\Organizer;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Organizer|null find($id, $lockMode = null, $lockVersion = null)
 * @method Organizer|null findOneBy(array $criteria, array $orderBy = null)
 * @method Organizer[]    findAll()
 * @method Organizer[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OrganizerRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Organizer::class);
    }

    /**
     * @return Organizer[] Organizers with their trays and things loaded.
     */
    public function findAllWithTrays(): array
    {
        return $this->createQueryBuilder('organizer')
            ->leftJoin('organizer.trays', 'tray')
            ->leftJoin('tray.items', 'item')
            ->leftJoin('item.category', 'category')
            ->addSelect('tray', 'item', 'category')
            ->orderBy('organizer.id', 'ASC')
            ->addOrderBy('item.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, int> Number of organizers standing directly in each place, by place id.
     */
    public function countByPlace(): array
    {
        $rows = $this->createQueryBuilder('organizer')
            ->select('IDENTITY(organizer.place) AS place, COUNT(organizer.id) AS total')
            ->andWhere('organizer.place IS NOT NULL')
            ->groupBy('organizer.place')
            ->getQuery()
            ->getArrayResult();

        return array_map('intval', array_column($rows, 'total', 'place'));
    }
}
