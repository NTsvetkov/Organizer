<?php

namespace App\Form\Type;

use App\Validator\Photo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Sequentially;

final class ImageUploadType extends AbstractType
{
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'Снимка (jpg или png)',
            'mapped' => false,
            'required' => false,
            // Phones then offer the camera and convert HEIC photos to JPEG.
            'attr' => ['accept' => 'image/jpeg,image/png'],
            'constraints' => [
                new Sequentially([
                    new File([
                        'maxSize' => '10M',
                        'mimeTypes' => [
                            'image/jpeg',
                            'image/png',
                        ],
                        'mimeTypesMessage' => 'Качи снимка във формат jpg или png.',
                    ]),
                    new Photo(),
                ]),
            ],
        ]);
    }

    public function getParent(): string
    {
        return FileType::class;
    }
}
