<?php

declare(strict_types=1);

/**
 * Checks Imagick / ImageMagick readiness before the pipeline runs.
 */
final class Preflight
{
    public static function run(): void
    {
        echo 'PHP ' . PHP_VERSION . "\n";

        if (!extension_loaded('imagick')) {
            fwrite(STDERR, "Imagick: FAIL (extension not loaded)\n");
            exit(1);
        }

        echo 'Imagick: OK ' . phpversion('imagick') . "\n";

        try {
            $probe = new Imagick();
            $version = $probe->getVersion();
            echo 'ImageMagick: ' . ($version['versionString'] ?? 'unknown') . "\n";

            $formats = array_map('strtoupper', $probe->queryFormats());
            foreach (['JPEG', 'PNG', 'WEBP'] as $format) {
                if (!in_array($format, $formats, true)) {
                    fwrite(STDERR, "Imagick format {$format}: FAIL (no decode delegate)\n");
                    fwrite(STDERR, "Hint: run via OSPanel console or call env_PHP-8.3.bat first\n");
                    exit(1);
                }
                echo "Imagick format {$format}: OK\n";
            }

            $magickHome = getenv('MAGICK_HOME') ?: '';
            $coderPath = getenv('MAGICK_CODER_MODULE_PATH') ?: '';
            echo 'MAGICK_HOME: ' . ($magickHome !== '' ? $magickHome : 'not set') . "\n";
            echo 'MAGICK_CODER_MODULE_PATH: ' . ($coderPath !== '' ? $coderPath : 'not set') . "\n";

            $probe->newImage(8, 8, new ImagickPixel('white'));
            $probe->setImageFormat('jpeg');
            $blob = $probe->getImageBlob();
            $probe->clear();
            $probe->readImageBlob($blob);
            $probe->clear();
            $probe->destroy();
            echo "JPEG encode/decode: OK\n";
        } catch (Throwable $e) {
            fwrite(STDERR, 'Imagick probe: FAIL (' . $e->getMessage() . ")\n");
            fwrite(STDERR, "Hint: run via OSPanel console so ImageMagick env is set\n");
            exit(1);
        }

        echo "\n";
    }
}
