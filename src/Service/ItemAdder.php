<?php

namespace App\Service;

use App\Entity\Item;
use App\Entity\Tray;
use App\Form\Type\NewItemsType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\FormInterface;

/**
 * Creates the things typed in a {@see NewItemsType} field.
 */
final class ItemAdder
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @return int Number of things added. The caller flushes.
     */
    public function add(FormInterface $newItems, ?Tray $tray): int
    {
        $names = NewItemsType::splitNames($newItems->get('names')->getData());
        foreach ($names as $name) {
            $item = (new Item())->setName($name)->setCategory($newItems->get('category')->getData());
            $tray?->addItem($item);
            $this->entityManager->persist($item);
        }

        return count($names);
    }
}
