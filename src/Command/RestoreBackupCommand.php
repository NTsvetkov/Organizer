<?php

namespace App\Command;

use App\Service\BackupException;
use App\Service\BackupManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:backup:restore', description: 'Replace the database and bring back the photos from a copy.')]
final class RestoreBackupCommand extends Command
{
    public function __construct(private readonly BackupManager $backupManager)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('file', InputArgument::REQUIRED, 'Path of the zip file.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $file = (string) $input->getArgument('file');

        $io->warning('Базата и всички снимки ще се заменят с копието ' . basename($file) . '.');
        if (!$io->confirm('Да продължа ли?', false)) {
            return Command::SUCCESS;
        }

        try {
            $safetyCopy = $this->backupManager->restore($file);
        } catch (BackupException $exception) {
            $io->error($exception->getMessage() . ' Нищо не е променено.');

            return Command::FAILURE;
        }

        $io->success('Копието е възстановено. Състоянието отпреди това е в ' . $safetyCopy);
        $io->writeln('Ако копието е от по-стара версия, изпълни и: php bin/console doctrine:migrations:migrate');

        return Command::SUCCESS;
    }
}
