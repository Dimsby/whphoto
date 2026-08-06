<?php

declare(strict_types=1);

/**
 * Scans a directory for image files.
 */
final class ImageBatch
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    /**
     * @return list<string> Absolute file paths
     */
    public static function listImages(string $directory): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $files = [];

        foreach (scandir($directory) ?: [] as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $name;

            if (!is_file($path)) {
                continue;
            }

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            if (!in_array($ext, self::EXTENSIONS, true)) {
                continue;
            }

            $files[] = $path;
        }

        sort($files, SORT_STRING);

        return $files;
    }
}
