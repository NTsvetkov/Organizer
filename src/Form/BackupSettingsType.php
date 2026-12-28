<?php

namespace App\Form;

use App\Service\BackupException;
use App\Service\BackupManager;
use App\Service\Settings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class BackupSettingsType extends AbstractType
{
    public function __construct(private readonly BackupManager $backupManager)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(Settings::BACKUP_FOLDER, TextType::class, [
                'label' => 'Папка на компютъра, на който работи сайтът',
                'required' => false,
                'empty_data' => '',
                'constraints' => [new Callback(function (string $folder, ExecutionContextInterface $context): void {
                    try {
                        '' === $folder || $this->backupManager->assertUsableFolder($folder);
                    } catch (BackupException $exception) {
                        $context->addViolation($exception->getMessage());
                    }
                })],
            ])
            ->add(Settings::BACKUP_EVERY_DAYS, ChoiceType::class, [
                'label' => 'Автоматично копие',
                'choices' => ['Всеки ден' => 1, 'Всяка седмица' => 7, 'Изключено' => 0],
            ])
            ->add(Settings::BACKUP_KEEP, IntegerType::class, [
                'label' => 'Колко копия да се пазят',
                'constraints' => [new NotBlank(), new Range(min: 1, max: 365)],
                'attr' => ['min' => 1, 'max' => 365],
            ])
        ;
    }
}
