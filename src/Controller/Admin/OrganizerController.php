<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Entity\Organizer;
use App\Entity\Tray;
use App\Form\OrganizerType;
use App\Form\TrayType;
use App\Repository\CategoryRepository;
use App\Repository\OrganizerRepository;
use App\Repository\PlaceRepository;
use App\Repository\TrayRepository;
use App\Service\FileUploader;
use App\Service\ItemAdder;
use App\Service\TrayLayoutException;
use App\Service\TrayGridBuilder;
use App\Service\TrayLayoutShifter;
use App\Service\TrayMover;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/organizer')]
class OrganizerController extends AbstractController
{
    public function __construct(private readonly TranslatorInterface $translator)
    {
    }

    #[Route('/', name: 'admin_organizer_index', methods: ['GET'])]
    public function index(OrganizerRepository $organizerRepository): Response
    {
        return $this->render('admin/organizer/index.html.twig', [
            'organizers' => $organizerRepository->findAllWithTrays(),
        ]);
    }

    #[Route('/new', name: 'admin_organizer_new', methods: ['GET', 'POST'])]
    public function new(
        Request                $request,
        EntityManagerInterface $entityManager,
        FileUploader           $fileUploader,
        PlaceRepository        $placeRepository,
        ItemAdder              $itemAdder,
    ): Response
    {
        $organizer = new Organizer();
        $organizer->setUser($this->getUser());
        $organizer->setContainer($request->query->getBoolean('container'));
        if ($request->query->has('place')) {
            $organizer->setPlace($placeRepository->find($request->query->getInt('place')));
        }
        $form = $this->createForm(OrganizerType::class, $organizer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploadOrganizerPicture($form, $organizer, $fileUploader);
            $entityManager->persist($organizer);
            if ($organizer->isContainer()) {
                $itemAdder->add($form->get('newItems'), $organizer->getBoxTray());
            }
            $entityManager->flush();
            $this->addFlash('success', new TranslatableMessage('Добавено: %name%.', ['%name%' => $organizer->getName()]));

            if ($request->request->has('next')) {
                return $this->redirectToRoute('admin_organizer_new', array_filter([
                    'container' => (int) $organizer->isContainer(),
                    'place' => $organizer->getPlace()?->getId(),
                ]), Response::HTTP_SEE_OTHER);
            }

            return $organizer->isContainer() ? $this->redirectToOrganizer($organizer) : $this->redirectToGrid($organizer);
        }

        return $this->render('admin/organizer/new.html.twig', [
            'organizer' => $organizer,
            'form'      => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_organizer_show', methods: ['GET'])]
    public function show(#[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer): Response
    {
        return $this->render('admin/organizer/show.html.twig', [
            'organizer' => $organizer,
        ]);
    }

    #[Route('/{id}/trays', name: 'admin_organizer_trays', methods: ['GET'])]
    public function trays(#[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer): Response
    {
        return $this->redirectToGrid($organizer);
    }

    #[Route('/{id}/trays/new', name: 'admin_organizer_tray_new', methods: ['GET', 'POST'])]
    public function newTray(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
        TrayLayoutShifter $trayLayoutShifter,
        FormFactoryInterface $formFactory,
        ItemAdder $itemAdder,
        CategoryRepository $categoryRepository,
        TrayRepository $trayRepository,
        TrayGridBuilder $trayGridBuilder,
    ): Response {
        if ($organizer->isContainer()) {
            return $this->redirectToContainerForm($organizer);
        }

        $tray = new Tray();
        $tray->setOrganizer($organizer);
        if ($request->query->has('row')) {
            $tray->setRow($request->query->getInt('row'));
        }
        if ($request->query->has('column')) {
            $tray->setPillar($request->query->getInt('column'));
        }
        $category = $request->query->has('category') ? $categoryRepository->find($request->query->getInt('category')) : null;
        $shiftedTrayCount = 0;
        $form = $this->createTrayForm($formFactory, $tray, $trayLayoutShifter, $shiftedTrayCount, $category);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploadTrayPicture($form, $tray, $fileUploader);
            $entityManager->persist($tray);
            $itemAdder->add($form->get('newItems'), $tray);
            $entityManager->flush();

            if ($shiftedTrayCount > 0) {
                $this->addFlash('info', $this->shiftMessage($shiftedTrayCount));
            }

            if ($request->request->has('next')) {
                $cell = $trayGridBuilder->nextEmptyCell($organizer, $trayRepository->findForOrganizer($organizer), $tray);
                if (null !== $cell) {
                    return $this->redirectToRoute('admin_organizer_tray_new', array_filter([
                        'id' => $organizer->getId(),
                        ...$cell,
                        'category' => $form->get('newItems')->get('category')->getData()?->getId(),
                    ]), Response::HTTP_SEE_OTHER);
                }
                $this->addFlash('info', 'Няма повече празни места.');
            }

            return $this->redirectToGrid($organizer);
        }

        return $this->render('admin/organizer/tray_form.html.twig', [
            'organizer' => $organizer,
            'form' => $form->createView(),
            'tray' => $tray,
            'page_title' => 'Ново чекмедже',
            'button_label' => 'Добави',
        ]);
    }

    #[Route('/{id}/trays/{trayId}/edit', name: 'admin_organizer_tray_edit', methods: ['GET', 'POST'])]
    public function editTray(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        int $trayId,
        TrayRepository $trayRepository,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
        TrayLayoutShifter $trayLayoutShifter,
        FormFactoryInterface $formFactory,
        ItemAdder $itemAdder,
    ): Response {
        if ($organizer->isContainer()) {
            return $this->redirectToContainerForm($organizer);
        }

        $tray = $this->trayForOrganizer($trayRepository, $organizer, $trayId);
        $shiftedTrayCount = 0;
        $form = $this->createTrayForm($formFactory, $tray, $trayLayoutShifter, $shiftedTrayCount);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploadTrayPicture($form, $tray, $fileUploader);
            $itemAdder->add($form->get('newItems'), $tray);
            $entityManager->flush();

            if ($shiftedTrayCount > 0) {
                $this->addFlash('info', $this->shiftMessage($shiftedTrayCount));
            }

            return $this->redirectToGrid($organizer);
        }

        return $this->render('admin/organizer/tray_form.html.twig', [
            'organizer' => $organizer,
            'form' => $form->createView(),
            'tray' => $tray,
            'page_title' => 'Редакция на чекмедже',
            'button_label' => 'Запази',
        ]);
    }

    #[Route('/{id}/trays/{trayId}/move', name: 'admin_organizer_tray_move', methods: ['POST'])]
    public function moveTray(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        int $trayId,
        TrayRepository $trayRepository,
        EntityManagerInterface $entityManager,
        TrayMover $trayMover,
    ): Response {
        if ($organizer->isContainer()) {
            return $this->redirectToContainerForm($organizer);
        }

        $tray = $this->trayForOrganizer($trayRepository, $organizer, $trayId);

        if (!$this->isCsrfTokenValid('move-tray', $request->request->get('_token'))) {
            $this->addFlash('info', 'Преместването не е записано. Опитай пак.');

            return $this->redirectToGrid($organizer);
        }

        try {
            $trayMover->move(
                $organizer,
                $tray,
                $request->request->getInt('row'),
                $request->request->getInt('column'),
                $request->request->getInt('rowSpan'),
                $request->request->getInt('columnSpan'),
            );
            $entityManager->flush();
        } catch (TrayLayoutException $exception) {
            $this->addFlash('info', $exception->getMessage());
        }

        return $this->redirectToGrid($organizer);
    }

    #[Route('/{id}/trays/{trayId}', name: 'admin_organizer_tray_delete', methods: ['POST'])]
    public function deleteTray(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        int $trayId,
        TrayRepository $trayRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($organizer->isContainer()) {
            return $this->redirectToContainerForm($organizer);
        }

        $tray = $this->trayForOrganizer($trayRepository, $organizer, $trayId);

        if ($this->isCsrfTokenValid('delete' . $tray->getId(), $request->request->get('_token'))) {
            $entityManager->remove($tray);
            $entityManager->flush();
        }

        return $this->redirectToGrid($organizer);
    }

    #[Route('/{id}/edit', name: 'admin_organizer_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request                $request,
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        EntityManagerInterface $entityManager,
        FileUploader           $fileUploader,
        ItemAdder              $itemAdder,
    ): Response
    {
        $form = $this->createForm(OrganizerType::class, $organizer);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploadOrganizerPicture($form, $organizer, $fileUploader);
            if ($organizer->isContainer()) {
                $itemAdder->add($form->get('newItems'), $organizer->getBoxTray());
            }
            $entityManager->flush();
            $this->addFlash('success', 'Промените са запазени.');

            return $this->redirectToOrganizer($organizer);
        }

        return $this->render('admin/organizer/edit.html.twig', [
            'organizer' => $organizer,
            'form'      => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_organizer_delete', methods: ['POST'])]
    public function delete(Request $request, #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $organizer->getId(), $request->request->get('_token'))) {
            $entityManager->remove($organizer);
            $entityManager->flush();
        }

        return $this->redirectToRoute('admin_organizer_index', [], Response::HTTP_SEE_OTHER);
    }

    private function shiftMessage(int $count): TranslatableMessage
    {
        return new TranslatableMessage('count.shifted_trays', ['%count%' => $count]);
    }

    private function redirectToOrganizer(Organizer $organizer): Response
    {
        return $this->redirectToRoute('organizer_show', ['id' => $organizer->getId()], Response::HTTP_SEE_OTHER);
    }

    /** A box has no separate drawers to add, change or delete. */
    private function redirectToContainerForm(Organizer $organizer): Response
    {
        return $this->redirectToRoute('admin_organizer_edit', ['id' => $organizer->getId()], Response::HTTP_SEE_OTHER);
    }

    private function redirectToGrid(Organizer $organizer): Response
    {
        return $this->redirectToRoute('organizer_show', ['id' => $organizer->getId(), 'edit' => 1], Response::HTTP_SEE_OTHER);
    }

    private function trayForOrganizer(TrayRepository $trayRepository, Organizer $organizer, int $trayId): Tray
    {
        $tray = $trayRepository->find($trayId);

        if (null === $tray || $tray->getOrganizer()?->getId() !== $organizer->getId()) {
            throw $this->createNotFoundException();
        }

        return $tray;
    }

    private function createTrayForm(
        FormFactoryInterface $formFactory,
        Tray $tray,
        TrayLayoutShifter $trayLayoutShifter,
        int &$shiftedTrayCount,
        ?Category $newItemsCategory = null,
    ): FormInterface
    {
        $builder = $formFactory->createBuilder(TrayType::class, $tray, [
            'include_organizer' => false,
            'grid_organizer' => $tray->getOrganizer(),
            'new_items' => true,
            'new_items_category' => $newItemsCategory,
        ]);
        $builder->addEventListener(FormEvents::SUBMIT, function (FormEvent $event) use ($trayLayoutShifter, &$shiftedTrayCount): void {
            $submittedTray = $event->getData();
            if (!$submittedTray instanceof Tray) {
                return;
            }

            try {
                $shiftedTrayCount = $trayLayoutShifter->shiftFollowingTraysRight($submittedTray);
            } catch (TrayLayoutException $exception) {
                $event->getForm()->addError(new FormError($this->translator->trans($exception->getMessage())));
            }
        });

        return $builder->getForm();
    }

    private function uploadOrganizerPicture(FormInterface $form, Organizer $organizer, FileUploader $fileUploader): void
    {
        $picture = $form->get('Picture')->getData();
        if (!$picture instanceof UploadedFile) {
            return;
        }

        $organizer->setPicture($fileUploader->upload($picture, $this->getParameter('organizer_pictures_directory')));
    }

    private function uploadTrayPicture(FormInterface $form, Tray $tray, FileUploader $fileUploader): void
    {
        $picture = $form->get('Picture')->getData();
        if (!$picture instanceof UploadedFile) {
            return;
        }

        $tray->setPicture($fileUploader->upload($picture, $this->getParameter('tray_pictures_directory')));
    }
}
