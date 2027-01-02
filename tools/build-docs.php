<?php
declare(strict_types=1);

/**
 * Сборщик единого файла документации для базы знаний ИИ (LiteAI)
 * Single documentation bundle builder for AI Knowledge Base (LiteAI)
 *
 * Запуск / Usage: php tools/build-docs.php
 */

$rootDir    = dirname(__DIR__);
$docsDir    = $rootDir . DIRECTORY_SEPARATOR . 'docs';
$outputFile = $docsDir . DIRECTORY_SEPARATOR . 'docs-bundle.md';

if (!is_dir($docsDir)) {
    fwrite(STDERR, "Ошибка / Error: Папка docs/ не найдена ({$docsDir})\n");
    exit(1);
}

// Собираем все .md файлы из папки docs/ (кроме самого итогового файла и архива changelog)
// Collect all .md files from docs/ (excluding the output bundle itself and changelog archive)
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($docsDir, FilesystemIterator::SKIP_DOTS)
);

$files = [];
foreach ($iterator as $fileInfo) {
    /** @var SplFileInfo $fileInfo */
    if (!$fileInfo->isFile()) {
        continue;
    }

    $ext = strtolower($fileInfo->getExtension());
    if ($ext !== 'md') {
        continue;
    }

    $fullPath = $fileInfo->getPathname();
    $relPath  = str_replace('\\', '/', substr($fullPath, strlen($rootDir) + 1));

    // Пропускаем сам выходной файл и старые архивы при необходимости
    // Skip the output bundle file itself
    if ($relPath === 'docs/docs-bundle.md') {
        continue;
    }

    $files[$relPath] = $fullPath;
}

ksort($files, SORT_NATURAL | SORT_FLAG_CASE);

$header  = "# VOLOLUTION CMS — ЕДИНАЯ БАЗА ЗНАНИЙ (DOCS BUNDLE)\n\n";
$header .= "**Сгенерировано автоматически / Auto-generated:** " . date('Y-m-d H:i:s') . "\n";
$header .= "**Файлов объединено / Files merged:** " . count($files) . "\n\n";
$header .= "## Оглавление / Table of Contents\n\n";

$toc  = '';
$body = '';

foreach ($files as $relPath => $fullPath) {
    $anchor = preg_replace('/[^a-z0-9\-_]+/i', '-', strtolower($relPath));
    $toc   .= "- [{$relPath}](#{$anchor})\n";

    $content = (string)file_get_contents($fullPath);
    // Убираем BOM, если случайно попал / Strip UTF-8 BOM if present
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

    $body .= "\n---\n\n";
    $body .= "<a id=\"{$anchor}\"></a>\n";
    $body .= "## ФАЙЛ: `{$relPath}`\n\n";
    $body .= trim($content) . "\n";
}

$finalContent = $header . $toc . $body;
file_put_contents($outputFile, $finalContent);

echo "Готово / Done: собрано файлов — " . count($files) . " -> docs/docs-bundle.md\n";
