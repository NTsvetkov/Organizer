<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Keeps dated zip files with the database and all photos in the folder chosen in the settings.
 */
final class BackupManager
{
    private const NAME_PATTERN = '/^organizer-\d{4}-\d{2}-\d{2}-\d{6}\.zip$/';
    private const DATABASE_ENTRY = 'database.sql';
    private const PHOTOS_ENTRY = 'uploads/';
    private const RETRY_AFTER_SECONDS = 3600;

    public function __construct(
        private readonly Settings $settings,
        private readonly DatabaseDump $databaseDump,
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDirectory,
        #[Autowire('%kernel.project_dir%/var')]
        private readonly string $varDirectory,
        #[Autowire('%app.timezone%')]
        private readonly string $timezone,
    ) {
    }

    /**
     * Makes a new copy in the chosen folder, deletes the oldest ones over the limit, and returns the file name.
     */
    public function create(): string
    {
        $folder = $this->settings->get(Settings::BACKUP_FOLDER);
        if ('' === $folder) {
            throw new BackupException('Първо избери папка за копията.');
        }

        try {
            $this->assertUsableFolder($folder);
            $name = $this->createIn($folder);
        } catch (BackupException $exception) {
            $this->settings->set([
                Settings::BACKUP_ERROR => $exception->getMessage(),
                Settings::BACKUP_FAILED_AT => (string) time(),
            ]);

            throw $exception;
        }

        $this->settings->set([Settings::BACKUP_ERROR => '', Settings::BACKUP_FAILED_AT => '0']);
        foreach (array_slice($this->all(), max(1, (int) $this->settings->get(Settings::BACKUP_KEEP))) as $old) {
            @unlink($old['path']);
        }

        return $name;
    }

    /** Whether it is time for the next automatic copy. */
    public function isDue(): bool
    {
        $days = (int) $this->settings->get(Settings::BACKUP_EVERY_DAYS);
        if ($days < 1 || '' === $this->settings->get(Settings::BACKUP_FOLDER)) {
            return false;
        }
        if (time() - (int) $this->settings->get(Settings::BACKUP_FAILED_AT) < self::RETRY_AFTER_SECONDS) {
            return false;
        }

        $last = $this->all()[0] ?? null;

        return null === $last || time() - $last['time'] >= $days * 86400;
    }

    /**
     * @return list<array{name: string, path: string, time: int, size: int}> Newest first
     */
    public function all(): array
    {
        $folder = $this->settings->get(Settings::BACKUP_FOLDER);
        $names = '' === $folder || !is_dir($folder) ? [] : (@scandir($folder, SCANDIR_SORT_DESCENDING) ?: []);

        $backups = [];
        foreach (preg_grep(self::NAME_PATTERN, $names) as $name) {
            $path = $folder . DIRECTORY_SEPARATOR . $name;
            $time = \DateTimeImmutable::createFromFormat('Y-m-d-His', substr($name, 10, 17), new \DateTimeZone($this->timezone));
            $backups[] = ['name' => $name, 'path' => $path, 'time' => $time->getTimestamp(), 'size' => (int) @filesize($path)];
        }

        return $backups;
    }

    /** The full path of a copy from the list, or null when there is no such copy. */
    public function find(string $name): ?string
    {
        return array_column($this->all(), 'path', 'name')[$name] ?? null;
    }

    public function assertUsableFolder(string $folder): void
    {
        if (!is_dir($folder)) {
            throw new BackupException('Папката за копията не съществува или дискът не е свързан.');
        }
        if ($this->isInside($folder, $this->publicDirectory)) {
            throw new BackupException('Тази папка се вижда през сайта. Избери друга.');
        }

        // is_writable() is not reliable on Windows and on network drives.
        $probe = $folder . DIRECTORY_SEPARATOR . 'organizer-' . bin2hex(random_bytes(6)) . '.tmp';
        if (false === @file_put_contents($probe, 'test')) {
            throw new BackupException('Копието не може да се запише в избраната папка.');
        }
        unlink($probe);
    }

    /**
     * Replaces the database and brings back the photos. Returns the path of a copy of the state before that.
     */
    public function restore(string $path): string
    {
        // Read from the project folder: zip files in folders with Cyrillic names do not open on every Windows.
        $localFile = $this->temporaryFile('zip');
        $databaseFile = $this->temporaryFile('sql');
        $zip = null;
        try {
            if (!is_file($path) || !@copy($path, $localFile)) {
                throw new BackupException('Файлът с копието не може да се прочете.');
            }
            $zip = $this->open($localFile);
            // First everything that can fail without touching the present data.
            $this->extract($zip, self::DATABASE_ENTRY, $databaseFile);
            $safetyCopy = $this->varDirectory . DIRECTORY_SEPARATOR . $this->createIn($this->varDirectory);

            $this->databaseDump->import($databaseFile);
            for ($index = 0; $index < $zip->numFiles; ++$index) {
                $entry = (string) $zip->getNameIndex($index);
                if (!str_starts_with($entry, self::PHOTOS_ENTRY) || str_ends_with($entry, '/') || preg_match('#(^|[/\\\\])\.\.([/\\\\]|$)#', $entry)) {
                    continue;
                }
                $target = $this->publicDirectory . '/' . $entry;
                if (!is_dir(dirname($target))) {
                    mkdir(dirname($target), 0775, true);
                }
                $this->extract($zip, $entry, $target);
            }
        } finally {
            $zip?->close();
            @unlink($databaseFile);
            @unlink($localFile);
        }

        return $safetyCopy;
    }

    private function createIn(string $folder): string
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new BackupException('В PHP не е включено разширението zip.');
        }
        // A second copy at the same moment would only repeat the work.
        $lock = fopen($this->varDirectory . '/backup.lock', 'c');
        if (false === $lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            throw new BackupException('В момента вече се прави копие.');
        }

        set_time_limit(0);
        $name = sprintf('organizer-%s.zip', (new \DateTimeImmutable('now', new \DateTimeZone($this->timezone)))->format('Y-m-d-His'));
        $target = $folder . DIRECTORY_SEPARATOR . $name;
        // Under another name until it is whole, so a broken copy never looks like a good one.
        $unfinished = $target . '.part';
        // Built in the project folder for the same reason as in restore(), and then copied.
        $localFile = $this->temporaryFile('zip');
        $databaseFile = $this->temporaryFile('sql');
        try {
            $this->databaseDump->export($databaseFile);

            $zip = new \ZipArchive();
            $isWritten = true === $zip->open($localFile, \ZipArchive::CREATE | \ZipArchive::OVERWRITE)
                && $zip->addFile($databaseFile, self::DATABASE_ENTRY);
            foreach ($isWritten ? $this->photos() : [] as $entry => $path) {
                $isWritten = $isWritten && $zip->addFile($path, $entry);
                // Photos are compressed already.
                $zip->setCompressionName($entry, \ZipArchive::CM_STORE);
            }
            if (!$isWritten || !@$zip->close()) {
                throw new BackupException('Копието не може да се запише. Провери дали има свободно място на диска.');
            }

            $this->open($localFile)->close();
            if (!@copy($localFile, $unfinished) || hash_file('xxh128', $localFile) !== @hash_file('xxh128', $unfinished)) {
                throw new BackupException('Копието не може да се запише. Провери дали има свободно място на диска.');
            }
            if (!@rename($unfinished, $target)) {
                throw new BackupException('Копието не може да се запише в избраната папка.');
            }
        } finally {
            foreach ([$databaseFile, $localFile, $unfinished] as $leftover) {
                if (is_file($leftover)) {
                    @unlink($leftover);
                }
            }
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $name;
    }

    /**
     * @return iterable<string, string> Path of each file by its name in the zip
     */
    private function photos(): iterable
    {
        $root = $this->publicDirectory . '/uploads';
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

    private function extract(\ZipArchive $zip, string $entry, string $target): void
    {
        $source = $zip->getStream($entry);
        $size = $zip->statName($entry)['size'];
        if (false === $source || false === ($file = @fopen($target, 'wb')) || stream_copy_to_stream($source, $file) !== $size) {
            throw new BackupException('Файл от копието не може да се извади.');
        }
        fclose($file);
        fclose($source);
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
