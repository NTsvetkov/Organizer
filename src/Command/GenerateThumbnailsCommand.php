<?php

namespace App\Command;

use App\Service\ImageThumbnailGenerator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:generate-thumbnails', description: 'Generate thumbnails for existing organizer, tray and item pictures.')]
final class GenerateThumbnailsCommand extends Command
{
    public function __construct(
        private readonly ImageThumbnailGenerator $thumbnailGenerator,
        #[Autowire('%organizer_pictures_directory%')]
        private readonly string $organizerPicturesDirectory,
        #[Autowire('%tray_pictures_directory%')]
        private readonly string $trayPicturesDirectory,
        #[Autowire('%item_pictures_directory%')]
        private readonly string $itemPicturesDirectory,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('force', null, InputOption::VALUE_NONE, 'Regenerate thumbnails that already exist.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $force = (bool) $input->getOption('force');
        $generated = 0;
        $skipped = 0;

        foreach ([$this->organizerPicturesDirectory, $this->trayPicturesDirectory, $this->itemPicturesDirectory] as $directory) {
            if (!is_dir($directory)) {
                continue;
            }

            foreach (new \DirectoryIterator($directory) as $file) {
                if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png'], true)) {
                    continue;
                }

                $sourcePath = $file->getPathname();
                $thumbnailPath = $this->thumbnailGenerator->thumbnailPath($directory, $file->getFilename());
                if (!$force && is_file($thumbnailPath)) {
                    ++$skipped;
                    continue;
                }

                $this->thumbnailGenerator->generate($sourcePath, $thumbnailPath);
                ++$generated;
            }
        }

        $output->writeln(sprintf('Generated %d thumbnail(s); skipped %d existing thumbnail(s).', $generated, $skipped));

        return Command::SUCCESS;
    }
}
