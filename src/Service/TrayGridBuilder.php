<?php

namespace App\Service;

use App\Entity\Organizer;
use App\Entity\Tray;

final class TrayGridBuilder
{
    /**
     * @param iterable<Tray> $trays
     *
     * @return array{trayStarts: array<string, Tray>, occupiedCells: array<string, true>}
     */
    public function build(iterable $trays): array
    {
        $trayStarts = [];
        $occupiedCells = [];

        foreach ($trays as $tray) {
            $row = $tray->getRow();
            $column = $tray->getPillar();
            $rowSpan = $tray->getRowSpan();
            $columnSpan = $tray->getColumnSpan();

            if (null === $row || null === $column || null === $rowSpan || null === $columnSpan) {
                continue;
            }

            $trayStarts["$row:$column"] = $tray;
            for ($occupiedRow = $row; $occupiedRow < $row + $rowSpan; ++$occupiedRow) {
                for ($occupiedColumn = $column; $occupiedColumn < $column + $columnSpan; ++$occupiedColumn) {
                    $occupiedCells["$occupiedRow:$occupiedColumn"] = true;
                }
            }
        }

        return [
            'trayStarts' => $trayStarts,
            'occupiedCells' => $occupiedCells,
        ];
    }

    /**
     * Lists the places that still need work: drawers that are not finished, and empty cells (null).
     * The keys number the cells in reading order from 0.
     *
     * @param iterable<Tray>       $trays
     * @param callable(Tray): bool $isFinished
     *
     * @return array<int, Tray|null>
     */
    public function unfinishedCells(Organizer $organizer, iterable $trays, callable $isFinished): array
    {
        ['trayStarts' => $trayStarts, 'occupiedCells' => $occupiedCells] = $this->build($trays);

        $cells = [];
        $number = 0;
        for ($row = 1; $row <= $organizer->getNumRows(); ++$row) {
            for ($column = 1; $column <= $organizer->getNumColumns(); ++$column, ++$number) {
                $tray = $trayStarts["$row:$column"] ?? null;
                $isUnfinished = null === $tray
                    ? !isset($occupiedCells["$row:$column"])
                    : !$isFinished($tray);
                if ($isUnfinished) {
                    $cells[$number] = $tray;
                }
            }
        }

        return $cells;
    }

    /**
     * Finds the first empty cell after the given tray in reading order, starting over from A1 when needed.
     *
     * @param iterable<Tray> $trays
     *
     * @return array{row: int, column: int}|null
     */
    public function nextEmptyCell(Organizer $organizer, iterable $trays, Tray $after): ?array
    {
        $occupiedCells = $this->build($trays)['occupiedCells'];
        $columns = (int) $organizer->getNumColumns();
        $cellCount = (int) $organizer->getNumRows() * $columns;
        $start = ($after->getRow() - 1) * $columns + $after->getPillar();

        for ($offset = 0; $offset < $cellCount; ++$offset) {
            $cell = ($start + $offset) % $cellCount;
            $row = intdiv($cell, $columns) + 1;
            $column = $cell % $columns + 1;
            if (!isset($occupiedCells["$row:$column"])) {
                return ['row' => $row, 'column' => $column];
            }
        }

        return null;
    }
}
