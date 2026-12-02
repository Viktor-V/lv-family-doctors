<?php

declare(strict_types=1);

$path = parse_url($_SERVER['REQUEST_URI'], \PHP_URL_PATH) ?: '/';
$file = realpath(__DIR__.'/../public'.$path);
$publicDir = realpath(__DIR__.'/../public');

if (
    $file !== false
    && $publicDir !== false
    && str_starts_with($file, $publicDir.\DIRECTORY_SEPARATOR)
    && is_file($file)
) {
    return false;
}

require __DIR__.'/../public/index.php';
