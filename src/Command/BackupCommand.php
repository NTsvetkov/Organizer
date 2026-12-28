<?php

namespace App\Command;

use App\Service\BackupException;
use App\Service\BackupManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:backup', description: 'Copy the database and the photos to one zip file.')]
final class BackupCommand extends Command
{
    public function __construct(private readonly BackupManager $backupManager)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument(
            'path',
            InputArgument::OPTIONAL,
            'A folder, which gets a new file with the date in its name, or a zip file, which is replaced. The current folder by default.',
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $file = $this->backupManager->save($input->getArgument('path') ?? (string) getcwd());
        } catch (BackupException $exception) {
            $output->writeln(sprintf('<error>%s</error>', $exception->getMessage()));

            return Command::FAILURE;
        }
        $output->writeln(sprintf('<info>Готово: %s</info>', $file));

        return Command::SUCCESS;
    }
}
