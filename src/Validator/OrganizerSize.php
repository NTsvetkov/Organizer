<?php

namespace App\Validator;

use Attribute;
use Symfony\Component\Validator\Constraint;

#[Attribute(Attribute::TARGET_CLASS)]
final class OrganizerSize extends Constraint
{
    public string $traysOutside = 'Тези чекмеджета остават извън новия размер: {{ trays }}. Първо ги премести или изтрий.';

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
