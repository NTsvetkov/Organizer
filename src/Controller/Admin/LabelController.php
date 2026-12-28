<?php

namespace App\Controller\Admin;

use App\Entity\Organizer;
use App\Entity\Tray;
use App\Repository\OrganizerRepository;
use App\Service\LabelSheet;
use App\Service\QrCodeFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[Route('/admin/labels')]
final class LabelController extends AbstractController
{
    #[Route('/', name: 'admin_label_index', methods: ['GET'])]
    public function index(Request $request, OrganizerRepository $organizerRepository): Response
    {
        return $this->render('admin/label/index.html.twig', [
            'organizers' => $organizerRepository->findAllWithTrays(),
            'selectedOrganizerId' => $request->query->getInt('organizer'),
            'selectedTrayId' => $request->query->getInt('tray'),
            'sheets' => LabelSheet::cases(),
        ]);
    }

    /**
     * Changes nothing. It is a POST only because hundreds of selected drawers may not fit in a URL.
     */
    #[Route('/print', name: 'admin_label_print', methods: ['POST'])]
    public function print(Request $request, OrganizerRepository $organizerRepository, QrCodeFactory $qrCodeFactory): Response
    {
        $organizerIds = array_map(intval(...), $request->request->all('organizers'));
        $trayIds = array_map(intval(...), $request->request->all('trays'));
        $sheet = LabelSheet::tryFrom((string) $request->request->get('sheet')) ?? LabelSheet::Medium;

        $labels = [];
        foreach ($organizerRepository->findAllWithTrays() as $organizer) {
            if (in_array($organizer->getId(), $organizerIds, true)) {
                $labels[] = $this->organizerLabel($organizer, $qrCodeFactory);
            }
            foreach ($this->sortedTrays($organizer) as $tray) {
                if (!$organizer->isContainer() && in_array($tray->getId(), $trayIds, true)) {
                    $labels[] = $this->trayLabel($organizer, $tray, $qrCodeFactory);
                }
            }
        }

        if ([] === $labels) {
            $this->addFlash('error', 'Избери поне един етикет.');

            return $this->redirectToRoute('admin_label_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/label/print.html.twig', [
            'labelCount' => count($labels),
            'pages' => $sheet->paginate($labels, $request->request->getInt('skip')),
            'sheet' => $sheet,
        ]);
    }

    /**
     * @return array{above: string, title: string, text: string, qrCode: string}
     */
    private function organizerLabel(Organizer $organizer, QrCodeFactory $qrCodeFactory): array
    {
        return [
            'above' => (string) $organizer->getPlace()?->getPath(),
            'title' => (string) $organizer->getName(),
            'text' => (string) $organizer->getContent(),
            'qrCode' => $qrCodeFactory->svgDataUri($this->absoluteUrl('organizer_show', $organizer->getId())),
        ];
    }

    /**
     * @return array{above: string, title: string, text: string, qrCode: string}
     */
    private function trayLabel(Organizer $organizer, Tray $tray, QrCodeFactory $qrCodeFactory): array
    {
        return [
            'above' => (string) $organizer->getName(),
            'title' => $tray->getAddress(),
            'text' => (string) $tray->getContent(),
            'qrCode' => $qrCodeFactory->svgDataUri($this->absoluteUrl('tray_show', $tray->getId())),
        ];
    }

    /**
     * @return list<Tray> In reading order, so the labels come out as the drawers stand.
     */
    private function sortedTrays(Organizer $organizer): array
    {
        $trays = $organizer->getTrays()->toArray();
        usort($trays, static fn (Tray $a, Tray $b): int => [$a->getRow(), $a->getPillar()] <=> [$b->getRow(), $b->getPillar()]);

        return $trays;
    }

    private function absoluteUrl(string $route, ?int $id): string
    {
        return $this->generateUrl($route, ['id' => $id], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}
