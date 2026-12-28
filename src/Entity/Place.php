<?php

namespace App\Entity;

use App\Repository\PlaceRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Where organizers stand: a room, a cabinet in it, a shelf in the cabinet.
 */
#[ORM\Entity(repositoryClass: PlaceRepository::class)]
class Place
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $name = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Place $parent = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getParent(): ?self
    {
        return $this->parent;
    }

    public function setParent(?self $parent): self
    {
        $this->parent = $parent;

        return $this;
    }

    public function isInside(self $other): bool
    {
        for ($place = $this->parent; null !== $place; $place = $place->parent) {
            if ($place === $other) {
                return true;
            }
            if ($place === $this) {
                return false;
            }
        }

        return false;
    }

    public function getDepth(): int
    {
        return null === $this->parent ? 0 : $this->parent->getDepth() + 1;
    }

    public function getPath(): string
    {
        return (null === $this->parent ? '' : $this->parent->getPath() . ' › ') . $this->name;
    }

    #[Assert\Callback]
    public function validateParent(ExecutionContextInterface $context): void
    {
        if ($this->parent === $this || $this->parent?->isInside($this)) {
            $context->buildViolation('Мястото не може да е в самото себе си.')->atPath('parent')->addViolation();
        }
    }
}
