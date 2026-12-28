<?php

namespace App\Tests\Service;

use App\Service\LabelSheet;
use PHPUnit\Framework\TestCase;

final class LabelSheetTest extends TestCase
{
    public function testSkippedPositionsPushLabelsToTheNextPage(): void
    {
        $pages = LabelSheet::Large->paginate(['a', 'b', 'c'], 8);

        self::assertCount(2, $pages);
        self::assertSame([null, null, null, null, null, null, null, null, 'a', 'b'], $pages[0]);
        self::assertSame(['c'], $pages[1]);
    }

    public function testSkipNeverLeavesAWholePageEmpty(): void
    {
        self::assertSame('a', LabelSheet::Large->paginate(['a'], 500)[0][9]);
        self::assertSame(['a'], LabelSheet::Large->paginate(['a'], -3)[0]);
        self::assertSame([], LabelSheet::Large->paginate([], 5));
    }
}
