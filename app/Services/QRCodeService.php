<?php

namespace App\Services;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\PngWriter;

class QRCodeService
{
    /**
     * Menghasilkan QR Code PNG sebagai data URI (base64) untuk ditampilkan di view/PDF.
     */
    public function dataUri(string $content, int $size = 320): string
    {
        $result = (new Builder(
            writer: new PngWriter(),
            validateResult: false,
            data: $content,
            encoding: new Encoding('UTF-8'),
            errorCorrectionLevel: ErrorCorrectionLevel::Medium,
            size: $size,
            margin: 8,
        ))->build();

        return $result->getDataUri();
    }
}
