<?php

declare(strict_types=1);

namespace App\Tests\Support;

use RuntimeException;

final class TemporaryDirectory
{
    private function __construct()
    {
    }

    public static function create(string $prefix): string
    {
        $directory = sys_get_temp_dir().'/'.$prefix.bin2hex(random_bytes(8));

        if (!mkdir($directory, 0o775, true) && !is_dir($directory)) {
            throw new RuntimeException(\sprintf('Unable to create temporary directory: %s', $directory));
        }

        return $directory;
    }

    public static function remove(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory.'/'.$item;

            if (is_dir($path)) {
                self::remove($path);
            } else {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }
}
