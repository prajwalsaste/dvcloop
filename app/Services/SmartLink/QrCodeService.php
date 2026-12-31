<?php

namespace App\Services\SmartLink;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrCodeService
{
    public function svg(string $data, int $scale = 6, string $darkColor = '#10204A', string $lightColor = '#FFFFFF'): string
    {
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_M,
            'scale' => $scale,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'outputBase64' => false,
            'drawLightModules' => true,
            'bgColor' => $lightColor,
            'svgUseFillAttributes' => true,
            'connectPaths' => true,
        ]);

        $svg = (new QRCode($options))->render($data);
        // Apply crisp foreground color cleanly
        if ($darkColor !== '#000' && $darkColor !== '#000000') {
            $svg = preg_replace('/fill="#000(?:000)?"/i', 'fill="' . e($darkColor) . '"', $svg) ?? $svg;
        }
        return $svg;
    }

    public function png(string $data, int $scale = 10): string
    {
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel' => QRCode::ECC_M,
            'scale' => $scale,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
            'outputBase64' => false,
        ]);

        return (new QRCode($options))->render($data);
    }
}
