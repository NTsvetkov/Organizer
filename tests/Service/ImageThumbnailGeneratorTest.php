<?php

namespace App\Tests\Service;

use App\Service\ImageThumbnailGenerator;
use PHPUnit\Framework\TestCase;

final class ImageThumbnailGeneratorTest extends TestCase
{
    /**
     * The source is stored with a red left half. Each orientation must bring red to the expected side.
     *
     * @dataProvider orientations
     */
    public function testThumbnailFollowsExifOrientation(int $orientation, int $width, int $height, string $redSide): void
    {
        if (!function_exists('exif_read_data')) {
            self::markTestSkipped('The exif extension is not enabled.');
        }

        $source = tempnam(sys_get_temp_dir(), 'src');
        $target = tempnam(sys_get_temp_dir(), 'thumb');

        try {
            $image = imagecreatetruecolor(300, 200);
            imagefilledrectangle($image, 0, 0, 299, 199, imagecolorallocate($image, 0, 0, 255));
            imagefilledrectangle($image, 0, 0, 149, 199, imagecolorallocate($image, 255, 0, 0));
            imagejpeg($image, $source);

            $jpeg = file_get_contents($source);
            $exif = "Exif\0\0MM\0*\0\0\0\x08\0\x01\x01\x12\0\x03\0\0\0\x01" . pack('n', $orientation) . "\0\0\0\0\0\0";
            file_put_contents($source, substr($jpeg, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($jpeg, 2));

            (new ImageThumbnailGenerator())->generate($source, $target);
            $thumbnail = imagecreatefromjpeg($target);

            self::assertSame([$width, $height], [imagesx($thumbnail), imagesy($thumbnail)]);
            $points = [
                'left' => [10, intdiv($height, 2)],
                'right' => [$width - 10, intdiv($height, 2)],
                'top' => [intdiv($width, 2), 10],
                'bottom' => [intdiv($width, 2), $height - 10],
            ];
            self::assertGreaterThan(200, (imagecolorat($thumbnail, ...$points[$redSide]) >> 16) & 0xFF);
        } finally {
            unlink($source);
            unlink($target);
        }
    }

    public function testPhotosThatNeedTooMuchMemoryAreNotOpened(): void
    {
        $generator = new ImageThumbnailGenerator();
        $previousLimit = ini_set('memory_limit', '256M');

        try {
            self::assertTrue($generator->canOpen(4000, 3000));
            self::assertFalse($generator->canOpen(10000, 8000));
            ini_set('memory_limit', '-1');
            self::assertTrue($generator->canOpen(10000, 8000));
            self::assertFalse($generator->canOpen(30000, 30000));
        } finally {
            ini_set('memory_limit', (string) $previousLimit);
        }
    }

    /**
     * @return iterable<array{int, int, int, string}>
     */
    public static function orientations(): iterable
    {
        yield 'normal' => [1, 300, 200, 'left'];
        yield 'mirrored' => [2, 300, 200, 'right'];
        yield 'upside down' => [3, 300, 200, 'right'];
        yield 'flipped' => [4, 300, 200, 'left'];
        yield 'transposed' => [5, 200, 300, 'top'];
        yield 'quarter turn right' => [6, 200, 300, 'top'];
        yield 'transversed' => [7, 200, 300, 'bottom'];
        yield 'quarter turn left' => [8, 200, 300, 'bottom'];
    }
}
