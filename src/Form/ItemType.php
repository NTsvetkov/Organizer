<?php

namespace App\Form;

use App\Entity\Category;
use App\Entity\Item;
use App\Form\Type\ImageUploadType;
use App\Form\Type\TrayChoiceType;
use App\Repository\CategoryRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ItemType extends AbstractType
{
    public function __construct(private readonly CategoryRepository $categoryRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Име'])
            ->add('category', EntityType::class, [
                'label' => 'Категория',
                'class' => Category::class,
                'choices' => $this->categoryRepository->findAllByName(),
                'choice_label' => 'name',
                'placeholder' => 'Без категория',
                'required' => false,
            ])
            ->add('tray', TrayChoiceType::class)
            ->add('picture', ImageUploadType::class);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Item::class]);
    }
}
