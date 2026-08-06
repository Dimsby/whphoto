<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Preflight.php';
require_once __DIR__ . '/src/ImageBatch.php';
require_once __DIR__ . '/src/WhiteBackground.php';
require_once __DIR__ . '/src/EdgeFade.php';
require_once __DIR__ . '/src/GalleryHtml.php';

$writeGallery = in_array('--gallery', $argv, true) || in_array('-g', $argv, true);

// Tuning knobs for background cleanup.
// Increase $backgroundFuzzRatio to classify more near-white/grey as background.
$backgroundFuzzRatio = 0.08;
// Increase $backgroundFeatherSigma to make the white transition softer/wider.
$backgroundFeatherSigma = 12.0;
// Increase $edgeFadeMarginRatio to cut off longer shadows near frame edges.
$edgeFadeMarginRatio = 0.22;

/**
 * Removes previously generated files from out/ before a new run.
 * Keeps dotfiles like .gitignore intact.
 */
function clearOutputDirectory(string $dir): void
{
    foreach (scandir($dir) ?: [] as $name) {
        if ($name === '.' || $name === '..' || str_starts_with($name, '.')) {
            continue;
        }

        $path = $dir . DIRECTORY_SEPARATOR . $name;
        if (is_file($path) && !unlink($path)) {
            throw new RuntimeException("Cannot delete output file: {$name}");
        }
    }
}

Preflight::run();

$inDir = __DIR__ . DIRECTORY_SEPARATOR . 'in';
$outDir = __DIR__ . DIRECTORY_SEPARATOR . 'out';

if (!is_dir($outDir) && !mkdir($outDir, 0777, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Cannot create out directory\n");
    exit(1);
}

try {
    clearOutputDirectory($outDir);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}

$files = ImageBatch::listImages($inDir);

if ($files === []) {
    echo "No images in in/\n";
    if ($writeGallery) {
        GalleryHtml::write(__DIR__);
        echo "test.html updated\n";
    }
    exit(0);
}

$whiteBackground = new WhiteBackground($backgroundFuzzRatio, $backgroundFeatherSigma);
$edgeFade = new EdgeFade($edgeFadeMarginRatio);
$statuses = [];

foreach ($files as $inputPath) {
    $name = basename($inputPath);
    $outputPath = $outDir . DIRECTORY_SEPARATOR . $name;

    try {
        $image = new Imagick($inputPath);
        $status = $whiteBackground->apply($image);
        $statuses[$name] = $status;

        if ($status !== 'ignored') {
            $edgeFade->apply($image);
            $image->writeImage($outputPath);
        }

        $image->clear();
        $image->destroy();
        echo "{$name}: {$status}\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "{$name}: FAIL (" . $e->getMessage() . ")\n");
        exit(1);
    }
}

echo 'Done: ' . count($files) . " file(s)\n";

if ($writeGallery) {
    GalleryHtml::write(__DIR__, $statuses);
    echo "test.html updated\n";
}
