<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

final class FileUploader
{
    public function __construct(
        private readonly SluggerInterface $slugger,
        private readonly ImageThumbnailGenerator $thumbnailGenerator,
    )
    {
    }

    public function upload(UploadedFile $file, string $targetDirectory): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = (string) $this->slugger->slug($originalFilename);
        $extension = $file->guessExtension() ?? 'bin';
        $fileName = sprintf('%s-%s.%s', $safeFilename, bin2hex(random_bytes(16)), $extension);

        try {
            $file->move($targetDirectory, $fileName);
        } catch (FileException $exception) {
            throw new \RuntimeException('Unable to store the uploaded file.', 0, $exception);
        }

        $sourcePath = $targetDirectory . DIRECTORY_SEPARATOR . $fileName;
        try {
            $this->thumbnailGenerator->generate(
                $sourcePath,
                $this->thumbnailGenerator->thumbnailPath($targetDirectory, $fileName),
            );
        } catch (\Throwable $exception) {
            if (is_file($sourcePath)) {
                unlink($sourcePath);
            }

            throw new \RuntimeException('Unable to create a thumbnail for the uploaded image.', 0, $exception);
        }

        return $fileName;
    }
}
