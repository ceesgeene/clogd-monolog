<?php

declare(strict_types=1);

// PER Coding Style 3.0, pinned so a new PHP-CS-Fixer release does not change the style.
$finder = (new PhpCsFixer\Finder())
    ->in([__DIR__ . '/src', __DIR__ . '/tests'])
    ->append([__FILE__]);

return (new PhpCsFixer\Config())
    ->setRules(['@PER-CS3.0' => true])
    ->setFinder($finder);
