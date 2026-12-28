<?php

namespace App\Form\Type;

use App\Entity\Category;
use App\Entity\Item;
use App\Repository\CategoryRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Many new things at once, one on each line, all in the same category.
 */
final class NewItemsType extends AbstractType
{
    public function __construct(private readonly CategoryRepository $categoryRepository)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('names', TextareaType::class, [
                'label' => 'Добави вещи, по една на ред',
                'required' => false,
                'attr' => ['rows' => 4],
                'constraints' => [new Callback(static function (?string $names, ExecutionContextInterface $context): void {
                    foreach (self::splitNames($names) as $name) {
                        if (mb_strlen($name) > Item::MAX_NAME_LENGTH) {
                            $context->addViolation('„{{ name }}…“ е твърде дълго за един ред.', ['{{ name }}' => mb_substr($name, 0, 40)]);
                        }
                    }
                })],
            ])
            ->add('category', EntityType::class, [
                'label' => 'Категория за тях',
                'class' => Category::class,
                'choices' => $this->categoryRepository->findAllByName(),
                'choice_label' => 'name',
                'placeholder' => 'Без категория',
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['label' => false, 'mapped' => false, 'required' => false]);
    }

    /**
     * @return list<string>
     */
    public static function splitNames(?string $names): array
    {
        $lines = array_map(trim(...), preg_split('/\R/u', (string) $names) ?: []);

        return array_values(array_filter($lines, static fn (string $line): bool => '' !== $line));
    }
}
