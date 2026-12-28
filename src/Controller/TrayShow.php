<?php

namespace App\Controller;

use App\Entity\Tray;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TrayShow extends AbstractController
{
    #[Route('/tray/{id}', name: 'tray_show', methods: ['GET'])]
    public function index(#[MapEntity(mapping: ['id' => 'id'])] Tray $tray): Response
    {
        $organizer = $tray->getOrganizer();

        if (null === $organizer) {
            throw $this->createNotFoundException();
        }

        if ($organizer->isContainer()) {
            return $this->redirectToRoute('organizer_show', ['id' => $organizer->getId()]);
        }

        return $this->render('tray/show.html.twig', [
            'organizer' => $organizer,
            'tray' => $tray,
        ]);
    }
}
