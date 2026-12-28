<?php

namespace App\Form;

use App\Entity\Organizer;
use App\Entity\Place;
use App\Form\Type\ImageUploadType;
use App\Form\Type\NewItemsType;
use App\Repository\PlaceRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;

class OrganizerType extends AbstractType
{
    public function __construct(private readonly PlaceRepository $placeRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $organizer = $builder->getData();
        $isNew = null === $organizer?->getId();
        $isContainer = $organizer?->isContainer() ?? false;

        // The kind is mapped first, because it decides what the other fields may change.
        if ($isNew) {
            $builder->add('container', ChoiceType::class, [
                'label' => 'Вид',
                'expanded' => true,
                'choices' => ['С чекмеджета' => false, 'Кутия без чекмеджета' => true],
            ]);
        }

        $builder
            ->add('Name', TextType::class, [
                'label' => 'Име',
            ])
            ->add('place', EntityType::class, [
                'label' => 'Място',
                'class' => Place::class,
                'choices' => $this->placeRepository->findTree(),
                'choice_label' => 'path',
                'placeholder' => 'Без място',
                'required' => false,
            ]);

        if ($isNew || !$isContainer) {
            foreach (['numRows' => 'Брой редове', 'numColumns' => 'Брой колони'] as $field => $label) {
                $builder->add($field, IntegerType::class, [
                    'label' => $label,
                    'required' => !$isNew,
                    'attr' => ['min' => 1, 'max' => Organizer::MAX_SIZE],
                ]);
            }
        }

        if ($isNew || $isContainer) {
            $builder
                ->add('newItems', NewItemsType::class)
                ->add('content', TextareaType::class, [
                    'label' => 'Бележка',
                    'required' => false,
                    'attr' => ['rows' => 2],
                ]);
        }

        $builder->add('Picture', ImageUploadType::class);

        if ($isNew) {
            $builder->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event): void {
                $data = $event->getData();
                if (is_array($data) && '1' === ($data['container'] ?? null)) {
                    $event->setData([...$data, 'numRows' => '1', 'numColumns' => '1']);
                }
            });
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Organizer::class,
        ]);
    }
}
