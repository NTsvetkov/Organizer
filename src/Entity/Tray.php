<?php

namespace App\Entity;

use App\Repository\TrayRepository;
use App\Service\GridAddress;
use App\Validator\TrayPlacement;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TrayRepository::class)]
#[ORM\Table]
#[TrayPlacement]
class Tray
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private $id;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $Picture;

    #[ORM\Column(type: 'text', nullable: true)]
    private $Content;

    #[ORM\Column(name: 'tray_row', type: 'integer', nullable: true)]
    private $Row;

    #[ORM\Column(name: 'tray_column', type: 'integer', nullable: true)]
    private $Pillar;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private $RowSpan = 1;

    #[ORM\Column(type: 'integer', options: ['default' => 1])]
    private $ColumnSpan = 1;

    #[ORM\ManyToOne(targetEntity: Organizer::class, inversedBy: 'trays')]
    #[ORM\JoinColumn(nullable: false)]
    private $Organizer;

    /** @var Collection<int, Item> */
    #[ORM\OneToMany(targetEntity: Item::class, mappedBy: 'tray')]
    #[ORM\OrderBy(['name' => 'ASC', 'id' => 'ASC'])]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getContent(): ?string
    {
        return $this->Content;
    }

    public function setContent(?string $Content): self
    {
        $this->Content = $Content;

        return $this;
    }

    public function getRow(): ?int
    {
        return $this->Row;
    }

    public function setRow(?int $Row): self
    {
        $this->Row = $Row;

        return $this;
    }

    public function getPillar(): ?int
    {
        return $this->Pillar;
    }

    public function setPillar(?int $Pillar): self
    {
        $this->Pillar = $Pillar;

        return $this;
    }

    public function getAddress(): string
    {
        return null === $this->Row || null === $this->Pillar ? '' : GridAddress::format($this->Row, $this->Pillar);
    }

    public function getRowSpan(): ?int
    {
        return $this->RowSpan;
    }

    public function setRowSpan(?int $RowSpan): self
    {
        $this->RowSpan = $RowSpan;

        return $this;
    }

    public function getColumnSpan(): ?int
    {
        return $this->ColumnSpan;
    }

    public function setColumnSpan(?int $ColumnSpan): self
    {
        $this->ColumnSpan = $ColumnSpan;

        return $this;
    }

    public function getOrganizer(): ?Organizer
    {
        return $this->Organizer;
    }

    public function setOrganizer(?Organizer $Organizer): self
    {
        $this->Organizer = $Organizer;

        return $this;
    }

    /**
     * @return Collection<int, Item>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(Item $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setTray($this);
        }

        return $this;
    }
}
