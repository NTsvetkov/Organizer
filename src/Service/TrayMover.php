<?php

namespace App\Service;

use App\Entity\Organizer;
use App\Entity\Tray;

/**
 * Moves or resizes a drawer inside its organizer. A drawer dropped on another one trades places with it.
 */
final class TrayMover
{
    /**
     * @throws TrayLayoutException when the drawer does not fit. Nothing is changed then.
     */
    public function move(Organizer $organizer, Tray $tray, int $row, int $column, int $rowSpan, int $columnSpan): void
    {
        $target = [$row, $column, $rowSpan, $columnSpan];
        if (!$this->isInside($organizer, $target)) {
            throw new TrayLayoutException('Чекмеджето трябва да е изцяло в рамките на органайзъра.');
        }

        $others = array_filter(
            $organizer->getTrays()->toArray(),
            static fn (Tray $other): bool => $other !== $tray && null !== $other->getRow() && null !== $other->getPillar(),
        );
        $covered = array_values(array_filter($others, fn (Tray $other): bool => $this->overlap($target, $this->area($other))));

        if ([] !== $covered) {
            $isResized = $rowSpan !== $tray->getRowSpan() || $columnSpan !== $tray->getColumnSpan();
            if ($isResized || count($covered) > 1) {
                throw new TrayLayoutException('Там няма достатъчно свободно място.');
            }

            [$swapped] = $covered;
            $freed = [(int) $tray->getRow(), (int) $tray->getPillar(), (int) $swapped->getRowSpan(), (int) $swapped->getColumnSpan()];
            $fits = $this->isInside($organizer, $freed) && !$this->overlap($freed, $target);
            foreach ($others as $other) {
                $fits = $fits && ($other === $swapped || !$this->overlap($freed, $this->area($other)));
            }
            if (!$fits) {
                throw new TrayLayoutException('Двете чекмеджета не могат да си разменят местата, защото са с различен размер.');
            }

            $swapped->setRow($freed[0])->setPillar($freed[1]);
        }

        $tray->setRow($row)->setPillar($column)->setRowSpan($rowSpan)->setColumnSpan($columnSpan);
    }

    /**
     * @return array{int, int, int, int} Row, column, row span and column span
     */
    private function area(Tray $tray): array
    {
        return [(int) $tray->getRow(), (int) $tray->getPillar(), (int) $tray->getRowSpan(), (int) $tray->getColumnSpan()];
    }

    /**
     * @param array{int, int, int, int} $area
     */
    private function isInside(Organizer $organizer, array $area): bool
    {
        [$row, $column, $rowSpan, $columnSpan] = $area;

        return $row >= 1 && $column >= 1 && $rowSpan >= 1 && $columnSpan >= 1
            && $row + $rowSpan - 1 <= $organizer->getNumRows()
            && $column + $columnSpan - 1 <= $organizer->getNumColumns();
    }

    /**
     * @param array{int, int, int, int} $a
     * @param array{int, int, int, int} $b
     */
    private function overlap(array $a, array $b): bool
    {
        return $a[0] < $b[0] + $b[2] && $b[0] < $a[0] + $a[2]
            && $a[1] < $b[1] + $b[3] && $b[1] < $a[1] + $a[3];
    }
}
