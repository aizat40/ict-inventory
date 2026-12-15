<?php

namespace App\Services;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use InvalidArgumentException;

class AssetQrCodeService
{
    public function payload(string $uuid): string
    {
        if (! Str::isUuid($uuid, 4)) {
            throw new InvalidArgumentException('Invalid asset QR identifier.');
        }

        $base = rtrim((string) config('app.url'), '/');
        $parts = parse_url($base);
        $allowedSchemes = app()->isProduction() ? ['https'] : ['http', 'https'];
        if (filter_var($base, FILTER_VALIDATE_URL) === false
            || ! in_array($parts['scheme'] ?? null, $allowedSchemes, true)
            || empty($parts['host'])
            || array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts ?: []))) {
            throw new InvalidArgumentException('Invalid application URL for asset QR codes.');
        }

        return $base.'/assets/scan/'.strtolower($uuid);
    }

    public function svg(string $uuid): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle(256, 4, fill: Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(0, 0, 0))),
            new SvgImageBackEnd,
        );

        return (new Writer($renderer))->writeString($this->payload($uuid));
    }

    public function png(string $uuid): string
    {
        return (new Writer(new GDLibRenderer(1024, 4)))->writeString($this->payload($uuid));
    }
}
