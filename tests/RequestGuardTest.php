<?php

declare(strict_types=1);

namespace Gimnasio\Tests;

use PHPUnit\Framework\TestCase;
use RequestGuard;

final class RequestGuardTest extends TestCase
{
    public function testGetRequestIsRejectedEvenWithValidToken(): void
    {
        $this->assertSame(405, RequestGuard::rejectionStatus('GET', true));
    }

    public function testPostWithInvalidTokenIsForbidden(): void
    {
        $this->assertSame(403, RequestGuard::rejectionStatus('POST', false));
    }

    public function testPostWithValidTokenIsAccepted(): void
    {
        $this->assertNull(RequestGuard::rejectionStatus('POST', true));
        $this->assertNull(RequestGuard::rejectionStatus('post', true));
    }

    public function testPositiveIdAcceptsPositiveIntegers(): void
    {
        $this->assertSame(5, RequestGuard::positiveId('5'));
        $this->assertSame(12, RequestGuard::positiveId(12));
    }

    public function testPositiveIdStopsAtTheLargestDatabaseInteger(): void
    {
        $this->assertSame(2147483647, RequestGuard::positiveId('2147483647'));
        $this->assertNull(RequestGuard::positiveId('2147483648'));
        $this->assertNull(RequestGuard::positiveId('99999999999'));
    }

    /**
     * @dataProvider invalidIds
     */
    public function testPositiveIdRejectsAnythingElse(mixed $value): void
    {
        $this->assertNull(RequestGuard::positiveId($value));
    }

    public function invalidIds(): array
    {
        return [
            'cero' => ['0'],
            'negativo' => ['-1'],
            'texto' => ['abc'],
            'decimal' => ['1.5'],
            'vacío' => [''],
            'nulo' => [null],
            'arreglo' => [['1']],
            'inyección' => ['1 OR 1=1'],
        ];
    }
}
