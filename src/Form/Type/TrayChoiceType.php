<?php

namespace App\Form\Type;

use App\Entity\Tray;
use App\Repository\TrayRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * A drawer or a box, grouped by the organizer and the place it stands in.
 */
final class TrayChoiceType extends AbstractType
{
    public function __construct(
        private readonly TrayRepository $trayRepository,
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'label' => 'Къде е',
            'class' => Tray::class,
            'choices' => fn (Options $options): array => $this->trayRepository->findAllByLocation(),
            'choice_label' => function (Tray $tray): string {
                $organizer = $tray->getOrganizer();
                if ($organizer->isContainer()) {
                    return $this->translator->trans('Кутия') . ' ' . $organizer->getName();
                }
                $content = trim(preg_replace('/\s+/u', ' ', (string) $tray->getContent()));

                return $tray->getAddress() . ('' === $content ? '' : ' · ' . mb_strimwidth($content, 0, 50, '…'));
            },
            'group_by' => function (Tray $tray): string {
                $organizer = $tray->getOrganizer();
                $place = $organizer->getPlace()?->getPath();
                if ($organizer->isContainer()) {
                    return $place ?? $this->translator->trans('Кутии без място');
                }

                return (null === $place ? '' : $place . ' › ') . $organizer->getName();
            },
            'placeholder' => 'Без място',
            'required' => false,
        ]);
    }

    public function getParent(): string
    {
        return EntityType::class;
    }
}
