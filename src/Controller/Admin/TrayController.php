<?php

namespace App\Controller\Admin;

use App\Entity\Tray;
use App\Form\TrayType;
use App\Repository\TrayRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/tray')]
class TrayController extends AbstractController
{
    #[Route('/', name: 'admin_tray_index', methods: ['GET'])]
    public function index(TrayRepository $trayRepository): Response
    {
        return $this->render('admin/tray/index.html.twig', [
            'trays' => $trayRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'admin_tray_new', methods: ['GET', 'POST'])]
    public function new(
        Request                $request,
        EntityManagerInterface $entityManager,
        FileUploader           $fileUploader
    ): Response
    {
        $tray = new Tray();
        $form = $this->createForm(TrayType::class, $tray);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploadTrayPicture($form, $tray, $fileUploader);
            $entityManager->persist($tray);
            $entityManager->flush();

            return $this->redirectToRoute('admin_tray_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/tray/new.html.twig', [
            'tray' => $tray,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_tray_show', methods: ['GET'])]
    public function show(#[MapEntity(mapping: ['id' => 'id'])] Tray $tray): Response
    {
        return $this->render('admin/tray/show.html.twig', [
            'tray' => $tray,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_tray_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request                $request,
        #[MapEntity(mapping: ['id' => 'id'])] Tray $tray,
        EntityManagerInterface $entityManager,
        FileUploader           $fileUploader): Response
    {
        $form = $this->createForm(TrayType::class, $tray);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->uploadTrayPicture($form, $tray, $fileUploader);
            $entityManager->flush();

            return $this->redirectToRoute('admin_tray_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/tray/edit.html.twig', [
            'tray' => $tray,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'admin_tray_delete', methods: ['POST'])]
    public function delete(Request $request, #[MapEntity(mapping: ['id' => 'id'])] Tray $tray, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete' . $tray->getId(), $request->request->get('_token'))) {
            $entityManager->remove($tray);
            $entityManager->flush();
        }

        return $this->redirectToRoute('admin_tray_index', [], Response::HTTP_SEE_OTHER);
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
