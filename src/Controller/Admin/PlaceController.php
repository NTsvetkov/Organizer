<?php

namespace App\Controller\Admin;

use App\Entity\Place;
use App\Form\PlaceType;
use App\Repository\OrganizerRepository;
use App\Repository\PlaceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/places')]
final class PlaceController extends AbstractController
{
    #[Route('/', name: 'admin_place_index', methods: ['GET'])]
    public function index(PlaceRepository $placeRepository, OrganizerRepository $organizerRepository): Response
    {
        return $this->render('admin/place/index.html.twig', [
            'places' => $placeRepository->findTree(),
            'organizerCounts' => $organizerRepository->countByPlace(),
        ]);
    }

    #[Route('/new', name: 'admin_place_new', methods: ['GET', 'POST'])]
    public function new(Request $request, PlaceRepository $placeRepository, EntityManagerInterface $entityManager): Response
    {
        $place = new Place();
        if ($request->query->has('parent')) {
            $place->setParent($placeRepository->find($request->query->getInt('parent')));
        }

        return $this->handleForm($request, $place, $entityManager, 'Ново място', 'Добави');
    }

    #[Route('/{id}/edit', name: 'admin_place_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Place $place,
        EntityManagerInterface $entityManager,
    ): Response {
        return $this->handleForm($request, $place, $entityManager, 'Редакция на място', 'Запази');
    }

    #[Route('/{id}', name: 'admin_place_delete', methods: ['POST'])]
    public function delete(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Place $place,
        PlaceRepository $placeRepository,
        OrganizerRepository $organizerRepository,
        EntityManagerInterface $entityManager,
    ): Response {
        if ($this->isCsrfTokenValid('delete-place' . $place->getId(), $request->request->get('_token'))) {
            // What stood here moves one level up, so nothing loses its room when a shelf goes away.
            foreach ($placeRepository->findBy(['parent' => $place]) as $child) {
                $child->setParent($place->getParent());
            }
            foreach ($organizerRepository->findBy(['place' => $place]) as $organizer) {
                $organizer->setPlace($place->getParent());
            }

            $entityManager->remove($place);
            $entityManager->flush();
            $this->addFlash('success', 'Мястото е изтрито.');
        }

        return $this->redirectToRoute('admin_place_index', [], Response::HTTP_SEE_OTHER);
    }

    private function handleForm(
        Request $request,
        Place $place,
        EntityManagerInterface $entityManager,
        string $pageTitle,
        string $buttonLabel,
    ): Response {
        $form = $this->createForm(PlaceType::class, $place);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($place);
            $entityManager->flush();
            $this->addFlash('success', 'Мястото е запазено.');

            return $this->redirectToRoute('admin_place_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/place/form.html.twig', [
            'form' => $form->createView(),
            'page_title' => $pageTitle,
            'button_label' => $buttonLabel,
        ]);
    }
}
