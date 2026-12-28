<?php

namespace App\Service;

/**
 * Lists the folders of the computer the site runs on, because a browser can only choose folders of its own device.
 */
final class FolderBrowser
{
    /**
     * @return array<string, string> Names by full path. An empty path lists the drives.
     */
    public function list(string $path): array
    {
        if ('' === $path) {
            return $this->drives();
        }

        $folders = [];
        foreach (@scandir($path) ?: [] as $name) {
            $folder = rtrim($path, '/\\') . DIRECTORY_SEPARATOR . $name;
            if (!str_starts_with($name, '.') && !str_starts_with($name, '$') && @is_dir($folder)) {
                $folders[$folder] = $name;
            }
        }
        natcasesort($folders);

        return $folders;
    }

    /** The folder above, or an empty string for the list of drives. */
    public function parent(string $path): string
    {
        $parent = dirname($path);

        return $parent === $path || '.' === $parent ? '' : $parent;
    }

    /**
     * @return array<string, string>
     */
    private function drives(): array
    {
        if ('\\' !== DIRECTORY_SEPARATOR) {
            return ['/' => '/'];
        }

        $drives = [];
        foreach (range('A', 'Z') as $letter) {
            if (@is_dir($letter . ':\\')) {
                $drives[$letter . ':\\'] = $letter . ':';
            }
        }

        return $drives;
    }
}
