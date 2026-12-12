<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use Database;
use PHPUnit\Framework\TestCase;

final class DatabaseSettingsTest extends TestCase
{
    private const CONNECTION_VARIABLES = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS'];

    private array $originalValues = [];

    protected function setUp(): void
    {
        foreach (self::CONNECTION_VARIABLES as $variable) {
            $this->originalValues[$variable] = getenv($variable);
            putenv($variable);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->originalValues as $variable => $value) {
            putenv($value === false ? $variable : $variable . '=' . $value);
        }
    }

    public function testUsesEnvironmentVariablesWhenPresent(): void
    {
        putenv('DB_HOST=servidor-db');
        putenv('DB_PORT=6543');
        putenv('DB_NAME=gimnasio_pruebas');
        putenv('DB_USER=usuario_pruebas');
        putenv('DB_PASS=clave_pruebas');

        $this->assertSame(
            [
                'host' => 'servidor-db',
                'port' => '6543',
                'name' => 'gimnasio_pruebas',
                'user' => 'usuario_pruebas',
                'pass' => 'clave_pruebas',
            ],
            Database::connectionSettings()
        );
    }

    public function testFallsBackToRepositoryDefaultsWhenVariablesAreMissing(): void
    {
        $this->assertSame(
            [
                'host' => 'localhost',
                'port' => '5432',
                'name' => 'gimnasio_db',
                'user' => 'xavicrip',
                'pass' => '',
            ],
            Database::connectionSettings()
        );
    }

    public function testFallsBackToRepositoryDefaultWhenVariableIsEmpty(): void
    {
        putenv('DB_HOST=');

        $this->assertSame('localhost', Database::connectionSettings()['host']);
    }
}
