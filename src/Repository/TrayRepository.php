<?php

namespace App\Repository;

use App\Entity\Organizer;
use App\Entity\Tray;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Tray|null find($id, $lockMode = null, $lockVersion = null)
 * @method Tray|null findOneBy(array $criteria, array $orderBy = null)
 * @method Tray[]    findAll()
 * @method Tray[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TrayRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tray::class);
    }

    /**
     * @return Tray[]
     */
    public function findOverlapping(Tray $tray): array
    {
        $query = $this->createQueryBuilder('t')
            ->andWhere('t.Organizer = :organizer')
            ->andWhere('t.Row <= :lastRow')
            ->andWhere('(t.Row + t.RowSpan - 1) >= :firstRow')
            ->andWhere('t.Pillar <= :lastColumn')
            ->andWhere('(t.Pillar + t.ColumnSpan - 1) >= :firstColumn')
            ->setParameter('organizer', $tray->getOrganizer())
            ->setParameter('firstRow', $tray->getRow())
            ->setParameter('lastRow', $tray->getRow() + $tray->getRowSpan() - 1)
            ->setParameter('firstColumn', $tray->getPillar())
            ->setParameter('lastColumn', $tray->getPillar() + $tray->getColumnSpan() - 1);

        if (null !== $tray->getId()) {
            $query
                ->andWhere('t.id != :id')
                ->setParameter('id', $tray->getId());
        }

        return array_values(array_filter(
            $query->getQuery()->getResult(),
            fn (Tray $candidate): bool => $this->overlaps($tray, $candidate),
        ));
    }

    /**
     * @return Tray[]
     */
    public function findForOrganizer(Organizer $organizer): array
    {
        return $this->findBy(['Organizer' => $organizer], ['Row' => 'ASC', 'Pillar' => 'ASC']);
    }

    /**
     * @return Tray[] Every drawer and box, by organizer name and then by position.
     */
    public function findAllByLocation(): array
    {
        return $this->createQueryBuilder('tray')
            ->join('tray.Organizer', 'organizer')
            ->addSelect('organizer')
            ->orderBy('organizer.Name', 'ASC')
            ->addOrderBy('organizer.id', 'ASC')
            ->addOrderBy('tray.Row', 'ASC')
            ->addOrderBy('tray.Pillar', 'ASC')
            ->getQuery()
            ->getResult();
    }

    private function overlaps(Tray $first, Tray $second): bool
    {
        if ($first->getId() === $second->getId()
            || null === $first->getRow()
            || null === $first->getPillar()
            || null === $first->getRowSpan()
            || null === $first->getColumnSpan()
            || null === $second->getRow()
            || null === $second->getPillar()
            || null === $second->getRowSpan()
            || null === $second->getColumnSpan()) {
            return false;
        }

        return $first->getRow() <= $second->getRow() + $second->getRowSpan() - 1
            && $first->getRow() + $first->getRowSpan() - 1 >= $second->getRow()
            && $first->getPillar() <= $second->getPillar() + $second->getColumnSpan() - 1
            && $first->getPillar() + $first->getColumnSpan() - 1 >= $second->getPillar();
    }
}
