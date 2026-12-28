<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Puts the database and all photos in one zip file, and brings them back from it.
 */
final class BackupManager
{
    private const DATABASE_ENTRY = 'database.sql';
    private const PHOTOS_ENTRY = 'uploads/';
    private const PHOTO_PATTERN = '#^uploads/([a-z]+-pictures/(thumbnails/)?[^/\\\\:]+\.(jpe?g|png))$#iD';

    public function __construct(
        private readonly DatabaseDump $databaseDump,
        private readonly Filesystem $filesystem,
        #[Autowire('%photos_directory%')]
        private readonly string $photosDirectory,
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDirectory,
        #[Autowire('%kernel.project_dir%/var')]
        private readonly string $varDirectory,
        #[Autowire('%app.timezone%')]
        private readonly string $timezone,
    ) {
    }

    /** The name of a copy made now, for example "organizer-2026-12-28-173000.zip". */
    public function newName(): string
    {
        return sprintf('organizer-%s.zip', (new \DateTimeImmutable('now', new \DateTimeZone($this->timezone)))->format('Y-m-d-His'));
    }

    /**
     * Makes a copy in a folder, under a new name, or in the given zip file. Returns its path.
     */
    public function save(string $path): string
    {
        $target = is_dir($path) ? rtrim($path, '/\\') . DIRECTORY_SEPARATOR . $this->newName() : $path;
        if (!is_dir(dirname($target)) || !str_ends_with(strtolower($target), '.zip')) {
            throw new BackupException('Папката за копието не съществува.');
        }
        if ($this->isInside(dirname($target), $this->publicDirectory)) {
            throw new BackupException('Тази папка се вижда през сайта. Избери друга.');
        }

        $localFile = $this->build();
        // Under another name until it is whole, so a broken copy never looks like a good one.
        $unfinished = $target . '.part';
        try {
            if (!@copy($localFile, $unfinished) || hash_file('xxh128', $localFile) !== @hash_file('xxh128', $unfinished)) {
                throw new BackupException('Копието не може да се запише. Провери папката и дали има свободно място на диска.');
            }
            if (!@rename($unfinished, $target)) {
                throw new BackupException('Копието не може да се запише. Провери папката и дали има свободно място на диска.');
            }
        } finally {
            $this->remove($localFile, $unfinished);
        }

        return $target;
    }

    /**
     * Replaces the database and the photos, or changes nothing when something fails. Returns the path of a copy of the
     * state before that.
     */
    public function restore(string $path): string
    {
        // Read from the project folder for the same reason as in build().
        $localFile = $this->temporaryFile('zip');
        $databaseFile = $this->temporaryFile('sql');
        $loadedPhotos = $this->temporaryFile('new-photos');
        $replacedPhotos = $this->temporaryFile('old-photos');
        $zip = null;
        $arePhotosReplaced = false;
        try {
            if (!is_file($path) || !@copy($path, $localFile)) {
                throw new BackupException('Файлът с копието не може да се прочете.');
            }
            $zip = $this->open($localFile);
            // First everything that can fail without touching the present data.
            $this->extract($zip, self::DATABASE_ENTRY, $databaseFile);
            $this->extractPhotos($zip, $loadedPhotos);
            $safetyCopy = $this->save($this->varDirectory);

            $this->databaseDump->import($databaseFile, function () use ($loadedPhotos, $replacedPhotos, &$arePhotosReplaced): void {
                $this->replacePhotos($loadedPhotos, $replacedPhotos);
                $arePhotosReplaced = true;
            });
        } catch (\Throwable $exception) {
            if ($arePhotosReplaced) {
                $this->replacePhotos($replacedPhotos, $loadedPhotos);
            }

            throw $exception;
        } finally {
            $zip?->close();
            $this->remove($databaseFile, $localFile);
            $this->filesystem->remove($loadedPhotos);
        }
        // Not in "finally": if the photos could not be put back, this folder still has them.
        $this->filesystem->remove($replacedPhotos);

        return $safetyCopy;
    }

    /**
     * Makes a copy in the project folder, where zip files always open: on Windows a folder with a Cyrillic name can
     * be a problem. Returns the path of the file, which the caller has to delete.
     */
    public function build(): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new BackupException('В PHP не е включено разширението zip.');
        }

        set_time_limit(0);
        $this->removeForgottenFiles();
        $zipFile = $this->temporaryFile('zip');
        $databaseFile = $this->temporaryFile('sql');
        try {
            $this->databaseDump->export($databaseFile);

            $zip = new \ZipArchive();
            $isWritten = true === $zip->open($zipFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)
                && $zip->addFile($databaseFile, self::DATABASE_ENTRY);
            foreach ($isWritten ? $this->photos() : [] as $entry => $path) {
                $isWritten = $isWritten && $zip->addFile($path, $entry);
                // Photos are compressed already.
                $zip->setCompressionName($entry, \ZipArchive::CM_STORE);
            }
            if (!$isWritten || !@$zip->close()) {
                throw new BackupException('Копието не може да се запише. Провери папката и дали има свободно място на диска.');
            }
            $this->open($zipFile)->close();
        } catch (\Throwable $exception) {
            $this->remove($zipFile);

            throw $exception;
        } finally {
            $this->remove($databaseFile);
        }

        return $zipFile;
    }

    /**
     * @return iterable<string, string> Path of each file by its name in the zip
     */
    private function photos(): iterable
    {
        $root = $this->photosDirectory;
        if (!is_dir($root)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->isFile() && !str_starts_with($file->getFilename(), '.')) {
                yield self::PHOTOS_ENTRY . str_replace('\\', '/', $files->getSubPathname()) => $file->getPathname();
            }
        }
    }

    private function open(string $path): \ZipArchive
    {
        $zip = new \ZipArchive();
        if (true !== $zip->open($path, \ZipArchive::CHECKCONS) || false === $zip->locateName(self::DATABASE_ENTRY)) {
            throw new BackupException('Файлът не е здраво копие на Organizer.');
        }

        return $zip;
    }

    private function extractPhotos(\ZipArchive $zip, string $directory): void
    {
        $this->filesystem->mkdir($directory);
        for ($index = 0; $index < $zip->numFiles; ++$index) {
            $entry = (string) $zip->getNameIndex($index);
            // Nothing else belongs among the photos.
            if (preg_match(self::PHOTO_PATTERN, $entry, $matches)) {
                $target = $directory . '/' . $matches[1];
                $this->filesystem->mkdir(dirname($target));
                $this->extract($zip, $entry, $target);
            }
        }
    }

    /**
     * Puts the folder $new in the place of the photos, which go to the folder $old.
     */
    private function replacePhotos(string $new, string $old): void
    {
        // Not Filesystem::rename(), which copies and deletes a folder that can't be renamed, for example an open one.
        $hasPhotos = is_dir($this->photosDirectory);
        $isMoved = !$hasPhotos || @rename($this->photosDirectory, $old);
        if (!$isMoved || !@rename($new, $this->photosDirectory)) {
            if ($isMoved && $hasPhotos) {
                @rename($old, $this->photosDirectory);
            }

            throw new BackupException('Папката със снимките не може да се подмени. Провери дали не е отворена в друга програма.');
        }
    }

    private function extract(\ZipArchive $zip, string $entry, string $target): void
    {
        $source = $zip->getStream($entry);
        $file = false === $source ? false : @fopen($target, 'wb');
        $isWritten = false !== $file && false !== @stream_copy_to_stream($source, $file) && fclose($file);
        if (!$isWritten || hash_file('crc32b', $target) !== sprintf('%08x', $zip->statName($entry)['crc'])) {
            throw new BackupException('Файл от копието не може да се извади.');
        }
        fclose($source);
    }

    private function remove(string ...$files): void
    {
        foreach ($files as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    /** A download that was interrupted can leave its file behind. */
    private function removeForgottenFiles(): void
    {
        foreach (glob($this->varDirectory . '/backup-*.{zip,sql}', GLOB_BRACE) ?: [] as $file) {
            if (time() - (int) @filemtime($file) > 86400) {
                $this->remove($file);
            }
        }
    }

    private function temporaryFile(string $extension): string
    {
        return $this->varDirectory . '/backup-' . bin2hex(random_bytes(8)) . '.' . $extension;
    }

    private function isInside(string $path, string $directory): bool
    {
        $normalize = static fn (string $value): string => mb_strtolower(rtrim(str_replace('\\', '/', realpath($value) ?: $value), '/')) . '/';

        return str_starts_with($normalize($path), $normalize($directory));
    }
}
