<?php

namespace App\Service;

final class ImageThumbnailGenerator
{
    public const DIRECTORY = 'thumbnails';
    private const MAXIMUM_PIXELS = 100_000_000;
    // GD keeps 4 bytes for each pixel of the whole photo, however small the file is. The rest is a reserve.
    private const BYTES_PER_PIXEL = 5;
    private const RESERVED_BYTES = 16 * 1024 * 1024;

    /** Whether there is enough memory to open a photo of this size. */
    public function canOpen(int $width, int $height): bool
    {
        $pixels = $width * $height;
        if ($pixels > self::MAXIMUM_PIXELS) {
            return false;
        }

        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        return $limit <= 0 || $pixels * self::BYTES_PER_PIXEL + self::RESERVED_BYTES <= $limit - memory_get_usage();
    }

    public function generate(string $sourcePath, string $targetPath): void
    {
        $imageInfo = @getimagesize($sourcePath);
        if (false === $imageInfo) {
            throw new \RuntimeException('Unable to read the uploaded image.');
        }

        [$sourceWidth, $sourceHeight, $imageType] = $imageInfo;
        if (!$this->canOpen($sourceWidth, $sourceHeight)) {
            throw new \RuntimeException('The image has too many pixels.');
        }

        $sourceImage = match ($imageType) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG => imagecreatefrompng($sourcePath),
            default => throw new \RuntimeException('Only JPEG and PNG images can have thumbnails.'),
        };

        if (false === $sourceImage) {
            throw new \RuntimeException('Unable to decode the uploaded image.');
        }

        $orientation = IMAGETYPE_JPEG === $imageType ? $this->exifOrientation($sourcePath) : 1;
        // From 5 on the photo lies on its side.
        [$maximumWidth, $maximumHeight] = $orientation >= 5 ? [400, 600] : [600, 400];
        $scale = min(1, $maximumWidth / $sourceWidth, $maximumHeight / $sourceHeight);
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

            // The small image is turned, not the big one, which would need its memory twice.
            $thumbnail = $this->orient($thumbnail, $orientation);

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
    private function exifOrientation(string $sourcePath): int
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($sourcePath) : false;

        return is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    }

    private function orient(\GdImage $image, int $orientation): \GdImage
    {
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
