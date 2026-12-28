<?php

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;

#[Attribute(Attribute::TARGET_CLASS)]
final class TrayPlacement extends Constraint
{
    public string $outsideOrganizer = 'Чекмеджето трябва да е изцяло в рамките на органайзъра.';

    public string $overlapsAnotherTray = 'Чекмеджето се застъпва с друго чекмедже в този органайзър.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
