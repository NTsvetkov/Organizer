<?php

namespace App\Entity;

use App\Repository\OrganizerRepository;
use App\Validator\OrganizerSize;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OrganizerRepository::class)]
#[OrganizerSize]
class Organizer
{
    public const MAX_SIZE = 100;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'organizers')]
    private $User;

    #[ORM\Column(type: 'string', length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private $Name;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank]
    #[Assert\Range(min: 1, max: self::MAX_SIZE)]
    private $numRows;

    #[ORM\Column(type: 'integer')]
    #[Assert\NotBlank]
    #[Assert\Range(min: 1, max: self::MAX_SIZE)]
    private $numColumns;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $Picture;

    #[ORM\OneToMany(targetEntity: Tray::class, mappedBy: 'Organizer', cascade: ['persist'], orphanRemoval: true)]
    private $trays;

    #[ORM\ManyToOne(targetEntity: Place::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Place $place = null;

    /** A box without drawers. It keeps its content in one tray that fills a 1 × 1 grid. */
    #[ORM\Column(name: 'is_container', type: 'boolean', options: ['default' => false])]
    private bool $container = false;

    public function __construct()
    {
        $this->trays = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->User;
    }

    public function setUser(?User $User): self
    {
        $this->User = $User;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->Name;
    }

    public function setName(?string $Name): self
    {
        $this->Name = $Name;

        return $this;
    }

    public function getNumRows(): ?int
    {
        return $this->numRows;
    }

    public function setNumRows(?int $numRows): self
    {
        $this->numRows = $numRows;

        return $this;
    }

    public function getNumColumns(): ?int
    {
        return $this->numColumns;
    }

    public function setNumColumns(?int $numColumns): self
    {
        $this->numColumns = $numColumns;

        return $this;
    }

    public function getPicture(): ?string
    {
        return $this->Picture;
    }

    public function setPicture(?string $Picture): self
    {
        $this->Picture = $Picture;

        return $this;
    }

    public function getPlace(): ?Place
    {
        return $this->place;
    }

    public function setPlace(?Place $place): self
    {
        $this->place = $place;

        return $this;
    }

    public function isContainer(): bool
    {
        return $this->container;
    }

    public function setContainer(bool $container): self
    {
        $this->container = $container;
        if ($container) {
            $this->numRows = 1;
            $this->numColumns = 1;
        }

        return $this;
    }

    /**
     * What a box holds. Organizers with drawers describe each drawer instead.
     */
    public function getContent(): ?string
    {
        return $this->container && !$this->trays->isEmpty() ? $this->trays->first()->getContent() : null;
    }

    public function setContent(?string $content): self
    {
        if ($this->container) {
            $this->getBoxTray()->setContent($content);
        }

        return $this;
    }

    /**
     * The one tray that holds everything in a box.
     */
    public function getBoxTray(): Tray
    {
        if (!$this->container) {
            throw new \LogicException('Only a box has a single tray.');
        }

        if ($this->trays->isEmpty()) {
            $this->addTray((new Tray())->setRow(1)->setPillar(1));
        }

        return $this->trays->first();
    }

    /**
     * @return Collection<int, Tray>
     */
    public function getTrays(): Collection
    {
        return $this->trays;
    }

    public function addTray(Tray $tray): self
    {
        if (!$this->trays->contains($tray)) {
            $this->trays[] = $tray;
            $tray->setOrganizer($this);
        }

        return $this;
    }

    public function removeTray(Tray $tray): self
    {
        if ($this->trays->removeElement($tray)) {
            // set the owning side to null (unless already changed)
            if ($tray->getOrganizer() === $this) {
                $tray->setOrganizer(null);
            }
        }

        return $this;
    }
}
