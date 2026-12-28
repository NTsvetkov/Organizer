<?php

namespace App\Twig;

use App\Service\GridAddress;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class GridAddressExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('cell_address', GridAddress::format(...)),
            new TwigFunction('column_letter', GridAddress::columnLetter(...)),
        ];
    }
}
