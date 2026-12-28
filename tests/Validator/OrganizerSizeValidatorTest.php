<?php

namespace App\Tests\Validator;

use App\Entity\Organizer;
use App\Entity\Tray;
use App\Validator\OrganizerSize;
use App\Validator\OrganizerSizeValidator;
use Symfony\Component\Validator\Test\ConstraintValidatorTestCase;

final class OrganizerSizeValidatorTest extends ConstraintValidatorTestCase
{
    protected function createValidator(): OrganizerSizeValidator
    {
        return new OrganizerSizeValidator();
    }

    public function testTraysInsideAreValid(): void
    {
        $this->validator->validate($this->organizer(3, 4), new OrganizerSize());

        $this->assertNoViolation();
    }

    /**
     * @dataProvider tooSmall
     */
    public function testTraysOutsideAreListed(int $rows, int $columns, string $field): void
    {
        $constraint = new OrganizerSize();
        $this->validator->validate($this->organizer($rows, $columns), $constraint);

        $this->buildViolation($constraint->traysOutside)
            ->setParameter('{{ trays }}', 'Кабели (C2)')
            ->atPath('property.path.' . $field)
            ->assertRaised();
    }

    /**
     * @return iterable<string, array{int, int, string}>
     */
    public static function tooSmall(): iterable
    {
        yield 'rows' => [2, 4, 'numRows'];
        yield 'columns' => [3, 3, 'numColumns'];
    }

    private function organizer(int $rows, int $columns): Organizer
    {
        $tray = (new Tray())->setContent('Кабели')->setRow(2)->setPillar(3)->setRowSpan(2)->setColumnSpan(2);

        return (new Organizer())->setNumRows($rows)->setNumColumns($columns)->addTray($tray);
    }
}
