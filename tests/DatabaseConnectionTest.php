<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use Database;
use PDOException;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

final class DatabaseConnectionTest extends TestCase
{
    private const UNREACHABLE_HOST = '127.0.0.1';
    private const CLOSED_PORT = '1';

    private array $originalValues = [];

    protected function setUp(): void
    {
        foreach (['DB_HOST', 'DB_PORT'] as $variable) {
            $this->originalValues[$variable] = getenv($variable);
        }
        $this->forgetSharedConnection();
        putenv('DB_HOST=' . self::UNREACHABLE_HOST);
        putenv('DB_PORT=' . self::CLOSED_PORT);
    }

    protected function tearDown(): void
    {
        foreach ($this->originalValues as $variable => $value) {
            putenv($value === false ? $variable : $variable . '=' . $value);
        }
        $this->forgetSharedConnection();
    }

    public function testFailedConnectionThrowsGenericErrorWithoutConnectionDetails(): void
    {
        try {
            Database::getInstance();
            $this->fail('Se esperaba que la conexión fallara');
        } catch (RuntimeException $error) {
            $this->assertNotInstanceOf(PDOException::class, $error);
            $this->assertSame('No se pudo conectar con la base de datos.', $error->getMessage());
            $this->assertStringNotContainsString(self::UNREACHABLE_HOST, $error->getMessage());
            $this->assertInstanceOf(PDOException::class, $error->getPrevious());
        }
    }

    private function forgetSharedConnection(): void
    {
        $instance = new ReflectionProperty(Database::class, 'instance');
        $instance->setAccessible(true);
        $instance->setValue(null, null);
    }
}
