<?php

namespace App\Tests\Service;

use App\Entity\Organizer;
use App\Entity\Tray;
use App\Service\TrayGridBuilder;
use PHPUnit\Framework\TestCase;

final class TrayGridBuilderTest extends TestCase
{
    public function testNextEmptyCellSkipsOccupiedCells(): void
    {
        $saved = $this->tray(1, 1);
        $trays = [$saved, $this->tray(1, 2, 2, 1)];

        self::assertSame(['row' => 1, 'column' => 3], (new TrayGridBuilder())->nextEmptyCell($this->organizer(), $trays, $saved));
    }

    public function testNextEmptyCellContinuesOnTheNextRow(): void
    {
        $saved = $this->tray(1, 3);
        $trays = [$saved, $this->tray(2, 1)];

        self::assertSame(['row' => 2, 'column' => 2], (new TrayGridBuilder())->nextEmptyCell($this->organizer(), $trays, $saved));
    }

    public function testNextEmptyCellStartsOverFromTheTop(): void
    {
        $saved = $this->tray(2, 3);

        self::assertSame(['row' => 1, 'column' => 1], (new TrayGridBuilder())->nextEmptyCell($this->organizer(), [$saved], $saved));
    }

    public function testFullOrganizerHasNoEmptyCell(): void
    {
        $saved = $this->tray(1, 1, 2, 3);

        self::assertNull((new TrayGridBuilder())->nextEmptyCell($this->organizer(), [$saved], $saved));
    }

    public function testUnfinishedCellsAreEmptyCellsAndUnfinishedTrays(): void
    {
        $blank = $this->tray(1, 1);
        $described = $this->tray(1, 2, 2, 1)->setContent('Кабели');

        self::assertSame(
            [0 => $blank, 2 => null, 3 => null, 5 => null],
            (new TrayGridBuilder())->unfinishedCells(
                $this->organizer(),
                [$described, $blank],
                static fn (Tray $tray): bool => null !== $tray->getContent(),
            ),
        );
    }

    private function organizer(): Organizer
    {
        return (new Organizer())->setNumRows(2)->setNumColumns(3);
    }

    private function tray(int $row, int $column, int $rowSpan = 1, int $columnSpan = 1): Tray
    {
        return (new Tray())->setRow($row)->setPillar($column)->setRowSpan($rowSpan)->setColumnSpan($columnSpan);
    }
}
