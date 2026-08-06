<?php

declare(strict_types=1);

require_once __DIR__ . '/src/Preflight.php';
require_once __DIR__ . '/src/ImageBatch.php';
require_once __DIR__ . '/src/WhiteBackground.php';
require_once __DIR__ . '/src/EdgeFade.php';
require_once __DIR__ . '/src/GalleryHtml.php';

$writeGallery = in_array('--gallery', $argv, true) || in_array('-g', $argv, true);

Preflight::run();

$inDir = __DIR__ . DIRECTORY_SEPARATOR . 'in';
$outDir = __DIR__ . DIRECTORY_SEPARATOR . 'out';

if (!is_dir($outDir) && !mkdir($outDir, 0777, true) && !is_dir($outDir)) {
    fwrite(STDERR, "Cannot create out directory\n");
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

$whiteBackground = new WhiteBackground();
$edgeFade = new EdgeFade();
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
