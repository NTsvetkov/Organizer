<?php

namespace App\Form;

use App\Entity\User;
use App\Service\UserPasswordManager;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class UserType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $passwordConstraints = [
            new Length([
                'min' => UserPasswordManager::MINIMUM_LENGTH,
                'minMessage' => 'Паролата трябва да съдържа поне {{ limit }} символа.',
                'max' => 4096,
            ]),
        ];

        if ($options['require_password']) {
            array_unshift($passwordConstraints, new NotBlank([
                'message' => 'Въведи парола.',
            ]));
        }

        $builder
            ->add('Fullname', TextType::class, [
                'label' => 'Име',
            ])
            ->add('email', EmailType::class, [
                'label' => 'Имейл',
            ])
            ->add('plainPassword', PasswordType::class, [
                'label' => $options['require_password'] ? 'Парола' : 'Нова парола (остави празно без промяна)',
                'mapped' => false,
                'required' => $options['require_password'],
                'attr' => ['autocomplete' => $options['require_password'] ? 'new-password' : 'off'],
                'constraints' => $passwordConstraints,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => User::class,
            'require_password' => true,
        ]);
        $resolver->setAllowedTypes('require_password', 'bool');
    }
}
