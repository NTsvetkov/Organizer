<?php

namespace App\Service;

use App\Entity\Tray;
use App\Repository\TrayRepository;
use Doctrine\DBAL\Connection;

final class TrayLayoutShifter
{
    public function __construct(
        private readonly Connection $connection,
        private readonly TrayRepository $trayRepository,
    ) {
    }

    /**
     * Makes room for a new single-row tray or an unchanged tray that becomes wider.
     *
     * @return int The number of trays shifted to the right.
     */
    public function shiftFollowingTraysRight(Tray $tray): int
    {
        $organizer = $tray->getOrganizer();
        if (null === $organizer
            || null === $tray->getRow()
            || null === $tray->getPillar()
            || null === $tray->getColumnSpan()
            || $tray->getRowSpan() !== 1) {
            return 0;
        }

        if (null !== $tray->getId()) {
            $storedPosition = $this->connection->fetchAssociative(
                'SELECT tray_row, tray_column, column_span FROM tray WHERE id = :id',
                ['id' => $tray->getId()],
            );

            if (false === $storedPosition
                || $tray->getRow() !== (int) $storedPosition['tray_row']
                || $tray->getPillar() !== (int) $storedPosition['tray_column']
                || $tray->getColumnSpan() <= (int) $storedPosition['column_span']) {
                return 0;
            }
        }

        $nextColumn = $tray->getPillar() + $tray->getColumnSpan();
        $moves = [];

        foreach ($this->trayRepository->findBy(['Organizer' => $organizer, 'Row' => $tray->getRow()], ['Pillar' => 'ASC']) as $followingTray) {
            if (null !== $tray->getId() && $followingTray->getId() === $tray->getId()) {
                continue;
            }

            if ($followingTray->getPillar() < $tray->getPillar()) {
                continue;
            }

            if ($followingTray->getRowSpan() !== 1) {
                return 0;
            }

            $newColumn = max($followingTray->getPillar(), $nextColumn);
            if ($newColumn + $followingTray->getColumnSpan() - 1 > $organizer->getNumColumns()) {
                throw new TrayLayoutException('Няма място вдясно, за да се преместят следващите чекмеджета.');
            }

            if ($newColumn !== $followingTray->getPillar()) {
                $moves[] = [$followingTray, $newColumn];
            }
            $nextColumn = $newColumn + $followingTray->getColumnSpan();
        }

        foreach ($moves as [$followingTray, $newColumn]) {
            $followingTray->setPillar($newColumn);
        }

        return count($moves);
    }
}
