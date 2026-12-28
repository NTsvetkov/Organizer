<?php

namespace App\Service;

use App\Entity\Organizer;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class OrganizerUrlGenerator
{
    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function generate(Organizer $organizer): string
    {
        return $this->urlGenerator->generate(
            'organizer_show',
            ['id' => $organizer->getId()],
            UrlGeneratorInterface::ABSOLUTE_URL,
        );
    }
}
