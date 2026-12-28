<?php

namespace App\Repository;

use App\Entity\Item;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Item>
 */
class ItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Item::class);
    }

    /**
     * @return Item[] Every thing with its category and location loaded, by name.
     */
    public function findAllWithLocation(): array
    {
        return $this->createQueryBuilder('item')
            ->leftJoin('item.category', 'category')
            ->leftJoin('item.tray', 'tray')
            ->leftJoin('tray.Organizer', 'organizer')
            ->addSelect('category', 'tray', 'organizer')
            ->orderBy('item.name', 'ASC')
            ->addOrderBy('item.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Item[]
     */
    public function findWithoutPlace(): array
    {
        return $this->findBy(['tray' => null], ['name' => 'ASC', 'id' => 'ASC']);
    }
}
