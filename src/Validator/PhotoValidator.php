<?php

namespace App\Validator;

use App\Service\ImageThumbnailGenerator;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class PhotoValidator extends ConstraintValidator
{
    public function __construct(private readonly ImageThumbnailGenerator $thumbnailGenerator)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof Photo) {
            throw new UnexpectedTypeException($constraint, Photo::class);
        }
        if (null === $value) {
            return;
        }
        if (!$value instanceof File) {
            throw new UnexpectedValueException($value, File::class);
        }

        // Reads only the beginning of the file, not the whole photo.
        $size = @getimagesize($value->getPathname());
        if (false === $size) {
            $this->context->addViolation($constraint->unreadable);
        } elseif (!$this->thumbnailGenerator->canOpen($size[0], $size[1])) {
            $this->context->addViolation($constraint->tooLarge, ['{{ width }}' => $size[0], '{{ height }}' => $size[1]]);
        }
    }
}
