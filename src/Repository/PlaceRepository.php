<?php

namespace App\Repository;

use App\Entity\Place;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Place>
 */
class PlaceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Place::class);
    }

    /**
     * @return list<Place> Every place, each one followed by the places inside it.
     */
    public function findTree(): array
    {
        $children = [];
        foreach ($this->findBy([], ['name' => 'ASC']) as $place) {
            $children[$place->getParent()?->getId() ?? 0][] = $place;
        }

        $tree = [];
        $visit = static function (int $parentId) use (&$visit, &$tree, $children): void {
            foreach ($children[$parentId] ?? [] as $place) {
                $tree[] = $place;
                $visit($place->getId());
            }
        };
        $visit(0);

        return $tree;
    }
}
