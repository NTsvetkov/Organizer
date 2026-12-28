<?php

namespace App\Service;

/**
 * Names a grid cell the way a spreadsheet does: column letter, then row number, e.g. "B3".
 */
final class GridAddress
{
    public static function format(int $row, int $column): string
    {
        return self::columnLetter($column) . $row;
    }

    public static function columnLetter(int $column): string
    {
        $letters = '';
        while ($column > 0) {
            --$column;
            $letters = chr(65 + $column % 26) . $letters;
            $column = intdiv($column, 26);
        }

        return $letters;
    }
}
