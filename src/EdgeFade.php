<?php

declare(strict_types=1);

/**
 * Softly fades image borders to white so long contact shadows
 * don't reach the frame edge.
 */
final class EdgeFade
{
    /** Fade width as a fraction of the shorter image side. */
    private float $marginRatio;

    public function __construct(float $marginRatio = 0.20)
    {
        $this->marginRatio = $marginRatio;
    }

    public function apply(Imagick $image): void
    {
        $w = $image->getImageWidth();
        $h = $image->getImageHeight();
        $margin = (int) max(8, round(min($w, $h) * $this->marginRatio));

        if ($margin * 2 >= min($w, $h)) {
            return;
        }

        $rgb = $image->exportImagePixels(0, 0, $w, $h, 'RGB', Imagick::PIXEL_CHAR);

        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $distLeft = $x;
                $distRight = $w - 1 - $x;
                $distTop = $y;
                $distBottom = $h - 1 - $y;
                $distEdge = min($distLeft, $distRight, $distTop, $distBottom);

                if ($distEdge >= $margin) {
                    continue;
                }

                // 0 at outer edge → 1 inside; stronger than smoothstep (more white in the margin)
                $t = $distEdge / $margin;
                $keep = $t * $t * $t;
                $fade = 1.0 - $keep;

                if ($fade <= 0.001) {
                    continue;
                }

                $i = ($y * $w + $x) * 3;
                $rgb[$i] = (int) round(((int) $rgb[$i]) * $keep + 255 * $fade);
                $rgb[$i + 1] = (int) round(((int) $rgb[$i + 1]) * $keep + 255 * $fade);
                $rgb[$i + 2] = (int) round(((int) $rgb[$i + 2]) * $keep + 255 * $fade);
            }
        }

        $image->importImagePixels(0, 0, $w, $h, 'RGB', Imagick::PIXEL_CHAR, $rgb);

        $format = strtoupper($image->getImageFormat() ?: 'JPEG');
        if ($format === 'JPEG' || $format === 'JPG') {
            $image->setImageCompression(Imagick::COMPRESSION_JPEG);
            $image->setImageCompressionQuality(92);
        }
    }
}
