<?php

namespace App\EventListener;

use App\Service\BackupException;
use App\Service\BackupManager;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;

/**
 * Makes the automatic copy after a page is already sent. Nothing changes while nobody uses the site,
 * so there is no need for a task in the operating system.
 */
#[AsEventListener]
final class AutomaticBackupListener
{
    public function __construct(
        private readonly BackupManager $backupManager,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(TerminateEvent $event): void
    {
        if (!$event->getRequest()->isMethod('GET') || null === $this->security->getUser()) {
            return;
        }

        try {
            if ($this->backupManager->isDue()) {
                ignore_user_abort(true);
                $this->backupManager->create();
            }
        } catch (BackupException $exception) {
            // The home page shows it, see DefaultController.
            $this->logger->warning('The automatic backup failed.', ['exception' => $exception]);
        }
    }
}
