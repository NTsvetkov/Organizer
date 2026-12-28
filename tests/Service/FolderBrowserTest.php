<?php

namespace App\Tests\Service;

use App\Service\FolderBrowser;
use PHPUnit\Framework\TestCase;

final class FolderBrowserTest extends TestCase
{
    public function testListsOnlyVisibleFolders(): void
    {
        $names = (new FolderBrowser())->list(dirname(__DIR__, 2));

        self::assertContains('src', $names);
        self::assertNotContains('composer.json', $names);
        self::assertNotContains('.git', $names);
        self::assertSame(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'src', array_search('src', $names, true));
    }

    public function testMissingFolderIsEmpty(): void
    {
        self::assertSame([], (new FolderBrowser())->list(__DIR__ . '/missing'));
    }

    public function testParentOfTheTopFolderIsTheListOfDrives(): void
    {
        $browser = new FolderBrowser();

        self::assertSame(dirname(__DIR__), $browser->parent(__DIR__));
        self::assertSame('', $browser->parent('/'));
        self::assertSame('', $browser->parent(''));
    }
}
