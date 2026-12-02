<?php

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__)
    ->exclude('var')
    ->notPath([
        'config/bundles.php',
        'config/reference.php',
    ])
;

return (new PhpCsFixer\Config())
    // PHP-CS-Fixer 3.x supports syntax up to PHP 8.5; drop this once 8.6 is supported.
    ->setUnsupportedPhpVersionAllowed(true)
    ->setRiskyAllowed(true)
    ->setRules([
        '@Symfony' => true,
        '@Symfony:risky' => true,
        '@PHP85Migration' => true,
        'declare_strict_types' => true,
        'phpdoc_align' => ['align' => 'left'],
        'yoda_style' => false,
    ])
    ->setFinder($finder)
;
