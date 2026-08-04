<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Exception\NotFoundException;
use Throwable;

class Config
{
    public static function get(string $filename, string $key = null): array
    {
        $fileContent = self::getFileContent($filename);

        if ($key === null) {
            return $fileContent;
        }

        return $fileContent[$key] ?? [];
    }

    public static function getFileContent(string $filename): array
    {
        $path = realpath(__DIR__ . '/../Configs/' . $filename . '.php');
        if ($path === false || !is_file($path)) {
            throw new NotFoundException(sprintf('The specified config file "%s" was not found', $filename));
        }

        try {
            $fileContent = require $path;
        } catch (Throwable $exception) {
            throw new NotFoundException(
                sprintf('The specified file: %s was not found', $filename),
                [],
                0,
                $exception
            );
        }

        if (!is_array($fileContent)) {
            throw new NotFoundException(sprintf('The config file "%s" must return an array', $filename));
        }

        return $fileContent;
    }
}
