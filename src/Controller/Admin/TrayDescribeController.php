<?php

namespace App\Controller\Admin;

use App\Entity\Organizer;
use App\Entity\Tray;
use App\Form\TrayDescriptionType;
use App\Repository\TrayRepository;
use App\Service\FileUploader;
use App\Service\TrayGridBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Goes through the drawers that have no text yet, or with ?photos=1 no photo yet, one page for each.
 */
final class TrayDescribeController extends AbstractController
{
    #[Route('/admin/organizer/{id}/describe', name: 'admin_organizer_describe', methods: ['GET', 'POST'])]
    public function __invoke(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        TrayRepository $trayRepository,
        TrayGridBuilder $trayGridBuilder,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
    ): Response {
        if ($organizer->isContainer()) {
            return $this->redirectToRoute('admin_organizer_edit', ['id' => $organizer->getId()], Response::HTTP_SEE_OTHER);
        }

        $photosOnly = $request->query->getBoolean('photos');
        $step = $photosOnly ? ['photos' => 1] : [];
        $cells = $trayGridBuilder->unfinishedCells(
            $organizer,
            $trayRepository->findForOrganizer($organizer),
            static fn (Tray $tray): bool => (bool) ($photosOnly ? $tray->getPicture() : $tray->getContent() || !$tray->getItems()->isEmpty()),
        );
        $cell = max(0, $request->query->getInt('cell'));

        if ($request->isMethod('GET')) {
            $remaining = array_filter(array_keys($cells), static fn (int $number): bool => $number >= $cell);
            if ([] === $remaining) {
                $this->addFlash('info', match (true) {
                    [] !== $cells => 'Това беше последното чекмедже. Пропуснатите остават за друг път.',
                    $photosOnly => 'Всички чекмеджета са със снимка.',
                    default => 'Всички чекмеджета са описани.',
                });

                return $this->redirectToRoute('organizer_show', ['id' => $organizer->getId()], Response::HTTP_SEE_OTHER);
            }
            $cell = min($remaining);
            $tray = $cells[$cell];
        } else {
            // The drawer the page was opened for: someone else may have described this place in the meantime.
            $tray = $request->query->has('tray') ? $trayRepository->find($request->query->getInt('tray')) : null;
            if ($request->query->has('tray') && $tray?->getOrganizer()?->getId() !== $organizer->getId()) {
                throw $this->createNotFoundException();
            }
        }

        if (null === $tray) {
            $tray = (new Tray())
                ->setOrganizer($organizer)
                ->setRow(intdiv($cell, $organizer->getNumColumns()) + 1)
                ->setPillar($cell % $organizer->getNumColumns() + 1);
        }

        $form = $this->createForm(TrayDescriptionType::class, $tray, ['photos_only' => $photosOnly]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $picture = $form->get('Picture')->getData();
            if ($picture instanceof UploadedFile) {
                $tray->setPicture($fileUploader->upload($picture, $this->getParameter('tray_pictures_directory')));
            }
            // Saving an empty page is the same as skipping it.
            if ($tray->getContent() || $tray->getPicture()) {
                $entityManager->persist($tray);
                $entityManager->flush();
            }

            return $this->redirectToRoute('admin_organizer_describe', ['id' => $organizer->getId(), 'cell' => $cell + 1, ...$step], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/organizer/describe.html.twig', [
            'organizer' => $organizer,
            'tray' => $tray,
            'cell' => $cell,
            'photosOnly' => $photosOnly,
            'remainingCount' => count($cells),
            'form' => $form,
        ]);
    }
}
