<?php

namespace App\Controller;

use App\Entity\Organizer;
use App\Entity\Place;
use App\Repository\ItemRepository;
use App\Repository\OrganizerRepository;
use App\Repository\PlaceRepository;
use App\Service\InventorySearch;
use App\Service\TrayGridBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DefaultController extends AbstractController
{
    #[Route('/admin/', name: 'admin_index', methods: ['GET'])]
    public function admin(): Response
    {
        return $this->redirectToRoute('admin_organizer_index');
    }

    #[Route('/', name: 'default')]
    public function index(
        Request $request,
        OrganizerRepository $organizerRepository,
        InventorySearch $inventorySearch,
        PlaceRepository $placeRepository,
        ItemRepository $itemRepository,
        TrayGridBuilder $trayGridBuilder,
    ): Response
    {
        $query = trim((string) $request->query->get('q', ''));
        $places = $placeRepository->findTree();
        $organizers = $organizerRepository->findAllWithTrays();
        $unplacedItems = $itemRepository->findWithoutPlace();
        $searchLayouts = [];

        foreach ($inventorySearch->search($query, $organizers) as $result) {
            $searchLayouts[] = [
                ...$result,
                ...$trayGridBuilder->build($result['organizer']->getTrays()),
            ];
        }

        return $this->render('home/index.html.twig', [
            'groups' => $this->groupByPlace($organizers, $places),
            'query' => $query,
            'unplacedCount' => count($unplacedItems),
            'unplacedMatches' => $inventorySearch->searchItems($query, $unplacedItems),
            'searchLayouts' => $searchLayouts,
        ]);
    }

    /**
     * @param Organizer[] $organizers
     * @param Place[]     $places     In the order to show them
     *
     * @return list<array{place: ?Place, organizers: list<Organizer>}> Organizers without a place come last.
     */
    private function groupByPlace(array $organizers, array $places): array
    {
        $byPlace = [];
        foreach ($organizers as $organizer) {
            $byPlace[$organizer->getPlace()?->getId() ?? 0][] = $organizer;
        }

        $groups = [];
        foreach ([...$places, null] as $place) {
            $inPlace = $byPlace[$place?->getId() ?? 0] ?? [];
            if ([] !== $inPlace) {
                $groups[] = ['place' => $place, 'organizers' => $inPlace];
            }
        }

        return $groups;
    }
}
