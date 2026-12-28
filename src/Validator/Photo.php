<?php

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;

/**
 * A photo that can be opened with the memory PHP has.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Photo extends Constraint
{
    public string $unreadable = 'Снимката не може да се отвори.';
    public string $tooLarge = 'Снимката е твърде голяма: {{ width }} × {{ height }} точки. Намали я и опитай пак.';
}
