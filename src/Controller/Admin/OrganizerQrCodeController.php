<?php

namespace App\Controller\Admin;

use App\Entity\Organizer;
use App\Service\OrganizerUrlGenerator;
use App\Service\QrCodeFactory;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/organizer')]
final class OrganizerQrCodeController extends AbstractController
{
    #[Route('/{id}/qr-code.png', name: 'admin_organizer_qr_code', methods: ['GET'])]
    public function image(
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        OrganizerUrlGenerator $organizerUrlGenerator,
        QrCodeFactory $qrCodeFactory,
    ): Response {
        $result = $qrCodeFactory->png($organizerUrlGenerator->generate($organizer));

        return new Response($result->getString(), Response::HTTP_OK, [
            'Content-Type' => $result->getMimeType(),
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    #[Route('/{id}/qr-label', name: 'admin_organizer_qr_label', methods: ['GET'])]
    public function label(
        #[MapEntity(mapping: ['id' => 'id'])] Organizer $organizer,
        OrganizerUrlGenerator $organizerUrlGenerator,
    ): Response {
        return $this->render('admin/organizer/qr_label.html.twig', [
            'organizer' => $organizer,
            'organizerUrl' => $organizerUrlGenerator->generate($organizer),
        ]);
    }
}
