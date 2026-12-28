<?php

namespace App\Controller;

use App\Entity\Item;
use App\Form\ItemType;
use App\Form\Type\NewItemsType;
use App\Form\Type\TrayChoiceType;
use App\Repository\CategoryRepository;
use App\Repository\ItemRepository;
use App\Repository\TrayRepository;
use App\Service\FileUploader;
use App\Service\ItemAdder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Translation\TranslatableMessage;

#[Route('/items')]
final class ItemController extends AbstractController
{
    #[Route('/', name: 'item_index', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        ItemRepository $itemRepository,
        CategoryRepository $categoryRepository,
        ItemAdder $itemAdder,
        EntityManagerInterface $entityManager,
    ): Response {
        $filter = array_filter([
            'category' => $request->query->getInt('category'),
            'unplaced' => (int) $request->query->getBoolean('unplaced'),
        ]);
        $category = isset($filter['category']) ? $categoryRepository->find($filter['category']) : null;

        $form = $this->createFormBuilder()
            ->add('newItems', NewItemsType::class, ['data' => ['category' => $category]])
            ->add('tray', TrayChoiceType::class, ['label' => 'Къде са'])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $count = $itemAdder->add($form->get('newItems'), $form->get('tray')->getData());
            $entityManager->flush();
            if ($count > 0) {
                $this->addFlash('success', new TranslatableMessage('count.added_items', ['%count%' => $count]));
            }

            return $this->redirectToRoute('item_index', $filter, Response::HTTP_SEE_OTHER);
        }

        $all = $itemRepository->findAllWithLocation();
        $categoryCounts = array_count_values(array_filter(array_map(
            static fn (Item $item): ?int => $item->getCategory()?->getId(),
            $all,
        )));

        return $this->render('item/index.html.twig', [
            'categories' => $categoryRepository->findAllByName(),
            'categoryCounts' => $categoryCounts,
            'currentCategory' => $category,
            'form' => $form->createView(),
            'items' => array_filter($all, static fn (Item $item): bool => (null === $category || $item->getCategory() === $category)
                && (!isset($filter['unplaced']) || null === $item->getTray())),
            'totalCount' => count($all),
            'unplaced' => isset($filter['unplaced']),
            'unplacedCount' => count(array_filter($all, static fn (Item $item): bool => null === $item->getTray())),
        ]);
    }

    /**
     * The "tray" query parameter names the drawer or box to go back to. Without it, the list is shown.
     */
    #[Route('/{id}/edit', name: 'item_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Item $item,
        EntityManagerInterface $entityManager,
        FileUploader $fileUploader,
        TrayRepository $trayRepository,
        #[Autowire('%item_pictures_directory%')] string $picturesDirectory,
    ): Response {
        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $picture = $form->get('picture')->getData();
            if ($picture instanceof UploadedFile) {
                $item->setPicture($fileUploader->upload($picture, $picturesDirectory));
            }
            $entityManager->flush();

            return $this->redirectBack($request, $trayRepository);
        }

        return $this->render('item/edit.html.twig', [
            'form' => $form->createView(),
            'item' => $item,
            'backTray' => $this->backTrayId($request, $trayRepository),
        ]);
    }

    #[Route('/{id}', name: 'item_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Item $item,
        EntityManagerInterface $entityManager,
        TrayRepository $trayRepository,
    ): Response {
        if ($this->isCsrfTokenValid('delete-item' . $item->getId(), $request->request->get('_token'))) {
            $entityManager->remove($item);
            $entityManager->flush();
        }

        return $this->redirectBack($request, $trayRepository);
    }

    private function redirectBack(Request $request, TrayRepository $trayRepository): Response
    {
        $trayId = $this->backTrayId($request, $trayRepository);

        return null === $trayId
            ? $this->redirectToRoute('item_index', [], Response::HTTP_SEE_OTHER)
            : $this->redirectToRoute('tray_show', ['id' => $trayId], Response::HTTP_SEE_OTHER);
    }

    private function backTrayId(Request $request, TrayRepository $trayRepository): ?int
    {
        return $request->query->has('tray') ? $trayRepository->find($request->query->getInt('tray'))?->getId() : null;
    }
}
