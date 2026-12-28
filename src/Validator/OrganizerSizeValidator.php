<?php

namespace App\Validator;

use App\Entity\Organizer;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class OrganizerSizeValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof OrganizerSize) {
            throw new UnexpectedTypeException($constraint, OrganizerSize::class);
        }

        if (!$value instanceof Organizer) {
            throw new UnexpectedValueException($value, Organizer::class);
        }

        $numRows = $value->getNumRows();
        $numColumns = $value->getNumColumns();
        if (null === $numRows || null === $numColumns || $numRows < 1 || $numColumns < 1) {
            return;
        }

        $rowsTooFew = false;
        $outside = [];
        foreach ($value->getTrays() as $tray) {
            $lastRow = $tray->getRow() + $tray->getRowSpan() - 1;
            $lastColumn = $tray->getPillar() + $tray->getColumnSpan() - 1;
            if ($lastRow <= $numRows && $lastColumn <= $numColumns) {
                continue;
            }

            $rowsTooFew = $rowsTooFew || $lastRow > $numRows;
            $outside[] = $tray->getContent()
                ? sprintf('%s (%s)', mb_strimwidth($tray->getContent(), 0, 40, '…'), $tray->getAddress())
                : $tray->getAddress();
        }

        if ([] !== $outside) {
            $this->context->buildViolation($constraint->traysOutside)
                ->setParameter('{{ trays }}', implode('; ', $outside))
                ->atPath($rowsTooFew ? 'numRows' : 'numColumns')
                ->addViolation();
        }
    }
}
