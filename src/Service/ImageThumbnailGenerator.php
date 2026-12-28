<?php

namespace App\Service;

final class ImageThumbnailGenerator
{
    public const DIRECTORY = 'thumbnails';

    public function generate(string $sourcePath, string $targetPath): void
    {
        $imageInfo = @getimagesize($sourcePath);
        if (false === $imageInfo) {
            throw new \RuntimeException('Unable to read the uploaded image.');
        }

        $imageType = $imageInfo[2];

        $sourceImage = match ($imageType) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => imagecreatefrompng($sourcePath),
            default => throw new \RuntimeException('Only JPEG and PNG images can have thumbnails.'),
        };

        if (false === $sourceImage) {
            throw new \RuntimeException('Unable to decode the uploaded image.');
        }

        if (IMAGETYPE_JPEG === $imageType) {
            $sourceImage = $this->applyExifOrientation($sourceImage, $sourcePath);
        }

        $sourceWidth = imagesx($sourceImage);
        $sourceHeight = imagesy($sourceImage);
        $scale = min(1, 600 / $sourceWidth, 400 / $sourceHeight);
        $targetWidth = max(1, (int) round($sourceWidth * $scale));
        $targetHeight = max(1, (int) round($sourceHeight * $scale));

        $thumbnail = imagecreatetruecolor($targetWidth, $targetHeight);
        if (false === $thumbnail) {
            imagedestroy($sourceImage);
            throw new \RuntimeException('Unable to allocate the thumbnail image.');
        }

        try {
            if (IMAGETYPE_PNG === $imageType) {
                imagealphablending($thumbnail, false);
                imagesavealpha($thumbnail, true);
                imagefill($thumbnail, 0, 0, imagecolorallocatealpha($thumbnail, 0, 0, 0, 127));
            }

            if (!imagecopyresampled($thumbnail, $sourceImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight)) {
                throw new \RuntimeException('Unable to resize the uploaded image.');
            }

            $thumbnailDirectory = dirname($targetPath);
            if (!is_dir($thumbnailDirectory) && !mkdir($thumbnailDirectory, 0775, true) && !is_dir($thumbnailDirectory)) {
                throw new \RuntimeException('Unable to create the thumbnail directory.');
            }

            $wasSaved = IMAGETYPE_JPEG === $imageType
                ? imagejpeg($thumbnail, $targetPath, 85)
                : imagepng($thumbnail, $targetPath, 6);

            if (!$wasSaved) {
                throw new \RuntimeException('Unable to save the thumbnail image.');
            }
        } finally {
            imagedestroy($thumbnail);
            imagedestroy($sourceImage);
        }
    }

    /**
     * Phones store portrait photos sideways plus an EXIF flag, which GD drops when it saves the thumbnail.
     */
    private function applyExifOrientation(\GdImage $image, string $sourcePath): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($sourcePath);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $angle = match ($orientation) {
            3, 4 => 180,
            5, 6 => -90,
            7, 8 => 90,
            default => 0,
        };
        if (0 !== $angle) {
            $rotated = imagerotate($image, $angle, 0);
            if (false === $rotated) {
                return $image;
            }
            imagedestroy($image);
            $image = $rotated;
        }

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    public function thumbnailPath(string $directory, string $filename): string
    {
        return $directory . DIRECTORY_SEPARATOR . self::DIRECTORY . DIRECTORY_SEPARATOR . $filename;
    }
}
