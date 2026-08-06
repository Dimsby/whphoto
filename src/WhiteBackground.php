<?php

declare(strict_types=1);

/**
 * Whitens the distant studio backdrop with a soft feathered transition.
 * Flood-fill finds the backdrop from the frame edges, then a blurred mask
 * blends those pixels toward #FFFFFF instead of a hard cut.
 */
final class WhiteBackground
{
    private const TARGET_HEX = '#FFFFFF';

    /** Flood-fill tolerance as fraction of quantum range. */
    private float $fuzzRatio;

    /** Gaussian blur sigma for the backdrop mask (soft gradient width). */
    private float $featherSigma;

    public function __construct(float $fuzzRatio = 0.10, float $featherSigma = 18.0)
    {
        $this->fuzzRatio = $fuzzRatio;
        $this->featherSigma = $featherSigma;
    }

    /**
     * @return 'whitened'|'ignored'
     */
    public function apply(Imagick $image): string
    {
        $w = $image->getImageWidth();
        $h = $image->getImageHeight();

        $original = $image->exportImagePixels(0, 0, $w, $h, 'RGB', Imagick::PIXEL_CHAR);

        $filled = clone $image;
        $this->floodFillFromEdges($filled);
        $after = $filled->exportImagePixels(0, 0, $w, $h, 'RGB', Imagick::PIXEL_CHAR);
        $filled->clear();
        $filled->destroy();

        $maskPixels = $this->backdropMaskPixels($original, $after, $w, $h);

        if (!$this->maskHasBackdrop($maskPixels)) {
            return 'ignored';
        }

        $mask = new Imagick();
        $mask->newImage($w, $h, new ImagickPixel('black'));
        $mask->setImageFormat('png');
        $mask->setImageColorspace(Imagick::COLORSPACE_GRAY);
        $mask->importImagePixels(0, 0, $w, $h, 'I', Imagick::PIXEL_CHAR, $maskPixels);
        $mask->blurImage(0, $this->featherSigma);
        $alpha = $mask->exportImagePixels(0, 0, $w, $h, 'I', Imagick::PIXEL_CHAR);
        $mask->clear();
        $mask->destroy();

        $n = $w * $h;
        for ($i = 0; $i < $n; $i++) {
            $a = ((int) $alpha[$i]) / 255.0;
            if ($a <= 0.001) {
                continue;
            }

            $o = $i * 3;
            if ($a >= 0.999) {
                $original[$o] = 255;
                $original[$o + 1] = 255;
                $original[$o + 2] = 255;
                continue;
            }

            $keep = 1.0 - $a;
            $original[$o] = (int) round(((int) $original[$o]) * $keep + 255 * $a);
            $original[$o + 1] = (int) round(((int) $original[$o + 1]) * $keep + 255 * $a);
            $original[$o + 2] = (int) round(((int) $original[$o + 2]) * $keep + 255 * $a);
        }

        $image->importImagePixels(0, 0, $w, $h, 'RGB', Imagick::PIXEL_CHAR, $original);

        $format = strtoupper($image->getImageFormat() ?: 'JPEG');
        if ($format === 'JPEG' || $format === 'JPG') {
            $image->setImageCompression(Imagick::COMPRESSION_JPEG);
            $image->setImageCompressionQuality(92);
        }

        return 'whitened';
    }

    /**
     * @param list<int|float> $original
     * @param list<int|float> $after
     * @return list<int>
     */
    private function backdropMaskPixels(array $original, array $after, int $w, int $h): array
    {
        $maskPixels = [];
        $n = $w * $h;

        for ($i = 0; $i < $n; $i++) {
            $o = $i * 3;
            $dr = abs((int) $after[$o] - (int) $original[$o]);
            $dg = abs((int) $after[$o + 1] - (int) $original[$o + 1]);
            $db = abs((int) $after[$o + 2] - (int) $original[$o + 2]);

            $maskPixels[] = ($dr + $dg + $db) >= 4 ? 255 : 0;
        }

        return $maskPixels;
    }

    /**
     * @param list<int> $maskPixels
     */
    private function maskHasBackdrop(array $maskPixels): bool
    {
        foreach ($maskPixels as $value) {
            if ((int) $value > 0) {
                return true;
            }
        }

        return false;
    }

    private function floodFillFromEdges(Imagick $image): void
    {
        $fill = new ImagickPixel(self::TARGET_HEX);
        $range = $image->getQuantumRange();
        $fuzz = $range['quantumRangeLong'] * $this->fuzzRatio;

        foreach ($this->samplePoints($image) as [$x, $y]) {
            $target = $image->getImagePixelColor($x, $y);
            $image->floodFillPaintImage($fill, $fuzz, $target, $x, $y, false);
        }
    }

    /**
     * @return list<array{0:int,1:int}>
     */
    private function samplePoints(Imagick $image): array
    {
        $w = $image->getImageWidth();
        $h = $image->getImageHeight();
        $inset = 2;

        $x0 = $inset;
        $y0 = $inset;
        $x1 = max($inset, $w - 1 - $inset);
        $y1 = max($inset, $h - 1 - $inset);
        $mx = intdiv($w, 2);
        $my = intdiv($h, 2);

        return [
            [$x0, $y0],
            [$x1, $y0],
            [$x0, $y1],
            [$x1, $y1],
            [$mx, $y0],
            [$mx, $y1],
            [$x0, $my],
            [$x1, $my],
        ];
    }
}
