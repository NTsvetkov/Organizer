<?php

namespace App\Form;

use App\Entity\Organizer;
use App\Entity\Tray;
use App\Form\Type\ImageUploadType;
use App\Service\GridAddress;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\GreaterThanOrEqual;
use Symfony\Component\Validator\Constraints\NotBlank;

class TrayType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        if ($options['include_organizer']) {
            $builder->add('Organizer', EntityType::class, [
                'label' => 'Органайзър',
                'class' => Organizer::class,
                'choice_label' => 'Name',
            ]);
        }

        $builder
            ->add('Picture', ImageUploadType::class)
            ->add('Content', TextareaType::class, [
                'label' => 'Съдържание',
                'required' => false,
            ])
            ->add('Row', ...$this->position('Ред', $options['grid_organizer']?->getNumRows(), strval(...)))
            ->add('Pillar', ...$this->position('Колона', $options['grid_organizer']?->getNumColumns(), GridAddress::columnLetter(...)))
            ->add('RowSpan', IntegerType::class, [
                'label' => 'Височина (редове)',
                'constraints' => [new NotBlank(), new GreaterThanOrEqual(1)],
            ])
            ->add('ColumnSpan', IntegerType::class, [
                'label' => 'Ширина (колони)',
                'constraints' => [new NotBlank(), new GreaterThanOrEqual(1)],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Tray::class,
            'include_organizer' => true,
            'grid_organizer' => null,
        ]);
        $resolver->setAllowedTypes('include_organizer', 'bool');
        $resolver->setAllowedTypes('grid_organizer', ['null', Organizer::class]);
    }

    /**
     * A list of the real rows or columns when the organizer is known, otherwise a plain number.
     *
     * @return array{class-string, array<string, mixed>}
     */
    private function position(string $label, ?int $count, callable $name): array
    {
        $options = ['label' => $label, 'constraints' => [new NotBlank(), new GreaterThanOrEqual(1)]];
        if (null === $count) {
            return [IntegerType::class, $options];
        }

        return [ChoiceType::class, [
            ...$options,
            'choices' => range(1, max(1, $count)),
            'choice_label' => static fn (int $number): string => $name($number),
        ]];
    }
}
