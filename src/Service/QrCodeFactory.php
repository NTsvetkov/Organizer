<?php

namespace App\Service;

use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Endroid\QrCode\Writer\Result\ResultInterface;
use Endroid\QrCode\Writer\SvgWriter;

final class QrCodeFactory
{
    public function png(string $url): ResultInterface
    {
        return (new PngWriter())->write($this->qrCode($url, ErrorCorrectionLevel::High, 16));
    }

    /**
     * Stays sharp at any print size. The lower error correction gives fewer and larger
     * squares, which matters more on a label two centimetres high.
     */
    public function svgDataUri(string $url): string
    {
        return (new SvgWriter())->write($this->qrCode($url, ErrorCorrectionLevel::Medium, 0))->getDataUri();
    }

    private function qrCode(string $url, ErrorCorrectionLevel $errorCorrectionLevel, int $margin): QrCode
    {
        return new QrCode(
            data: $url,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: $errorCorrectionLevel,
            size: 640,
            margin: $margin,
        );
    }
}
