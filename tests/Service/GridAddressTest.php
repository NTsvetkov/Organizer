<?php

namespace App\Tests\Service;

use App\Service\GridAddress;
use PHPUnit\Framework\TestCase;

final class GridAddressTest extends TestCase
{
    public function testFormat(): void
    {
        self::assertSame('B3', GridAddress::format(3, 2));
        self::assertSame('Z1', GridAddress::format(1, 26));
        self::assertSame('AA1', GridAddress::format(1, 27));
    }
}
