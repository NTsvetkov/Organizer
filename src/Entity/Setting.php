<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * One setting of the site, see App\Service\Settings.
 */
#[ORM\Entity]
class Setting
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 64)]
    private string $name;

    #[ORM\Column(type: 'text')]
    private string $value = '';

    public function __construct(string $name)
    {
        $this->name = $name;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function setValue(string $value): self
    {
        $this->value = $value;

        return $this;
    }
}
