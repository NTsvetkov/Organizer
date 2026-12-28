<?php

namespace App\Service;

use App\Entity\Item;
use App\Entity\Organizer;
use App\Entity\Tray;

/**
 * Finds trays and things that contain every word of a query, in any order.
 */
final class InventorySearch
{
    /**
     * Cyrillic capitals that look exactly like Latin ones, so "М3" and "M3" are the same text to a person.
     */
    private const LOOKALIKES = [
        'А' => 'A', 'В' => 'B', 'Е' => 'E', 'К' => 'K', 'М' => 'M', 'Н' => 'H',
        'О' => 'O', 'Р' => 'P', 'С' => 'C', 'Т' => 'T', 'У' => 'Y', 'Х' => 'X',
    ];

    /**
     * @param iterable<Organizer> $organizers
     *
     * @return list<array{organizer: Organizer, matchingTrayIds: list<int>}>
     */
    public function search(string $query, iterable $organizers): array
    {
        $words = $this->words($query);
        if ([] === $words) {
            return [];
        }

        $results = [];
        foreach ($organizers as $organizer) {
            $name = $this->normalize($organizer->getPlace()?->getPath() . ' ' . $organizer->getName());
            $matchingTrayIds = [];

            foreach ($organizer->getTrays() as $tray) {
                if ($this->containsAll($name . ' ' . $this->trayText($tray), $words)) {
                    $matchingTrayIds[] = $tray->getId();
                }
            }

            if ([] !== $matchingTrayIds || $this->containsAll($name, $words)) {
                $results[] = ['organizer' => $organizer, 'matchingTrayIds' => $matchingTrayIds];
            }
        }

        usort($results, static fn (array $a, array $b): int => strcmp(
            mb_strtolower((string) $a['organizer']->getName()),
            mb_strtolower((string) $b['organizer']->getName()),
        ));

        return $results;
    }

    /**
     * @param iterable<Item> $items
     *
     * @return list<Item>
     */
    public function searchItems(string $query, iterable $items): array
    {
        $words = $this->words($query);
        $found = [];
        foreach ([] === $words ? [] : $items as $item) {
            if ($this->containsAll($this->itemText($item), $words)) {
                $found[] = $item;
            }
        }

        return $found;
    }

    /**
     * @return list<string>
     */
    private function words(string $query): array
    {
        return preg_split('/[\s,;]+/u', $this->normalize($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private function trayText(Tray $tray): string
    {
        $texts = [$this->normalize((string) $tray->getContent())];
        foreach ($tray->getItems() as $item) {
            $texts[] = $this->itemText($item);
        }

        return implode(' ', $texts);
    }

    private function itemText(Item $item): string
    {
        return $this->normalize($item->getName() . ' ' . $item->getCategory()?->getName());
    }

    /**
     * @param list<string> $words
     */
    private function containsAll(string $text, array $words): bool
    {
        foreach ($words as $word) {
            if (!str_contains($text, $word)) {
                return false;
            }
        }

        return true;
    }

    private function normalize(string $text): string
    {
        return strtr(mb_strtoupper($text), self::LOOKALIKES);
    }
}
