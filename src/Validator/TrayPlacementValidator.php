<?php

namespace App\Validator;

use App\Entity\Tray;
use App\Repository\TrayRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class TrayPlacementValidator extends ConstraintValidator
{
    public function __construct(private readonly TrayRepository $trayRepository)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof TrayPlacement) {
            throw new UnexpectedTypeException($constraint, TrayPlacement::class);
        }

        if (!$value instanceof Tray) {
            throw new UnexpectedValueException($value, Tray::class);
        }

        $organizer = $value->getOrganizer();
        $row = $value->getRow();
        $column = $value->getPillar();
        $rowSpan = $value->getRowSpan();
        $columnSpan = $value->getColumnSpan();

        if (null === $organizer || null === $row || null === $column || null === $rowSpan || null === $columnSpan) {
            return;
        }

        if ($row < 1 || $column < 1 || $rowSpan < 1 || $columnSpan < 1
            || $row + $rowSpan - 1 > $organizer->getNumRows()
            || $column + $columnSpan - 1 > $organizer->getNumColumns()) {
            $this->context->buildViolation($constraint->outsideOrganizer)
                ->atPath('Row')
                ->addViolation();

            return;
        }

        if ([] !== $this->trayRepository->findOverlapping($value)) {
            $this->context->buildViolation($constraint->overlapsAnotherTray)
                ->atPath('Row')
                ->addViolation();
        }
    }
}
