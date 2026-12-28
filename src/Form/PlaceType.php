<?php

namespace App\Form;

use App\Entity\Place;
use App\Repository\PlaceRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class PlaceType extends AbstractType
{
    public function __construct(private readonly PlaceRepository $placeRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $edited = $builder->getData();
        $possibleParents = array_filter(
            $this->placeRepository->findTree(),
            static fn (Place $place): bool => $place !== $edited && !($edited instanceof Place && $place->isInside($edited)),
        );

        $builder
            ->add('name', TextType::class, [
                'label' => 'Име',
                'attr' => ['placeholder' => 'Гараж, син шкаф, горен рафт…'],
            ])
            ->add('parent', EntityType::class, [
                'label' => 'Намира се в',
                'class' => Place::class,
                'choices' => $possibleParents,
                'choice_label' => 'path',
                'placeholder' => 'Никъде, основно място',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Place::class]);
    }
}
