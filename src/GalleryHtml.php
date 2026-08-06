<?php

declare(strict_types=1);

/**
 * Builds a static test.html from in/ and out/ so it opens without a web server.
 */
final class GalleryHtml
{
    /**
     * @param array<string, string> $statuses filename => whitened|ignored
     */
    public static function write(string $projectRoot, array $statuses = []): void
    {
        $inNames = self::jpgNames($projectRoot . DIRECTORY_SEPARATOR . 'in');
        $outNames = self::jpgNames($projectRoot . DIRECTORY_SEPARATOR . 'out');
        $controlDir = $projectRoot . DIRECTORY_SEPARATOR . 'control';
        $controlNames = is_dir($controlDir) ? self::jpgNames($controlDir) : [];

        $html = self::build($inNames, $outNames, $controlNames, $statuses);
        $path = $projectRoot . DIRECTORY_SEPARATOR . 'test.html';

        if (file_put_contents($path, $html) === false) {
            throw new RuntimeException('Cannot write test.html');
        }
    }

    /**
     * @return list<string>
     */
    private static function jpgNames(string $dir): array
    {
        $names = [];

        foreach (ImageBatch::listImages($dir) as $path) {
            $name = basename($path);
            if (preg_match('/\.jpe?g$/i', $name) === 1) {
                $names[] = $name;
            }
        }

        return $names;
    }

    /**
     * @param list<string> $inNames
     * @param list<string> $outNames
     * @param list<string> $controlNames
     * @param array<string, string> $statuses
     */
    private static function build(array $inNames, array $outNames, array $controlNames, array $statuses): string
    {
        $inCards = self::cardsHtml('in', $inNames, $statuses);
        $outCards = self::cardsHtml('out', $outNames, $statuses);
        $controlSection = '';

        if ($controlNames !== [] || is_dir(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'control')) {
            $controlCards = self::cardsHtml('control', $controlNames, []);
            $controlSection = <<<HTML

    <div class="section">
        <h2>control</h2>
        <div class="row">
{$controlCards}
        </div>
    </div>
HTML;
        }

        return <<<HTML
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <title>test</title>
    <style>
        body {
            margin: 0;
            padding: 24px;
            font-family: sans-serif;
            background: #f0f0f0;
        }

        .row {
            display: flex;
            flex-wrap: nowrap;
            gap: 24px;
            overflow-x: auto;
        }

        .card {
            width: 300px;
            flex: 0 0 300px;
            padding: 16px;
            box-sizing: border-box;
            background: #fff;
        }

        .card img {
            display: block;
            width: 300px;
            height: auto;
        }

        .card p {
            margin: 8px 0 0;
            font-size: 13px;
            color: #333;
            word-break: break-all;
        }

        .card .status {
            color: #666;
            font-size: 12px;
        }

        h2 {
            margin: 0 0 12px;
            font-size: 16px;
            font-weight: 600;
        }

        .section + .section {
            margin-top: 32px;
        }

        .empty {
            color: #666;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="section">
        <h2>in</h2>
        <div class="row">
{$inCards}
        </div>
    </div>

    <div class="section">
        <h2>out</h2>
        <div class="row">
{$outCards}
        </div>
    </div>
{$controlSection}
</body>
</html>

HTML;
    }

    /**
     * @param list<string> $names
     * @param array<string, string> $statuses
     */
    private static function cardsHtml(string $dir, array $names, array $statuses): string
    {
        if ($names === []) {
            return '            <p class="empty">нет jpg</p>';
        }

        $html = '';

        foreach ($names as $name) {
            $src = htmlspecialchars($dir . '/' . $name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $label = htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $status = $statuses[$name] ?? '';
            $statusHtml = $status !== ''
                ? '<p class="status">' . htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
                : '';
            $html .= <<<CARD
            <div class="card">
                <img src="{$src}" alt="">
                <p>{$label}</p>
                {$statusHtml}
            </div>

CARD;
        }

        return rtrim($html);
    }
}
