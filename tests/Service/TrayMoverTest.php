<?php

namespace App\Tests\Service;

use App\Entity\Organizer;
use App\Entity\Tray;
use App\Service\TrayLayoutException;
use App\Service\TrayMover;
use PHPUnit\Framework\TestCase;

final class TrayMoverTest extends TestCase
{
    /**
     * A 3 x 4 organizer: "a" on A1, "b" on B1, "wide" on A2 and B2, "tall" on D1 to D3.
     *
     * @dataProvider moves
     *
     * @param array{int, int, int, int}  $target
     * @param array<string, string>|null $expected Changed drawers, or null when the move is refused
     */
    public function testMove(string $moved, array $target, ?array $expected): void
    {
        $trays = [
            'a' => $this->tray(1, 1),
            'b' => $this->tray(1, 2),
            'wide' => $this->tray(2, 1, 1, 2),
            'tall' => $this->tray(1, 4, 3, 1),
        ];
        $organizer = (new Organizer())->setNumRows(3)->setNumColumns(4);
        array_map($organizer->addTray(...), $trays);
        $before = array_map($this->describe(...), $trays);

        try {
            (new TrayMover())->move($organizer, $trays[$moved], ...$target);
            self::assertNotNull($expected, 'The move should be refused.');
        } catch (TrayLayoutException $exception) {
            self::assertNull($expected, $exception->getMessage());
        }

        self::assertSame([...$before, ...($expected ?? [])], array_map($this->describe(...), $trays));
    }

    /**
     * @return iterable<string, array{string, array{int, int, int, int}, array<string, string>|null}>
     */
    public static function moves(): iterable
    {
        yield 'free cell' => ['a', [3, 3, 1, 1], ['a' => 'C3 1x1']];
        yield 'swap of equal drawers' => ['a', [1, 2, 1, 1], ['a' => 'B1 1x1', 'b' => 'A1 1x1']];
        yield 'over its own old cells' => ['wide', [2, 2, 1, 2], ['wide' => 'B2 1x2']];
        yield 'two drawers in the way' => ['wide', [1, 1, 1, 2], null];
        yield 'swapped drawer does not fit' => ['a', [2, 1, 1, 1], null];
        yield 'resize into free cells' => ['b', [1, 2, 1, 2], ['b' => 'B1 1x2']];
        yield 'resize over a drawer' => ['a', [1, 1, 1, 2], null];
        yield 'outside' => ['a', [4, 1, 1, 1], null];
        yield 'zero size' => ['a', [1, 1, 0, 1], null];
    }

    private function tray(int $row, int $column, int $rowSpan = 1, int $columnSpan = 1): Tray
    {
        return (new Tray())->setRow($row)->setPillar($column)->setRowSpan($rowSpan)->setColumnSpan($columnSpan);
    }

    private function describe(Tray $tray): string
    {
        return sprintf('%s %dx%d', $tray->getAddress(), $tray->getRowSpan(), $tray->getColumnSpan());
    }
}
