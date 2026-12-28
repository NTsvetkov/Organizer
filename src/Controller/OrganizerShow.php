<?php

namespace App\Controller;

use App\Entity\Organizer;
use App\Repository\TrayRepository;
use App\Service\TrayGridBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class OrganizerShow extends AbstractController
{
    #[Route('/organizer/{id}', name: 'organizer_show')]
    public function index(
        Request $request,
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        TrayRepository $trayRepository,
        TrayGridBuilder $trayGridBuilder,
    ): Response
    {
        return $this->render('organizer/index.html.twig', [
            'organizer' => $organizer,
            'editing' => $request->query->getBoolean('edit'),
            ...$trayGridBuilder->build($trayRepository->findForOrganizer($organizer)),
        ]);
    }
}
