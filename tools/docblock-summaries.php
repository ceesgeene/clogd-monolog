<?php

declare(strict_types=1);

/**
 * Checks that every docblock starts with a one-line summary.
 *
 * The summary is the first line of text; the line after it must be empty or the end of the
 * docblock, so a longer description and the tags follow after a blank line. Docblocks with
 * only tags, such as an inline var tag, are skipped. Usage: php tools/docblock-summaries.php
 * DIR...
 */

$failures = 0;
foreach (array_slice($argv, 1) as $dir) {
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        foreach (token_get_all((string) file_get_contents($file->getPathname())) as $token) {
            if (!is_array($token) || $token[0] !== T_DOC_COMMENT) {
                continue;
            }
            $lines = array_map(
                static fn(string $line): string => trim(preg_replace('/^\s*(\/\*\*|\*\/|\*)?/', '', rtrim($line, " */")) ?? ''),
                explode("\n", $token[1]),
            );
            $first = array_key_first(array_filter($lines, static fn(string $l): bool => $l !== ''));
            $lines = array_slice($lines, $first ?? 0);
            $summary = $lines[0] ?? '';
            if ($summary === '' || str_starts_with($summary, '@')) {
                continue;
            }
            $next = $lines[1] ?? '';
            if ($next !== '' && !str_starts_with($next, '@')) {
                printf("%s:%d: the summary runs onto a second line: %s\n", $file->getPathname(), $token[2], $summary);
                $failures++;
            }
        }
    }
}
exit($failures === 0 ? 0 : 1);
