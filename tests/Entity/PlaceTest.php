<?php

namespace App\Tests\Entity;

use App\Entity\Place;
use PHPUnit\Framework\TestCase;

final class PlaceTest extends TestCase
{
    public function testPathAndNesting(): void
    {
        $garage = (new Place())->setName('Гараж');
        $cabinet = (new Place())->setName('Син шкаф')->setParent($garage);
        $shelf = (new Place())->setName('Горен рафт')->setParent($cabinet);

        self::assertSame('Гараж › Син шкаф › Горен рафт', $shelf->getPath());
        self::assertSame(2, $shelf->getDepth());
        self::assertTrue($shelf->isInside($garage));
        self::assertFalse($garage->isInside($shelf));
        self::assertFalse($garage->isInside($garage));
    }
}
