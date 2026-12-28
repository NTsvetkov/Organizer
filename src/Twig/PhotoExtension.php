<?php

namespace App\Twig;

use App\Entity\Organizer;
use App\Entity\Tray;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class PhotoExtension extends AbstractExtension
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('photo_path', $this->photoPath(...))];
    }

    /**
     * @param string $size "small" or "full"
     */
    public function photoPath(Organizer|Tray $owner, string $size = 'small'): string
    {
        return $this->urlGenerator->generate($owner instanceof Tray ? 'tray_photo' : 'organizer_photo', [
            'id' => $owner->getId(),
            'size' => $size,
            // A new photo gets a new address, because browsers keep the old one.
            'v' => hash('crc32b', (string) $owner->getPicture()),
        ]);
    }
}
