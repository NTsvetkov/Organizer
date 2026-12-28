<?php

namespace App\Controller;

use App\Entity\Organizer;
use App\Entity\Tray;
use App\Service\ImageThumbnailGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Gives out the photos, which are not in the public folder. Like every other page, it needs signing in.
 */
final class PhotoController extends AbstractController
{
    public function __construct(private readonly ImageThumbnailGenerator $thumbnailGenerator)
    {
    }

    #[Route('/organizer/{id}/photo/{size}', name: 'organizer_photo', requirements: ['size' => 'small|full'], methods: ['GET'])]
    public function organizer(
        Request $request,
        Organizer $organizer,
        string $size,
        #[Autowire('%organizer_pictures_directory%')] string $directory,
    ): Response {
        return $this->photo($request, $directory, $organizer->getPicture(), $size);
    }

    #[Route('/tray/{id}/photo/{size}', name: 'tray_photo', requirements: ['size' => 'small|full'], methods: ['GET'])]
    public function tray(
        Request $request,
        Tray $tray,
        string $size,
        #[Autowire('%tray_pictures_directory%')] string $directory,
    ): Response {
        return $this->photo($request, $directory, $tray->getPicture(), $size);
    }

    private function photo(Request $request, string $directory, ?string $name, string $size): Response
    {
        // The session is locked while it is open, and a page asks for many photos at once.
        $request->getSession()->save();

        $path = $directory . DIRECTORY_SEPARATOR . $name;
        if (!$name || !is_file($path)) {
            throw $this->createNotFoundException();
        }
        $thumbnail = $this->thumbnailGenerator->thumbnailPath($directory, $name);
        if ('small' === $size && is_file($thumbnail)) {
            $path = $thumbnail;
        }

        $response = new BinaryFileResponse($path, public: false);
        $response->setMaxAge(31536000);
        $response->setImmutable();
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');

        return $response;
    }
}
