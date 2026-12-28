<?php

namespace App\Controller\Admin;

use App\Service\BackupException;
use App\Service\BackupManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/settings')]
final class SettingsController extends AbstractController
{
    #[Route('/', name: 'admin_settings', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/settings/index.html.twig');
    }

    #[Route('/backup', name: 'admin_settings_backup', methods: ['POST'])]
    public function backup(Request $request, BackupManager $backupManager): Response
    {
        if ($this->isCsrfTokenValid('backup', $request->request->get('_token'))) {
            try {
                return $this->file($backupManager->build(), $backupManager->newName())->deleteFileAfterSend();
            } catch (BackupException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('admin_settings', [], Response::HTTP_SEE_OTHER);
    }
}
