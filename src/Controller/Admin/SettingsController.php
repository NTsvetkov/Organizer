<?php

namespace App\Controller\Admin;

use App\Form\BackupSettingsType;
use App\Service\BackupException;
use App\Service\BackupManager;
use App\Service\FolderBrowser;
use App\Service\Settings;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/settings')]
final class SettingsController extends AbstractController
{
    #[Route('/', name: 'admin_settings', methods: ['GET', 'POST'])]
    public function index(Request $request, Settings $settings, BackupManager $backupManager): Response
    {
        $folder = $settings->get(Settings::BACKUP_FOLDER);
        $form = $this->createForm(BackupSettingsType::class, [
            // Chosen on the page with the folders, and saved only with the form.
            Settings::BACKUP_FOLDER => $request->query->getString('folder', $folder),
            Settings::BACKUP_EVERY_DAYS => (int) $settings->get(Settings::BACKUP_EVERY_DAYS),
            Settings::BACKUP_KEEP => (int) $settings->get(Settings::BACKUP_KEEP),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $settings->set([
                ...array_map(strval(...), $form->getData()),
                Settings::BACKUP_ERROR => '',
                Settings::BACKUP_FAILED_AT => '0',
            ]);
            $this->addFlash('success', 'Настройките са запазени.');

            return $this->redirectToRoute('admin_settings', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/settings/index.html.twig', [
            'form' => $form,
            'folder' => $folder,
            'backups' => $backupManager->all(),
            'backupError' => $settings->get(Settings::BACKUP_ERROR),
        ]);
    }

    #[Route('/folders', name: 'admin_settings_folders', methods: ['GET'])]
    public function folders(Request $request, FolderBrowser $folderBrowser): Response
    {
        $path = $request->query->getString('path');
        if (!is_dir($path)) {
            $path = '';
        }

        return $this->render('admin/settings/folders.html.twig', [
            'path' => $path,
            'parent' => $folderBrowser->parent($path),
            'folders' => $folderBrowser->list($path),
        ]);
    }

    #[Route('/backup', name: 'admin_backup_create', methods: ['POST'])]
    public function backup(Request $request, BackupManager $backupManager): Response
    {
        if ($this->isCsrfTokenValid('backup', $request->request->get('_token'))) {
            try {
                $backupManager->create();
                $this->addFlash('success', 'Копието е готово.');
            } catch (BackupException $exception) {
                $this->addFlash('error', $exception->getMessage());
            }
        }

        return $this->redirectToRoute('admin_settings', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/backup/{name}', name: 'admin_backup_download', methods: ['GET'])]
    public function download(string $name, BackupManager $backupManager): BinaryFileResponse
    {
        return $this->file($backupManager->find($name) ?? throw $this->createNotFoundException());
    }
}
