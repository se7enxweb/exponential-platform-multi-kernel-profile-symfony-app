<?php

// Coding standard: Symfony's; checked in CI with --dry-run.
$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__ . '/bin')
    ->name(['validate-profile', 'check-upstream']);

return (new PhpCsFixer\Config())
    ->setRules([
        '@Symfony' => true,
        'concat_space' => ['spacing' => 'one'],
        'yoda_style' => true,
        'no_superfluous_phpdoc_tags' => ['allow_mixed' => true],
    ])
    ->setFinder($finder)
    ->setCacheFile(__DIR__ . '/var/php-cs-fixer.cache');
