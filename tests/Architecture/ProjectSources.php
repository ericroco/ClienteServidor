<?php

declare(strict_types=1);

namespace Gimnasio\Tests\Architecture;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionMethod;
use RuntimeException;

final class ProjectSources
{
    public const READ_ACTIONS = ['index', 'create', 'edit', 'show', 'history'];

    private const ROUTE_PATTERN = '/controller=([a-z_]+)&(?:amp;)?action=([A-Za-z]+)/';

    public static function root(): string
    {
        return dirname(__DIR__, 2);
    }

    public static function read(string $relativePath): string
    {
        $contents = @file_get_contents(self::root() . '/' . $relativePath);
        if ($contents === false) {
            throw new RuntimeException('No se pudo leer ' . $relativePath);
        }

        return $contents;
    }

    public static function exists(string $relativePath): bool
    {
        return file_exists(self::root() . '/' . $relativePath);
    }

    public static function filesWithExtension(string $directory, string $extension): array
    {
        $base = self::root() . '/' . $directory;
        if (!is_dir($base)) {
            return [];
        }

        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if ($file->getExtension() === $extension) {
                $relative = substr($file->getPathname(), strlen($base) + 1);
                $files[] = $directory . '/' . str_replace('\\', '/', $relative);
            }
        }
        sort($files);

        return $files;
    }

    public static function phpFiles(string $directory): array
    {
        return self::filesWithExtension($directory, 'php');
    }

    public static function controllerMap(): array
    {
        $router = self::read('public/index.php');
        if (preg_match('/\$controllers\s*=\s*\[(.*?)\];/s', $router, $block) !== 1) {
            return [];
        }
        preg_match_all("/'([a-z_]+)'\s*=>\s*'([A-Za-z]+)'/", $block[1], $pairs, PREG_SET_ORDER);

        $map = [];
        foreach ($pairs as $pair) {
            $map[$pair[1]] = $pair[2];
        }

        return $map;
    }

    public static function publicActions(string $controllerClass): array
    {
        $reflection = new ReflectionClass($controllerClass);
        $actions = array_filter(
            $reflection->getMethods(ReflectionMethod::IS_PUBLIC),
            static fn (ReflectionMethod $method): bool => !$method->isStatic()
                && !$method->isConstructor()
                && $method->getDeclaringClass()->getName() === $controllerClass
        );

        return array_values($actions);
    }

    public static function actionNames(string $controllerClass): array
    {
        return array_map(
            static fn (ReflectionMethod $method): string => $method->getName(),
            self::publicActions($controllerClass)
        );
    }

    public static function isReadAction(string $action): bool
    {
        return in_array($action, self::READ_ACTIONS, true);
    }

    public static function methodBody(ReflectionMethod $method): string
    {
        $lines = file((string) $method->getFileName());
        $length = $method->getEndLine() - $method->getStartLine() + 1;
        $source = implode('', array_slice($lines, $method->getStartLine() - 1, $length));
        $open = (int) strpos($source, '{');
        $close = (int) strrpos($source, '}');

        return trim(substr($source, $open + 1, $close - $open - 1));
    }

    public static function routesIn(string $text): array
    {
        preg_match_all(self::ROUTE_PATTERN, $text, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        return array_map(
            static fn (array $match): array => [
                'controller' => $match[1][0],
                'action' => $match[2][0],
                'line' => self::lineOf($text, $match[0][1]),
            ],
            $matches
        );
    }

    public static function lineOf(string $text, int $offset): int
    {
        return substr_count($text, "\n", 0, $offset) + 1;
    }

    public static function tokenLocations(string $relativePath, array $tokenIds): array
    {
        $found = [];
        foreach (token_get_all(self::read($relativePath)) as $token) {
            if (is_array($token) && in_array($token[0], $tokenIds, true)) {
                $found[] = sprintf('%s:%d %s', $relativePath, $token[2], trim($token[1]));
            }
        }

        return $found;
    }

    public static function textLocations(string $relativePath, array $needles): array
    {
        $text = self::read($relativePath);
        $found = [];
        foreach ($needles as $needle) {
            $offset = strpos($text, $needle);
            while ($offset !== false) {
                $found[] = sprintf('%s:%d contiene %s', $relativePath, self::lineOf($text, $offset), $needle);
                $offset = strpos($text, $needle, $offset + strlen($needle));
            }
        }

        return $found;
    }

    public static function patternLocations(string $relativePath, string $pattern): array
    {
        $text = self::read($relativePath);
        preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE);

        return array_map(
            static fn (array $match): string => sprintf(
                '%s:%d %s',
                $relativePath,
                self::lineOf($text, $match[1]),
                trim($match[0])
            ),
            $matches[0]
        );
    }
}
