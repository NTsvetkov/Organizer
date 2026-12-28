<?php

namespace App\Tests\Service;

use App\Entity\Category;
use App\Entity\Item;
use App\Entity\Organizer;
use App\Entity\Place;
use App\Entity\Tray;
use App\Service\InventorySearch;
use PHPUnit\Framework\TestCase;

final class InventorySearchTest extends TestCase
{
    /**
     * @dataProvider queries
     *
     * @param list<string> $expected
     */
    public function testSearch(string $query, array $expected): void
    {
        $organizers = [
            $this->organizer('Шкафче електроника', ['Резистори 10k, 4.7k, 220 ома', 'ESP32 DevKit', null]),
            $this->organizer('Кутия винтове', ['Винтове М3x10', 'M3 гайки']),
            $this->organizer('Празна кутия', []),
            (new Organizer())->setName('Зимни дрехи')->setContainer(true)->setContent('Ръкавици, шапки')->setPlace(
                (new Place())->setName('Син шкаф')->setParent((new Place())->setName('Гараж')),
            ),
        ];

        $organizers[0]->getTrays()->first()->addItem(
            (new Item())->setName('Потенциометър')->setCategory((new Category())->setName('Крепежи')),
        );

        $found = array_map(
            static fn (array $result): string => $result['organizer']->getName() . ':' . count($result['matchingTrayIds']),
            (new InventorySearch())->search($query, $organizers),
        );

        self::assertSame($expected, $found);
    }

    public function testSearchItems(): void
    {
        $cable = (new Item())->setName('HDMI 2 м')->setCategory((new Category())->setName('Кабели'));
        $lamp = (new Item())->setName('Лампа E27');
        $search = new InventorySearch();

        self::assertSame([$cable], $search->searchItems('кабели hdmi', [$cable, $lamp]));
        self::assertSame([$lamp], $search->searchItems('Е27', [$cable, $lamp]));
        self::assertSame([], $search->searchItems('', [$cable, $lamp]));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function queries(): iterable
    {
        yield 'words in any order' => ['4.7k резистори', ['Шкафче електроника:1']];
        yield 'latin query finds cyrillic text' => ['m3', ['Кутия винтове:2']];
        yield 'cyrillic query finds latin text' => ['м3', ['Кутия винтове:2']];
        yield 'word from the organizer name' => ['електроника esp32', ['Шкафче електроника:1']];
        yield 'organizer without trays' => ['празна', ['Празна кутия:0']];
        yield 'every word must match' => ['резистори гайки', []];
        yield 'content of a box' => ['ръкавици', ['Зимни дрехи:1']];
        yield 'place and content together' => ['гараж шапки', ['Зимни дрехи:1']];
        yield 'thing in a drawer' => ['потенциометър', ['Шкафче електроника:1']];
        yield 'category of a thing' => ['крепежи', ['Шкафче електроника:1']];
        yield 'percent sign is plain text' => ['%', []];
        yield 'empty query' => ['  ', []];
    }

    /**
     * @param list<?string> $contents
     */
    private function organizer(string $name, array $contents): Organizer
    {
        $organizer = (new Organizer())->setName($name);
        foreach ($contents as $content) {
            $organizer->addTray((new Tray())->setContent($content));
        }

        return $organizer;
    }
}
