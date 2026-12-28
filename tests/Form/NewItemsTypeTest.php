<?php

namespace App\Tests\Form;

use App\Form\Type\NewItemsType;
use PHPUnit\Framework\TestCase;

final class NewItemsTypeTest extends TestCase
{
    public function testOneThingPerLine(): void
    {
        self::assertSame(
            ['Отвертка PH2', 'Резистори 10k, 4.7k'],
            NewItemsType::splitNames("  Отвертка PH2\r\n\r\n   \nРезистори 10k, 4.7k "),
        );
        self::assertSame([], NewItemsType::splitNames(null));
    }
}
